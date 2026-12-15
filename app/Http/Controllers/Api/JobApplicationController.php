<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class JobApplicationController extends Controller
{
    public function apply(Request $request, string $slug): JsonResponse
    {
        $job = JobVacancy::query()
            ->active()
            ->where('slug', $slug)
            ->first();

        if (! $job) {
            return response()->json([
                'message' => 'Lowongan pekerjaan tidak ditemukan atau sudah ditutup.',
            ], 404);
        }

        $user = $request->user();

        $alreadyApplied = JobApplication::query()
            ->where('job_vacancy_id', $job->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($alreadyApplied) {
            return response()->json([
                'message' => 'Anda sudah mengirim lamaran untuk lowongan ini.',
            ], 422);
        }

        $validated = $request->validate([
            'cv' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'cover_letter' => ['nullable', 'string', 'max:3000'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
        ], [
            'cv.required' => 'File CV wajib diunggah.',
            'cv.file' => 'CV harus berupa file yang valid.',
            'cv.mimes' => 'File CV harus berformat PDF.',
            'cv.max' => 'Ukuran file CV maksimal 5 MB.',
            'portfolio_url.url' => 'Tautan portofolio harus berupa URL yang valid.',
        ]);

        $cvFile = $request->file('cv');
        $cvPath = $cvFile->store('cvs', 'local');

        $application = JobApplication::create([
            'job_vacancy_id' => $job->id,
            'user_id' => $user->id,
            'cv_path' => $cvPath,
            'cv_original_name' => $cvFile->getClientOriginalName(),
            'cover_letter' => $validated['cover_letter'] ?? null,
            'portfolio_url' => $validated['portfolio_url'] ?? null,
            'status' => 'submitted',
        ]);

        $application->load(['jobVacancy.company', 'jobVacancy.category']);

        return response()->json([
            'message' => 'Lamaran pekerjaan berhasil dikirim.',
            'application' => $application,
        ], 201);
    }

    public function myApplications(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = JobApplication::query()
            ->where('user_id', $user->id)
            ->with(['jobVacancy.company', 'jobVacancy.category']);

        $status = trim((string) $request->query('status', ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        $perPage = (int) $request->query('per_page', 10);
        $perPage = max(1, min($perPage, 50));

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

    public function cancel(Request $request, JobApplication $application): JsonResponse
    {
        if ($application->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin membatalkan lamaran ini.',
            ], 403);
        }

        if ($application->status !== 'submitted') {
            return response()->json([
                'message' => 'Lamaran hanya dapat dibatalkan selama statusnya masih Dikirim.',
            ], 422);
        }

        if ($application->cv_path && Storage::disk('local')->exists($application->cv_path)) {
            Storage::disk('local')->delete($application->cv_path);
        }

        $application->delete();

        return response()->json([
            'message' => 'Lamaran berhasil dibatalkan.',
        ]);
    }

    public function downloadCv(Request $request, JobApplication $application): Response
    {
        $user = $request->user();
        $application->loadMissing('jobVacancy');

        $isAdmin = $user->role === 'admin';
        $isOwnerApplicant = $application->user_id === $user->id;
        $isOwnerCompany = $user->role === 'perusahaan'
            && $user->company
            && $application->jobVacancy
            && $application->jobVacancy->company_id === $user->company->id;

        if (! $isAdmin && ! $isOwnerApplicant && ! $isOwnerCompany) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin mengunduh file CV ini.',
            ], 403);
        }

        if (! $application->cv_path || ! Storage::disk('local')->exists($application->cv_path)) {
            return response()->json([
                'message' => 'File CV tidak ditemukan.',
            ], 404);
        }

        return Storage::disk('local')->response(
            $application->cv_path,
            $application->cv_original_name ?: 'cv.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }
}
