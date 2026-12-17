<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Support\PublicCatalogCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompanyJobController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $company = $this->resolveCompany($request);

        if (! $company) {
            return response()->json([
                'company' => null,
                'profile_status' => $user->profile_status,
                'stats' => [
                    'total_jobs' => 0,
                    'published_jobs' => 0,
                    'draft_jobs' => 0,
                    'closed_jobs' => 0,
                    'total_applications' => 0,
                    'pending_applications' => 0,
                ],
                'trends' => [
                    'monthly' => $this->buildMonthlyTrends(collect(), collect()),
                ],
                'recent_jobs' => [],
            ]);
        }

        $baseQuery = $company->jobVacancies();
        $jobIds = (clone $baseQuery)->pluck('id');

        $totalJobs = (clone $baseQuery)->count();
        $publishedJobs = (clone $baseQuery)->where('status', 'published')->count();
        $draftJobs = (clone $baseQuery)->where('status', 'draft')->count();
        $closedJobs = (clone $baseQuery)->where('status', 'closed')->count();

        $totalApplications = JobApplication::query()
            ->whereIn('job_vacancy_id', $jobIds)
            ->count();
        $pendingApplications = JobApplication::query()
            ->whereIn('job_vacancy_id', $jobIds)
            ->where('status', 'submitted')
            ->count();

        $since = now()->startOfMonth()->subMonths(5);
        $jobTimestamps = (clone $baseQuery)
            ->where('created_at', '>=', $since)
            ->pluck('created_at');
        $applicationTimestamps = $jobIds->isEmpty()
            ? collect()
            : JobApplication::query()
                ->whereIn('job_vacancy_id', $jobIds)
                ->where('created_at', '>=', $since)
                ->pluck('created_at');

        $recentJobs = $company->jobVacancies()
            ->with('category')
            ->withCount('applications')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return response()->json([
            'company' => $company,
            'profile_status' => $user->profile_status,
            'stats' => [
                'total_jobs' => $totalJobs,
                'published_jobs' => $publishedJobs,
                'draft_jobs' => $draftJobs,
                'closed_jobs' => $closedJobs,
                'total_applications' => $totalApplications,
                'pending_applications' => $pendingApplications,
            ],
            'trends' => [
                'monthly' => $this->buildMonthlyTrends($jobTimestamps, $applicationTimestamps),
            ],
            'recent_jobs' => $recentJobs,
        ]);
    }

    private function buildMonthlyTrends($jobTimestamps, $applicationTimestamps): array
    {
        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $buckets = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->startOfMonth()->subMonths($i);
            $key = $date->format('Y-m');
            $buckets[$key] = [
                'month' => $key,
                'label' => $monthNames[(int) $date->format('n')].' '.$date->format('y'),
                'jobs' => 0,
                'applications' => 0,
            ];
        }

        foreach ($jobTimestamps as $createdAt) {
            $key = Carbon::parse($createdAt)->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['jobs']++;
            }
        }

        foreach ($applicationTimestamps as $createdAt) {
            $key = Carbon::parse($createdAt)->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['applications']++;
            }
        }

        return array_values($buckets);
    }

    public function index(Request $request): JsonResponse
    {
        $company = $this->resolveCompany($request);

        if (! $company) {
            $perPage = max(1, min((int) $request->query('per_page', 10), 50));

            return response()->json([
                'data' => [],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $perPage,
                    'total' => 0,
                ],
            ]);
        }

        $query = $company->jobVacancies()
            ->with('category')
            ->withCount('applications');

        $status = trim((string) $request->query('status', ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(function ($subQuery) use ($term) {
                $subQuery
                    ->whereRaw('LOWER(title) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(location) LIKE ?', [$term]);
            });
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

    public function store(Request $request): JsonResponse
    {
        if ($blockResponse = $this->ensureCompanyCanPost($request)) {
            return $blockResponse;
        }

        $company = $this->resolveCompany($request);
        $validated = $this->validateJobPayload($request);

        $status = $validated['status'] ?? 'published';

        $job = $company->jobVacancies()->create([
            'category_id' => $validated['category_id'],
            'title' => trim($validated['title']),
            'slug' => $this->generateUniqueSlug($validated['title']),
            'location' => trim($validated['location']),
            'employment_type' => $validated['employment_type'],
            'work_mode' => $validated['work_mode'],
            'salary_min' => $validated['salary_min'] ?? null,
            'salary_max' => $validated['salary_max'] ?? null,
            'is_salary_visible' => $validated['is_salary_visible'] ?? true,
            'deadline' => $validated['deadline'] ?? null,
            'description' => $validated['description'],
            'requirements' => $validated['requirements'],
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
        ]);

        $job->load(['category', 'company']);
        PublicCatalogCache::bump();

        return response()->json([
            'message' => 'Lowongan pekerjaan berhasil dibuat.',
            'job' => $job,
        ], 201);
    }

    public function show(Request $request, JobVacancy $job): JsonResponse
    {
        $company = $this->resolveCompany($request);

        if (! $company || $job->company_id !== $company->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin mengakses lowongan ini.',
            ], 403);
        }

        $job->load(['category', 'company'])->loadCount('applications');

        return response()->json([
            'job' => $job,
        ]);
    }

    public function update(Request $request, JobVacancy $job): JsonResponse
    {
        if ($blockResponse = $this->ensureCompanyCanPost($request)) {
            return $blockResponse;
        }

        $company = $this->resolveCompany($request);

        if (! $company || $job->company_id !== $company->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin mengubah lowongan ini.',
            ], 403);
        }

        $validated = $this->validateJobPayload($request);

        $newTitle = trim($validated['title']);
        $status = $validated['status'] ?? $job->status;

        $updateData = [
            'category_id' => $validated['category_id'],
            'title' => $newTitle,
            'location' => trim($validated['location']),
            'employment_type' => $validated['employment_type'],
            'work_mode' => $validated['work_mode'],
            'salary_min' => $validated['salary_min'] ?? null,
            'salary_max' => $validated['salary_max'] ?? null,
            'is_salary_visible' => $validated['is_salary_visible'] ?? true,
            'deadline' => $validated['deadline'] ?? null,
            'description' => $validated['description'],
            'requirements' => $validated['requirements'],
            'status' => $status,
        ];

        if ($newTitle !== $job->title) {
            $updateData['slug'] = $this->generateUniqueSlug($newTitle, $job->id);
        }

        if ($status === 'published' && ! $job->published_at) {
            $updateData['published_at'] = now();
        }

        $job->update($updateData);
        $job->refresh()->load(['category', 'company']);
        PublicCatalogCache::bump();

        return response()->json([
            'message' => 'Lowongan pekerjaan berhasil diperbarui.',
            'job' => $job,
        ]);
    }

    public function destroy(Request $request, JobVacancy $job): JsonResponse
    {
        $company = $this->resolveCompany($request);

        if (! $company || $job->company_id !== $company->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin menghapus lowongan ini.',
            ], 403);
        }

        $job->delete();
        PublicCatalogCache::bump();

        return response()->json([
            'message' => 'Lowongan pekerjaan berhasil dihapus.',
        ]);
    }

    private function validateJobPayload(Request $request): array
    {
        $salaryMaxRules = ['nullable', 'integer', 'min:0'];
        if ($request->filled('salary_min')) {
            $salaryMaxRules[] = 'gte:salary_min';
        }

        return $request->validate([
            'category_id' => ['required', 'uuid', 'exists:job_categories,id'],
            'title' => ['required', 'string', 'max:180'],
            'location' => ['required', 'string', 'max:150'],
            'employment_type' => [
                'required',
                Rule::in(['full_time', 'part_time', 'contract', 'internship', 'freelance']),
            ],
            'work_mode' => ['required', Rule::in(['wfo', 'hybrid', 'remote'])],
            'salary_min' => ['nullable', 'integer', 'min:0'],
            'salary_max' => $salaryMaxRules,
            'is_salary_visible' => ['sometimes', 'boolean'],
            'deadline' => ['nullable', 'date'],
            'description' => ['required', 'string'],
            'requirements' => ['required', 'string'],
            'status' => ['sometimes', Rule::in(['published', 'draft', 'closed'])],
        ], [
            'category_id.required' => 'Kategori pekerjaan wajib dipilih.',
            'category_id.uuid' => 'Format kategori pekerjaan tidak valid.',
            'category_id.exists' => 'Kategori pekerjaan tidak valid.',
            'title.required' => 'Judul lowongan wajib diisi.',
            'location.required' => 'Lokasi kerja wajib diisi.',
            'employment_type.required' => 'Tipe pekerjaan wajib dipilih.',
            'employment_type.in' => 'Tipe pekerjaan tidak valid.',
            'work_mode.required' => 'Sistem kerja wajib dipilih.',
            'work_mode.in' => 'Sistem kerja harus WFO, Hybrid, atau Remote.',
            'salary_min.integer' => 'Gaji minimal harus berupa angka.',
            'salary_max.integer' => 'Gaji maksimal harus berupa angka.',
            'salary_max.gte' => 'Gaji maksimal harus lebih besar atau sama dengan gaji minimal.',
            'deadline.date' => 'Format batas lamaran tidak valid.',
            'description.required' => 'Deskripsi pekerjaan wajib diisi.',
            'requirements.required' => 'Kualifikasi pelamar wajib diisi.',
            'status.in' => 'Status lowongan tidak valid.',
        ]);
    }

    private function ensureCompanyCanPost(Request $request): ?JsonResponse
    {
        $user = $request->user();
        $profileStatus = $user->profile_status;

        if (! ($profileStatus['is_complete'] ?? false)) {
            return response()->json([
                'message' => 'Lengkapi profil dan dokumen legalitas perusahaan terlebih dahulu sebelum memasang lowongan.',
                'requires_profile_completion' => true,
                'missing_fields' => $profileStatus['missing_fields'] ?? [],
            ], 403);
        }

        if (! ($profileStatus['is_verified'] ?? false)) {
            return response()->json([
                'message' => 'Profil dan dokumen legalitas perusahaan Anda sedang menunggu verifikasi Admin. Anda dapat memasang lowongan setelah akun perusahaan terverifikasi.',
                'requires_company_verification' => true,
            ], 403);
        }

        return null;
    }

    private function resolveCompany(Request $request): ?Company
    {
        return $request->user()->company;
    }

    private function generateUniqueSlug(string $title, ?string $ignoreId = null): string
    {
        $baseSlug = Str::slug($title);
        if ($baseSlug === '') {
            $baseSlug = 'lowongan';
        }

        $slug = $baseSlug;
        $counter = 2;

        while (
            JobVacancy::where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
