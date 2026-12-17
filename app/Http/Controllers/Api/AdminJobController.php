<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\JobVacancy;
use App\Support\PublicCatalogCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminJobController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = JobVacancy::query()
            ->with(['company:id,name,is_verified', 'category:id,name'])
            ->withCount('applications');

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(function (Builder $subQuery) use ($term) {
                $subQuery
                    ->whereRaw('LOWER(title) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(location) LIKE ?', [$term])
                    ->orWhereHas('company', function (Builder $compQuery) use ($term) {
                        $compQuery->whereRaw('LOWER(name) LIKE ?', [$term]);
                    });
            });
        }

        $status = trim((string) $request->query('status', ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        $categoryId = trim((string) $request->query('category_id', ''));
        if ($categoryId !== '') {
            $query->where('category_id', $categoryId);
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

    public function updateStatus(Request $request, JobVacancy $job): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['published', 'draft', 'closed'])],
        ], [
            'status.required' => 'Status lowongan wajib dipilih.',
            'status.in' => 'Status lowongan tidak valid.',
        ]);

        $updateData = ['status' => $validated['status']];
        if ($validated['status'] === 'published' && ! $job->published_at) {
            $updateData['published_at'] = now();
        }

        $job->update($updateData);
        PublicCatalogCache::bump();
        $job->refresh()->load(['company:id,user_id,name,is_verified', 'category:id,name'])->loadCount('applications');

        $statusLabels = [
            'published' => 'Aktif',
            'draft' => 'Draf',
            'closed' => 'Ditutup',
        ];
        $statusLabel = $statusLabels[$job->status] ?? $job->status;

        AppNotification::notifyUser(
            $job->company?->user_id,
            'job_moderation',
            'Status Lowongan Dimoderasi Admin',
            "Admin mengubah status lowongan {$job->title} menjadi {$statusLabel}.",
            '/perusahaan/dasbor'
        );

        return response()->json([
            'message' => 'Status lowongan berhasil diperbarui.',
            'job' => $job,
        ]);
    }

    public function destroy(JobVacancy $job): JsonResponse
    {
        $job->delete();
        PublicCatalogCache::bump();

        return response()->json([
            'message' => 'Lowongan pekerjaan berhasil dihapus oleh admin.',
        ]);
    }
}
