<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

    public function toggleActive(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'Anda tidak dapat menonaktifkan akun admin yang sedang digunakan.',
            ], 422);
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
        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun admin yang sedang digunakan.',
            ], 422);
        }

        $user->load(['company', 'jobApplications']);

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        if ($user->company?->logo_path && Storage::disk('public')->exists($user->company->logo_path)) {
            Storage::disk('public')->delete($user->company->logo_path);
        }
        foreach ($user->jobApplications as $application) {
            if ($application->cv_path && Storage::disk('local')->exists($application->cv_path)) {
                Storage::disk('local')->delete($application->cv_path);
            }
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'Akun pengguna berhasil dihapus.',
        ]);
    }
}
