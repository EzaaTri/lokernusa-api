<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyApplicationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $company = $request->user()->company;

        if (! $company) {
            return response()->json([
                'data' => [],
                'company_jobs' => [],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 10,
                    'total' => 0,
                ],
            ]);
        }

        $query = JobApplication::query()
            ->whereHas('jobVacancy', function (Builder $jobQuery) use ($company) {
                $jobQuery->where('company_id', $company->id);
            })
            ->with([
                'applicant:id,name,email,phone,city,bio,avatar_path',
                'jobVacancy:id,company_id,category_id,title,slug,location,employment_type,work_mode,status',
                'jobVacancy.category:id,name,slug',
            ]);

        $jobId = trim((string) $request->query('job_vacancy_id', ''));
        if ($jobId !== '') {
            $query->where('job_vacancy_id', $jobId);
        }

        $status = trim((string) $request->query('status', ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(function (Builder $subQuery) use ($term) {
                $subQuery
                    ->whereHas('applicant', function (Builder $userQuery) use ($term) {
                        $userQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$term]);
                    })
                    ->orWhereHas('jobVacancy', function (Builder $jobQuery) use ($term) {
                        $jobQuery->whereRaw('LOWER(title) LIKE ?', [$term]);
                    });
            });
        }

        $perPage = (int) $request->query('per_page', 10);
        $perPage = max(1, min($perPage, 50));

        $paginator = $query->orderByDesc('created_at')->paginate($perPage);

        $companyJobs = $company->jobVacancies()
            ->select('id', 'title', 'status')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => $paginator->items(),
            'company_jobs' => $companyJobs,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function updateStatus(Request $request, JobApplication $application): JsonResponse
    {
        $company = $request->user()->company;
        $application->loadMissing('jobVacancy');

        if (! $company || ! $application->jobVacancy || $application->jobVacancy->company_id !== $company->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin mengubah status lamaran ini.',
            ], 403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['submitted', 'reviewed', 'interview', 'accepted', 'rejected'])],
            'company_notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'status.required' => 'Status lamaran wajib dipilih.',
            'status.in' => 'Status lamaran tidak valid.',
        ]);

        $application->update([
            'status' => $validated['status'],
            'company_notes' => $validated['company_notes'] ?? null,
            'reviewed_at' => $validated['status'] === 'submitted' ? null : now(),
        ]);

        $application->refresh()->load([
            'applicant:id,name,email,phone,city,bio,avatar_path',
            'jobVacancy:id,company_id,category_id,title,slug,location,employment_type,work_mode,status',
            'jobVacancy.category:id,name,slug',
        ]);

        return response()->json([
            'message' => 'Status lamaran berhasil diperbarui.',
            'application' => $application,
        ]);
    }
}
