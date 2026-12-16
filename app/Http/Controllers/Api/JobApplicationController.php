<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class JobApplicationController extends Controller
{
    public function apply(Request $request, string $slug): JsonResponse
    {
        $job = JobVacancy::query()
            ->active()
            ->where('slug', $slug)
            ->first();

        if (! $job) {
            return response()->json([
                'message' => 'Lowongan pekerjaan tidak ditemukan atau sudah ditutup.',
            ], 404);
        }

        $user = $request->user();
        $profileStatus = $user->profile_status;
        if (! ($profileStatus['is_complete'] ?? true)) {
            return response()->json([
                'message' => 'Lengkapi data profil Anda terlebih dahulu sebelum melamar pekerjaan.',
                'requires_profile_completion' => true,
                'missing_fields' => $profileStatus['missing_fields'] ?? [],
            ], 422);
        }

        $alreadyApplied = JobApplication::query()
            ->where('job_vacancy_id', $job->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($alreadyApplied) {
            return response()->json([
                'message' => 'Anda sudah mengirim lamaran untuk lowongan ini.',
            ], 422);
        }

        $rawLinks = $request->input('portfolio_links');
        $parsedLinks = null;

        if (is_string($rawLinks) && trim($rawLinks) !== '') {
            $decoded = json_decode($rawLinks, true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                return response()->json([
                    'message' => 'Format daftar tautan portofolio tidak valid.',
                    'errors' => [
                        'portfolio_links' => ['Format daftar tautan portofolio tidak valid.'],
                    ],
                ], 422);
            }
            $parsedLinks = $decoded;
        } elseif (is_array($rawLinks)) {
            $parsedLinks = $rawLinks;
        }

        if (is_array($parsedLinks)) {
            $parsedLinks = array_values(array_filter($parsedLinks, function ($item) {
                if (! is_array($item)) {
                    return true;
                }
                $label = trim((string) ($item['label'] ?? ''));
                $url = trim((string) ($item['url'] ?? ''));

                return $label !== '' || $url !== '';
            }));
        }

        $useDefaultCv = filter_var($request->input('use_default_cv', false), FILTER_VALIDATE_BOOLEAN);

        if ($useDefaultCv && (! $user->default_cv_path || ! Storage::disk('local')->exists($user->default_cv_path))) {
            return response()->json([
                'message' => 'Anda belum memiliki CV utama di profil. Unggah CV utama di halaman profil atau unggah file CV baru.',
                'errors' => [
                    'cv' => ['CV utama belum tersedia di profil Anda.'],
                ],
            ], 422);
        }

        $dataToValidate = [
            'cv' => $request->file('cv'),
            'cover_letter' => $request->input('cover_letter'),
            'portfolio_url' => $request->input('portfolio_url'),
            'portfolio_links' => $parsedLinks,
        ];

        $cvRules = $useDefaultCv
            ? ['nullable', 'file', 'mimes:pdf', 'max:5120']
            : ['required', 'file', 'mimes:pdf', 'max:5120'];

        $validator = Validator::make($dataToValidate, [
            'cv' => $cvRules,
            'cover_letter' => ['nullable', 'string', 'max:3000'],
            'portfolio_url' => ['nullable', 'url:http,https', 'max:255'],
            'portfolio_links' => ['nullable', 'array', 'max:3'],
            'portfolio_links.*.label' => ['required', 'string', 'max:50'],
            'portfolio_links.*.url' => ['required', 'url:http,https', 'max:255'],
        ], [
            'cv.required' => 'File CV wajib diunggah.',
            'cv.file' => 'CV harus berupa file yang valid.',
            'cv.mimes' => 'File CV harus berformat PDF.',
            'cv.max' => 'Ukuran file CV maksimal 5 MB.',
            'portfolio_url.url' => 'Tautan portofolio harus berupa URL yang valid.',
            'portfolio_links.array' => 'Daftar tautan portofolio harus berupa array.',
            'portfolio_links.max' => 'Maksimal 3 tautan portofolio yang diperbolehkan.',
            'portfolio_links.*.label.required' => 'Label tautan wajib diisi.',
            'portfolio_links.*.label.max' => 'Label tautan maksimal 50 karakter.',
            'portfolio_links.*.url.required' => 'URL tautan wajib diisi.',
            'portfolio_links.*.url.url' => 'Setiap tautan harus berupa URL yang valid diawali http atau https.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $cleanLinks = [];

        if (! empty($validated['portfolio_links'])) {
            foreach ($validated['portfolio_links'] as $link) {
                $cleanLinks[] = [
                    'label' => trim((string) $link['label']),
                    'url' => trim((string) $link['url']),
                ];
            }
        } elseif (! empty($validated['portfolio_url'])) {
            $cleanLinks[] = [
                'label' => 'Portofolio',
                'url' => trim((string) $validated['portfolio_url']),
            ];
        }

        if ($useDefaultCv && ! $request->hasFile('cv')) {
            $cvPath = 'cvs/'.Str::uuid()->toString().'.pdf';
            Storage::disk('local')->copy($user->default_cv_path, $cvPath);
            $cvOriginalName = $user->default_cv_original_name ?: 'cv-utama.pdf';
        } else {
            $cvFile = $request->file('cv');
            $cvPath = $cvFile->store('cvs', 'local');
            $cvOriginalName = $cvFile->getClientOriginalName();
        }

        $application = JobApplication::create([
            'job_vacancy_id' => $job->id,
            'user_id' => $user->id,
            'cv_path' => $cvPath,
            'cv_original_name' => $cvOriginalName,
            'cover_letter' => $validated['cover_letter'] ?? null,
            'portfolio_url' => $cleanLinks[0]['url'] ?? null,
            'portfolio_links' => $cleanLinks,
            'status' => 'submitted',
        ]);

        $application->load(['jobVacancy.company', 'jobVacancy.category']);

        AppNotification::notifyUser(
            $application->jobVacancy?->company?->user_id,
            'new_application',
            'Pelamar Baru Masuk',
            "{$user->name} baru saja melamar pada posisi {$job->title}.",
            "/perusahaan/pelamar?job_vacancy_id={$job->id}"
        );

        return response()->json([
            'message' => 'Lamaran pekerjaan berhasil dikirim.',
            'application' => $application,
        ], 201);
    }

    public function myApplications(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = JobApplication::query()
            ->where('user_id', $user->id)
            ->with(['jobVacancy.company', 'jobVacancy.category']);

        $status = trim((string) $request->query('status', ''));
        if ($status !== '') {
            $query->where('status', $status);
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

    public function cancel(Request $request, JobApplication $application): JsonResponse
    {
        if ($application->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin membatalkan lamaran ini.',
            ], 403);
        }

        if ($application->status !== 'submitted') {
            return response()->json([
                'message' => 'Lamaran hanya dapat dibatalkan selama statusnya masih Dikirim.',
            ], 422);
        }

        if ($application->cv_path && Storage::disk('local')->exists($application->cv_path)) {
            Storage::disk('local')->delete($application->cv_path);
        }

        $application->delete();

        return response()->json([
            'message' => 'Lamaran berhasil dibatalkan.',
        ]);
    }

    public function downloadCv(Request $request, JobApplication $application): Response
    {
        $user = $request->user();
        $application->loadMissing('jobVacancy');

        $isAdmin = in_array($user->role, ['admin', 'super_admin'], true);
        $isOwnerApplicant = $application->user_id === $user->id;
        $isOwnerCompany = $user->role === 'perusahaan'
            && $user->company
            && $application->jobVacancy
            && $application->jobVacancy->company_id === $user->company->id;

        if (! $isAdmin && ! $isOwnerApplicant && ! $isOwnerCompany) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin mengunduh file CV ini.',
            ], 403);
        }

        if (! $application->cv_path || ! Storage::disk('local')->exists($application->cv_path)) {
            return response()->json([
                'message' => 'File CV tidak ditemukan.',
            ], 404);
        }

        return Storage::disk('local')->response(
            $application->cv_path,
            $application->cv_original_name ?: 'cv.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }
}
