<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\SavedJob;
use App\Support\PublicCatalogCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class JobVacancyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $location = trim((string) $request->query('location', ''));
        $employmentType = trim((string) $request->query('employment_type', ''));
        $workMode = trim((string) $request->query('work_mode', ''));
        $salaryVisibleOnly = filter_var($request->query('salary_visible_only', false), FILTER_VALIDATE_BOOLEAN);
        $salaryMinRaw = trim((string) $request->query('salary_min', ''));
        $salaryMaxRaw = trim((string) $request->query('salary_max', ''));
        $salaryMin = ($salaryMinRaw !== '' && is_numeric($salaryMinRaw)) ? max(0, (int) $salaryMinRaw) : null;
        $salaryMax = ($salaryMaxRaw !== '' && is_numeric($salaryMaxRaw)) ? max(0, (int) $salaryMaxRaw) : null;

        if ($salaryMin !== null && $salaryMax !== null && $salaryMin > $salaryMax) {
            [$salaryMin, $salaryMax] = [$salaryMax, $salaryMin];
        }

        $postedWithin = trim((string) $request->query('posted_within', ''));
        $sort = trim((string) $request->query('sort', 'latest'));
        $perPage = max(1, min((int) $request->query('per_page', 9), 50));
        $page = max(1, (int) $request->query('page', 1));

        $cacheKey = PublicCatalogCache::key('jobs', [
            'search' => mb_strtolower($search),
            'category' => $category,
            'location' => mb_strtolower($location),
            'employment_type' => $employmentType,
            'work_mode' => $workMode,
            'salary_visible_only' => $salaryVisibleOnly,
            'salary_min' => $salaryMin,
            'salary_max' => $salaryMax,
            'posted_within' => $postedWithin,
            'sort' => $sort,
            'per_page' => $perPage,
            'page' => $page,
        ]);

        $payload = Cache::remember($cacheKey, 300, function () use (
            $search,
            $category,
            $location,
            $employmentType,
            $workMode,
            $salaryVisibleOnly,
            $salaryMin,
            $salaryMax,
            $postedWithin,
            $sort,
            $perPage,
            $page
        ): array {
            $query = JobVacancy::query()
                ->active()
                ->with(['company', 'category']);

            if ($search !== '') {
                $term = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $subQuery) use ($term) {
                    $subQuery
                        ->whereRaw('LOWER(title) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(location) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(description) LIKE ?', [$term])
                        ->orWhereHas('company', function (Builder $companyQuery) use ($term) {
                            $companyQuery->whereRaw('LOWER(name) LIKE ?', [$term]);
                        });
                });
            }

            if ($category !== '') {
                if (Str::isUuid($category)) {
                    $query->where('category_id', $category);
                } else {
                    $query->whereHas('category', function (Builder $catQuery) use ($category) {
                        $catQuery->where('slug', $category);
                    });
                }
            }

            if ($location !== '') {
                $locationTerm = '%'.mb_strtolower($location).'%';
                $query->whereRaw('LOWER(location) LIKE ?', [$locationTerm]);
            }

            if ($employmentType !== '') {
                $query->where('employment_type', $employmentType);
            }

            if ($workMode !== '') {
                $query->where('work_mode', $workMode);
            }

            if ($salaryVisibleOnly || $salaryMin !== null || $salaryMax !== null) {
                $query->where('is_salary_visible', true)
                    ->where(function (Builder $salaryQuery) {
                        $salaryQuery->whereNotNull('salary_min')
                            ->orWhereNotNull('salary_max');
                    });
            }

            if ($salaryMin !== null) {
                $query->whereRaw('COALESCE(salary_max, salary_min) >= ?', [$salaryMin]);
            }

            if ($salaryMax !== null) {
                $query->whereRaw('COALESCE(salary_min, salary_max) <= ?', [$salaryMax]);
            }

            $postedSince = match ($postedWithin) {
                '24h' => now()->subHours(24),
                '7d' => now()->subDays(7),
                '30d' => now()->subDays(30),
                default => null,
            };
            if ($postedSince !== null) {
                $query->whereRaw('COALESCE(published_at, created_at) >= ?', [$postedSince->toDateTimeString()]);
            }

            if ($sort === 'highest_salary') {
                $query
                    ->orderByRaw('CASE WHEN is_salary_visible = 1 THEN 0 ELSE 1 END ASC')
                    ->orderByRaw('COALESCE(salary_max, salary_min, 0) DESC')
                    ->orderByDesc('published_at');
            } elseif ($sort === 'deadline_soon') {
                $query
                    ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END ASC')
                    ->orderBy('deadline')
                    ->orderByDesc('published_at');
            } else {
                $query->orderByDesc('published_at')->orderByDesc('created_at');
            }

            $paginator = $query->paginate($perPage, ['*'], 'page', $page);
            $items = collect($paginator->items())
                ->map(fn (JobVacancy $job) => $this->formatPublicJob($job, false))
                ->values()
                ->all();

            return [
                'data' => $items,
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ];
        });

        $items = $payload['data'];
        if (! empty($items)) {
            $savedIds = $this->getSavedJobIds($request, array_column($items, 'id'));
            if (! empty($savedIds)) {
                $items = array_map(static function (array $item) use ($savedIds): array {
                    $item['is_saved'] = isset($savedIds[$item['id']]);

                    return $item;
                }, $items);
            }
        }

        return response()->json([
            'data' => $items,
            'meta' => $payload['meta'],
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $cacheKey = PublicCatalogCache::key('job_detail', ['slug' => $slug]);
        $cached = Cache::get($cacheKey);

        if ($cached === null) {
            $job = JobVacancy::query()
                ->active()
                ->with(['company', 'category'])
                ->where('slug', $slug)
                ->first();

            if (! $job) {
                return response()->json([
                    'message' => 'Lowongan pekerjaan tidak ditemukan atau sudah ditutup.',
                ], 404);
            }

            $relatedRaw = JobVacancy::query()
                ->active()
                ->with(['company', 'category'])
                ->where('category_id', $job->category_id)
                ->where('id', '!=', $job->id)
                ->orderByDesc('published_at')
                ->limit(3)
                ->get();

            $cached = [
                'job' => $this->formatPublicJob($job, false),
                'related_jobs' => $relatedRaw
                    ->map(fn (JobVacancy $item) => $this->formatPublicJob($item, false))
                    ->values()
                    ->all(),
            ];

            Cache::put($cacheKey, $cached, 300);
        }

        $jobData = $cached['job'];
        $relatedJobs = $cached['related_jobs'];
        $allIds = array_merge([$jobData['id']], array_column($relatedJobs, 'id'));
        $savedIds = $this->getSavedJobIds($request, $allIds);

        if (! empty($savedIds)) {
            $jobData['is_saved'] = isset($savedIds[$jobData['id']]);
            $relatedJobs = array_map(static function (array $item) use ($savedIds): array {
                $item['is_saved'] = isset($savedIds[$item['id']]);

                return $item;
            }, $relatedJobs);
        }

        $myApplication = null;
        $user = $request->user('sanctum');
        if ($user && $user->role === 'pelamar') {
            $myApplication = JobApplication::query()
                ->where('job_vacancy_id', $jobData['id'])
                ->where('user_id', $user->id)
                ->first();
        }

        return response()->json([
            'job' => $jobData,
            'has_applied' => $myApplication !== null,
            'my_application' => $myApplication,
            'related_jobs' => $relatedJobs,
        ]);
    }

    private function getSavedJobIds(Request $request, array $jobIds): array
    {
        if (empty($jobIds)) {
            return [];
        }

        $user = $request->user('sanctum');
        if (! $user || $user->role !== 'pelamar') {
            return [];
        }

        return SavedJob::query()
            ->where('user_id', $user->id)
            ->whereIn('job_vacancy_id', $jobIds)
            ->pluck('job_vacancy_id')
            ->flip()
            ->all();
    }

    private function formatPublicJob(JobVacancy $job, bool $isSaved = false): array
    {
        $data = $job->toArray();
        if (! $job->is_salary_visible) {
            $data['salary_min'] = null;
            $data['salary_max'] = null;
        }
        $data['is_saved'] = $isSaved;

        return $data;
    }
}
