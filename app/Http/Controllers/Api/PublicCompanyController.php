<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\JobVacancy;
use App\Models\SavedJob;
use App\Support\PublicCatalogCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PublicCompanyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $industry = trim((string) $request->query('industry', ''));
        $verified = trim((string) $request->query('verified', ''));
        $hasActiveJobs = trim((string) $request->query('has_active_jobs', ''));
        $perPage = max(1, min((int) $request->query('per_page', 12), 48));
        $page = max(1, (int) $request->query('page', 1));

        $cacheKey = PublicCatalogCache::key('companies', [
            'search' => mb_strtolower($search),
            'industry' => mb_strtolower($industry),
            'verified' => $verified,
            'has_active_jobs' => $hasActiveJobs,
            'per_page' => $perPage,
            'page' => $page,
        ]);

        $payload = Cache::remember($cacheKey, 300, function () use (
            $search,
            $industry,
            $verified,
            $hasActiveJobs,
            $perPage,
            $page
        ): array {
            $query = Company::query()
                ->withCount([
                    'jobVacancies as active_jobs_count' => function (Builder $jobQuery) {
                        $jobQuery->active();
                    },
                ]);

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

            if ($industry !== '') {
                $query->whereRaw('LOWER(industry) = ?', [mb_strtolower($industry)]);
            }

            if ($verified === 'true' || $verified === '1') {
                $query->where('is_verified', true);
            }

            if ($hasActiveJobs === 'true' || $hasActiveJobs === '1') {
                $query->whereHas('jobVacancies', function (Builder $jobQuery) {
                    $jobQuery->active();
                });
            }

            $paginator = $query
                ->orderByDesc('is_verified')
                ->orderByDesc('active_jobs_count')
                ->orderBy('name')
                ->paginate($perPage, ['*'], 'page', $page);

            $industries = Company::query()
                ->whereNotNull('industry')
                ->where('industry', '!=', '')
                ->distinct()
                ->orderBy('industry')
                ->pluck('industry')
                ->values()
                ->all();

            return [
                'data' => collect($paginator->items())->map->toArray()->values()->all(),
                'industries' => $industries,
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ];
        });

        return response()->json($payload);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $cacheKey = PublicCatalogCache::key('company_detail', ['slug' => $slug]);
        $cached = Cache::get($cacheKey);

        if ($cached === null) {
            $company = Company::query()
                ->where('slug', $slug)
                ->first();

            if (! $company) {
                return response()->json([
                    'message' => 'Profil perusahaan tidak ditemukan.',
                ], 404);
            }

            $activeJobs = JobVacancy::query()
                ->active()
                ->where('company_id', $company->id)
                ->with(['company', 'category'])
                ->orderByDesc('published_at')
                ->orderByDesc('created_at')
                ->get()
                ->map(static function (JobVacancy $job): array {
                    $data = $job->toArray();
                    if (! $job->is_salary_visible) {
                        $data['salary_min'] = null;
                        $data['salary_max'] = null;
                    }
                    $data['is_saved'] = false;

                    return $data;
                })
                ->values()
                ->all();

            $cached = [
                'company' => $company->toArray(),
                'active_jobs_count' => count($activeJobs),
                'jobs' => $activeJobs,
            ];

            Cache::put($cacheKey, $cached, 300);
        }

        $jobs = $cached['jobs'];
        $user = $request->user('sanctum');
        if ($user && $user->role === 'pelamar' && ! empty($jobs)) {
            $savedIds = SavedJob::query()
                ->where('user_id', $user->id)
                ->whereIn('job_vacancy_id', array_column($jobs, 'id'))
                ->pluck('job_vacancy_id')
                ->flip()
                ->all();

            if (! empty($savedIds)) {
                $jobs = array_map(static function (array $item) use ($savedIds): array {
                    $item['is_saved'] = isset($savedIds[$item['id']]);

                    return $item;
                }, $jobs);
            }
        }

        return response()->json([
            'company' => $cached['company'],
            'active_jobs_count' => $cached['active_jobs_count'],
            'jobs' => $jobs,
        ]);
    }
}
