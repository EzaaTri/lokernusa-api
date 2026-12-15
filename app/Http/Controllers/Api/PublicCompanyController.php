<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\JobVacancy;
use App\Models\SavedJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicCompanyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Company::query()
            ->withCount([
                'jobVacancies as active_jobs_count' => function (Builder $jobQuery) {
                    $jobQuery->active();
                },
            ]);

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(function (Builder $subQuery) use ($term) {
                $subQuery
                    ->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(industry) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(location) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(description) LIKE ?', [$term]);
            });
        }

        $industry = trim((string) $request->query('industry', ''));
        if ($industry !== '') {
            $query->whereRaw('LOWER(industry) = ?', [mb_strtolower($industry)]);
        }

        $verified = trim((string) $request->query('verified', ''));
        if ($verified === 'true' || $verified === '1') {
            $query->where('is_verified', true);
        }

        $hasActiveJobs = trim((string) $request->query('has_active_jobs', ''));
        if ($hasActiveJobs === 'true' || $hasActiveJobs === '1') {
            $query->whereHas('jobVacancies', function (Builder $jobQuery) {
                $jobQuery->active();
            });
        }

        $perPage = max(1, min((int) $request->query('per_page', 12), 48));
        $paginator = $query
            ->orderByDesc('is_verified')
            ->orderByDesc('active_jobs_count')
            ->orderBy('name')
            ->paginate($perPage);

        $industries = Company::query()
            ->whereNotNull('industry')
            ->where('industry', '!=', '')
            ->distinct()
            ->orderBy('industry')
            ->pluck('industry')
            ->values();

        return response()->json([
            'data' => $paginator->items(),
            'industries' => $industries,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $company = Company::query()
            ->where('slug', $slug)
            ->first();

        if (! $company) {
            return response()->json([
                'message' => 'Profil perusahaan tidak ditemukan.',
            ], 404);
        }

        $activeJobsRaw = JobVacancy::query()
            ->active()
            ->where('company_id', $company->id)
            ->with(['company', 'category'])
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->get();

        $savedIds = [];
        $user = $request->user('sanctum');
        if ($user && $user->role === 'pelamar' && $activeJobsRaw->isNotEmpty()) {
            $savedIds = SavedJob::query()
                ->where('user_id', $user->id)
                ->whereIn('job_vacancy_id', $activeJobsRaw->pluck('id')->all())
                ->pluck('job_vacancy_id')
                ->flip()
                ->all();
        }

        $activeJobs = $activeJobsRaw->map(function (JobVacancy $job) use ($savedIds) {
            $data = $job->toArray();
            if (! $job->is_salary_visible) {
                $data['salary_min'] = null;
                $data['salary_max'] = null;
            }
            $data['is_saved'] = isset($savedIds[$job->id]);

            return $data;
        });

        return response()->json([
            'company' => $company,
            'active_jobs_count' => $activeJobs->count(),
            'jobs' => $activeJobs,
        ]);
    }
}
