<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\SavedJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class JobVacancyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = JobVacancy::query()
            ->active()
            ->with(['company', 'category']);

        $search = trim((string) $request->query('search', ''));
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

        $category = trim((string) $request->query('category', ''));
        if ($category !== '') {
            if (Str::isUuid($category)) {
                $query->where('category_id', $category);
            } else {
                $query->whereHas('category', function (Builder $catQuery) use ($category) {
                    $catQuery->where('slug', $category);
                });
            }
        }

        $location = trim((string) $request->query('location', ''));
        if ($location !== '') {
            $locationTerm = '%'.mb_strtolower($location).'%';
            $query->whereRaw('LOWER(location) LIKE ?', [$locationTerm]);
        }

        $employmentType = trim((string) $request->query('employment_type', ''));
        if ($employmentType !== '') {
            $query->where('employment_type', $employmentType);
        }

        $workMode = trim((string) $request->query('work_mode', ''));
        if ($workMode !== '') {
            $query->where('work_mode', $workMode);
        }

        $salaryVisibleOnly = filter_var($request->query('salary_visible_only', false), FILTER_VALIDATE_BOOLEAN);
        $salaryMinRaw = trim((string) $request->query('salary_min', ''));
        $salaryMaxRaw = trim((string) $request->query('salary_max', ''));
        $salaryMin = ($salaryMinRaw !== '' && is_numeric($salaryMinRaw)) ? max(0, (int) $salaryMinRaw) : null;
        $salaryMax = ($salaryMaxRaw !== '' && is_numeric($salaryMaxRaw)) ? max(0, (int) $salaryMaxRaw) : null;

        if ($salaryMin !== null && $salaryMax !== null && $salaryMin > $salaryMax) {
            [$salaryMin, $salaryMax] = [$salaryMax, $salaryMin];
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

        $postedWithin = trim((string) $request->query('posted_within', ''));
        $postedSince = match ($postedWithin) {
            '24h' => now()->subHours(24),
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => null,
        };
        if ($postedSince !== null) {
            $query->whereRaw('COALESCE(published_at, created_at) >= ?', [$postedSince->toDateTimeString()]);
        }

        $sort = trim((string) $request->query('sort', 'latest'));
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

        $perPage = (int) $request->query('per_page', 9);
        $perPage = max(1, min($perPage, 50));

        $paginator = $query->paginate($perPage);
        $rawItems = collect($paginator->items());
        $savedIds = $this->getSavedJobIds($request, $rawItems->pluck('id')->all());

        $items = $rawItems->map(
            fn (JobVacancy $job) => $this->formatPublicJob($job, isset($savedIds[$job->id]))
        );

        return response()->json([
            'data' => $items,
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

        $allIds = array_merge([$job->id], $relatedRaw->pluck('id')->all());
        $savedIds = $this->getSavedJobIds($request, $allIds);

        $relatedJobs = $relatedRaw->map(
            fn (JobVacancy $item) => $this->formatPublicJob($item, isset($savedIds[$item->id]))
        );

        $myApplication = null;
        $user = $request->user('sanctum');
        if ($user && $user->role === 'pelamar') {
            $myApplication = JobApplication::query()
                ->where('job_vacancy_id', $job->id)
                ->where('user_id', $user->id)
                ->first();
        }

        return response()->json([
            'job' => $this->formatPublicJob($job, isset($savedIds[$job->id])),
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
