<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\JobVacancy;
use App\Models\SavedJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicCompanyController extends Controller
{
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
