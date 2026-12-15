<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobVacancy;
use App\Models\SavedJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavedJobController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = SavedJob::query()
            ->where('user_id', $user->id)
            ->with(['jobVacancy.company', 'jobVacancy.category']);

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->whereHas('jobVacancy', function (Builder $jobQuery) use ($term) {
                $jobQuery
                    ->whereRaw('LOWER(title) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(location) LIKE ?', [$term])
                    ->orWhereHas('company', function (Builder $companyQuery) use ($term) {
                        $companyQuery->whereRaw('LOWER(name) LIKE ?', [$term]);
                    });
            });
        }

        $perPage = (int) $request->query('per_page', 10);
        $perPage = max(1, min($perPage, 50));

        $paginator = $query->orderByDesc('created_at')->paginate($perPage);
        $today = now()->toDateString();

        $items = collect($paginator->items())->map(function (SavedJob $savedJob) use ($today) {
            $job = $savedJob->jobVacancy;
            $unavailableReason = null;

            if (! $job || $job->status !== 'published') {
                $unavailableReason = 'closed';
            } elseif ($job->deadline && $job->deadline->toDateString() < $today) {
                $unavailableReason = 'expired';
            }

            $jobData = null;
            if ($job) {
                $jobData = $job->toArray();
                if (! $job->is_salary_visible) {
                    $jobData['salary_min'] = null;
                    $jobData['salary_max'] = null;
                }
                $jobData['is_saved'] = true;
            }

            return [
                'id' => $savedJob->id,
                'job_vacancy_id' => $savedJob->job_vacancy_id,
                'created_at' => $savedJob->created_at,
                'is_available' => $unavailableReason === null,
                'unavailable_reason' => $unavailableReason,
                'job_vacancy' => $jobData,
            ];
        });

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

    public function toggle(Request $request, string $slug): JsonResponse
    {
        $job = JobVacancy::query()->where('slug', $slug)->first();

        if (! $job) {
            return response()->json([
                'message' => 'Lowongan pekerjaan tidak ditemukan.',
            ], 404);
        }

        $user = $request->user();
        $existing = SavedJob::query()
            ->where('user_id', $user->id)
            ->where('job_vacancy_id', $job->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return response()->json([
                'message' => 'Lowongan dihapus dari daftar tersimpan.',
                'saved' => false,
                'saved_job_id' => null,
            ]);
        }

        $isExpired = $job->deadline && $job->deadline->toDateString() < now()->toDateString();
        if ($job->status !== 'published' || $isExpired) {
            return response()->json([
                'message' => 'Lowongan sudah ditutup atau melewati batas lamaran.',
            ], 422);
        }

        $savedJob = SavedJob::create([
            'user_id' => $user->id,
            'job_vacancy_id' => $job->id,
        ]);

        return response()->json([
            'message' => 'Lowongan berhasil disimpan ke favorit.',
            'saved' => true,
            'saved_job_id' => $savedJob->id,
        ], 201);
    }

    public function destroy(Request $request, SavedJob $savedJob): JsonResponse
    {
        if ($savedJob->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin menghapus lowongan tersimpan ini.',
            ], 403);
        }

        $savedJob->delete();

        return response()->json([
            'message' => 'Lowongan dihapus dari daftar tersimpan.',
        ]);
    }
}
