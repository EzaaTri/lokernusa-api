<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\AccountDeletedMail;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class AdminUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query()
            ->with('company:id,user_id,name,is_verified')
            ->withCount('jobApplications');

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(function (Builder $subQuery) use ($term) {
                $subQuery
                    ->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(city) LIKE ?', [$term]);
            });
        }

        $role = trim((string) $request->query('role', ''));
        if ($role !== '') {
            $query->where('role', $role);
        }

        $active = trim((string) $request->query('is_active', ''));
        if ($active === 'true' || $active === '1') {
            $query->where('is_active', true);
        } elseif ($active === 'false' || $active === '0') {
            $query->where('is_active', false);
        }

        $perPage = max(1, min((int) $request->query('per_page', 10), 50));
        $paginator = $query->orderByDesc('created_at')->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function storeAdmin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:120'],
        ], [
            'name.required' => 'Nama admin wajib diisi.',
            'email.required' => 'Email admin wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $admin = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
            'role' => 'admin',
            'is_active' => true,
            'phone' => $validated['phone'] ?? null,
            'city' => $validated['city'] ?? null,
            'bio' => 'Administrator LokerNusa.',
        ]);
        $admin->forceFill(['email_verified_at' => now()])->save();

        return response()->json([
            'message' => 'Akun Admin baru berhasil dibuat.',
            'user' => $admin,
        ], 201);
    }

    public function toggleActive(Request $request, User $user): JsonResponse
    {
        if ($blockResponse = $this->checkHierarchyPermission($request->user(), $user, 'menonaktifkan')) {
            return $blockResponse;
        }

        $nextState = ! $user->is_active;
        $user->update(['is_active' => $nextState]);

        if (! $nextState) {
            $user->tokens()->delete();
        }

        $user->refresh()->load('company:id,user_id,name,is_verified')->loadCount('jobApplications');

        return response()->json([
            'message' => $nextState
                ? 'Akun pengguna berhasil diaktifkan kembali.'
                : 'Akun pengguna berhasil dinonaktifkan dan sesi aktifnya dicabut.',
            'user' => $user,
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($blockResponse = $this->checkHierarchyPermission($request->user(), $user, 'menghapus')) {
            return $blockResponse;
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ], [
            'reason.max' => 'Alasan penghapusan maksimal 500 karakter.',
        ]);

        $reason = trim((string) ($validated['reason'] ?? ''));
        $reason = $reason !== '' ? $reason : null;

        $recipientName = $user->name;
        $recipientEmail = $user->email;
        $recipientRole = $user->role;

        $user->load(['company', 'jobApplications']);

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        if ($user->default_cv_path && Storage::disk('local')->exists($user->default_cv_path)) {
            Storage::disk('local')->delete($user->default_cv_path);
        }
        if ($user->company?->logo_path && Storage::disk('public')->exists($user->company->logo_path)) {
            Storage::disk('public')->delete($user->company->logo_path);
        }
        if ($user->company?->verification_document_path && Storage::disk('local')->exists($user->company->verification_document_path)) {
            Storage::disk('local')->delete($user->company->verification_document_path);
        }
        foreach ($user->jobApplications as $application) {
            if ($application->cv_path && Storage::disk('local')->exists($application->cv_path)) {
                Storage::disk('local')->delete($application->cv_path);
            }
        }

        $user->tokens()->delete();
        $user->delete();

        $emailSent = false;
        try {
            $deletedAt = now()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d M Y, H:i').' WIB';
            Mail::to($recipientEmail)->queue(new AccountDeletedMail(
                userName: $recipientName,
                userEmail: $recipientEmail,
                role: $recipientRole,
                deletedAt: $deletedAt,
                deletionReason: $reason,
            ));
            $emailSent = true;
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email pemberitahuan penghapusan akun.', [
                'email' => $recipientEmail,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'message' => $emailSent
                ? 'Akun pengguna berhasil dihapus dan email pemberitahuan telah dikirim.'
                : 'Akun pengguna berhasil dihapus, namun email pemberitahuan gagal dikirim.',
            'email_sent' => $emailSent,
        ]);
    }

    private function checkHierarchyPermission(User $actor, User $target, string $actionVerb): ?JsonResponse
    {
        if ($target->id === $actor->id) {
            return response()->json([
                'message' => "Anda tidak dapat {$actionVerb} akun yang sedang digunakan.",
            ], 422);
        }

        if ($target->role === 'super_admin') {
            return response()->json([
                'message' => 'Akun Super Admin tidak dapat dinonaktifkan atau dihapus.',
            ], 403);
        }

        if ($target->role === 'admin' && $actor->role !== 'super_admin') {
            return response()->json([
                'message' => 'Hanya Super Admin yang dapat mengelola akun Admin.',
            ], 403);
        }

        return null;
    }
}
