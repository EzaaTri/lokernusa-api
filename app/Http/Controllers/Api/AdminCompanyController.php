<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\CompanyVerificationMail;
use App\Models\AppNotification;
use App\Models\Company;
use App\Support\PublicCatalogCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AdminCompanyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Company::query()
            ->with('user:id,name,email,is_active')
            ->withCount('jobVacancies');

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(function (Builder $subQuery) use ($term) {
                $subQuery
                    ->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(industry) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(location) LIKE ?', [$term])
                    ->orWhereHas('user', function (Builder $userQuery) use ($term) {
                        $userQuery->whereRaw('LOWER(email) LIKE ?', [$term]);
                    });
            });
        }

        $verified = trim((string) $request->query('verified', ''));
        if ($verified === 'true' || $verified === '1') {
            $query->where('is_verified', true);
        } elseif ($verified === 'false' || $verified === '0') {
            $query->where('is_verified', false);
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

    public function toggleVerify(Request $request, Company $company): JsonResponse
    {
        if ($request->has('is_verified')) {
            $validated = $request->validate([
                'is_verified' => ['required', 'boolean'],
            ]);
            $nextState = (bool) $validated['is_verified'];
        } else {
            $nextState = ! $company->is_verified;
        }

        $company->update(['is_verified' => $nextState]);
        PublicCatalogCache::bump();
        $company->refresh()->load('user:id,name,email,is_active')->loadCount('jobVacancies');

        AppNotification::notifyUser(
            $company->user_id,
            'company_verification',
            $nextState ? 'Perusahaan Terverifikasi' : 'Verifikasi Perusahaan Dibatalkan',
            $nextState
                ? "Selamat, profil perusahaan {$company->name} telah diverifikasi oleh Admin LokerNusa."
                : "Status verifikasi perusahaan {$company->name} sementara dibatalkan oleh Admin LokerNusa.",
            '/perusahaan/dasbor'
        );

        $emailSent = false;
        if ($company->user?->email) {
            try {
                Mail::to($company->user->email)->queue(
                    new CompanyVerificationMail(
                        recipientName: $company->user->name ?: $company->name,
                        companyName: $company->name,
                        isVerified: $nextState,
                        updatedAt: now()->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i').' WIB',
                    )
                );
                $emailSent = true;
            } catch (\Throwable $e) {
                $emailSent = false;
            }
        }

        return response()->json([
            'message' => $nextState
                ? 'Perusahaan berhasil diverifikasi.'
                : 'Verifikasi perusahaan berhasil dibatalkan.',
            'email_sent' => $emailSent,
            'company' => $company,
        ]);
    }

    public function downloadVerificationDocument(Company $company): Response
    {
        if (! $company->verification_document_path || ! Storage::disk('local')->exists($company->verification_document_path)) {
            return response()->json([
                'message' => 'Perusahaan ini belum mengunggah dokumen verifikasi.',
            ], 404);
        }

        $mimeType = Storage::disk('local')->mimeType($company->verification_document_path) ?: 'application/octet-stream';

        return Storage::disk('local')->response(
            $company->verification_document_path,
            $company->verification_document_original_name ?: 'dokumen-verifikasi',
            ['Content-Type' => $mimeType]
        );
    }
}
