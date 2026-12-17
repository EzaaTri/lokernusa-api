<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Company;
use App\Models\User;
use App\Support\PublicCatalogCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable'],
        ];

        if ($user->role === 'pelamar') {
            $rules['default_cv'] = ['nullable', 'file', 'mimes:pdf', 'max:5120'];
            $rules['remove_default_cv'] = ['nullable'];
        }

        if ($user->role === 'perusahaan') {
            $rules['company_name'] = ['sometimes', 'required', 'string', 'max:150'];
            $rules['company_industry'] = ['nullable', 'string', 'max:120'];
            $rules['company_location'] = ['nullable', 'string', 'max:150'];
            $rules['company_website'] = ['nullable', 'url:http,https', 'max:255'];
            $rules['company_description'] = ['nullable', 'string', 'max:2000'];
            $rules['company_logo'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
            $rules['remove_company_logo'] = ['nullable'];
            $rules['verification_document_type'] = [
                'nullable',
                'string',
                Rule::in(['nib', 'siup', 'akta_pendirian', 'surat_domisili', 'npwp_perusahaan', 'lainnya']),
            ];
            $rules['verification_document_number'] = ['nullable', 'string', 'max:120'];
            $rules['verification_document'] = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'];
            $rules['remove_verification_document'] = ['nullable'];
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Nama wajib diisi.',
            'avatar.image' => 'File foto profil harus berupa gambar.',
            'avatar.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
            'default_cv.file' => 'CV utama harus berupa file yang valid.',
            'default_cv.mimes' => 'CV utama harus berformat PDF.',
            'default_cv.max' => 'Ukuran CV utama maksimal 5 MB.',
            'company_name.required' => 'Nama perusahaan wajib diisi.',
            'company_website.url' => 'Alamat situs perusahaan harus berupa URL yang valid.',
            'company_logo.image' => 'File logo perusahaan harus berupa gambar.',
            'company_logo.mimes' => 'Format logo perusahaan harus JPG, JPEG, PNG, atau WEBP.',
            'company_logo.max' => 'Ukuran logo perusahaan maksimal 2 MB.',
            'verification_document_type.in' => 'Jenis dokumen verifikasi tidak valid.',
            'verification_document.file' => 'Dokumen verifikasi harus berupa file yang valid.',
            'verification_document.mimes' => 'Dokumen verifikasi harus berformat PDF, JPG, PNG, atau WEBP.',
            'verification_document.max' => 'Ukuran dokumen verifikasi maksimal 5 MB.',
        ]);

        $removeAvatar = filter_var($request->input('remove_avatar', false), FILTER_VALIDATE_BOOLEAN);
        $removeDefaultCv = filter_var($request->input('remove_default_cv', false), FILTER_VALIDATE_BOOLEAN);
        $removeCompanyLogo = filter_var($request->input('remove_company_logo', false), FILTER_VALIDATE_BOOLEAN);
        $removeVerificationDocument = filter_var($request->input('remove_verification_document', false), FILTER_VALIDATE_BOOLEAN);
        $hadVerificationDocumentBefore = (bool) ($user->company?->has_verification_document ?? false);

        DB::transaction(function () use (
            $request,
            $user,
            $validated,
            $removeAvatar,
            $removeDefaultCv,
            $removeCompanyLogo,
            $removeVerificationDocument
        ) {
            $avatarPath = $user->avatar_path;

            if ($request->hasFile('avatar')) {
                $newPath = $request->file('avatar')->store('avatars', 'public');
                if ($avatarPath && Storage::disk('public')->exists($avatarPath)) {
                    Storage::disk('public')->delete($avatarPath);
                }
                $avatarPath = $newPath;
            } elseif ($removeAvatar) {
                if ($avatarPath && Storage::disk('public')->exists($avatarPath)) {
                    Storage::disk('public')->delete($avatarPath);
                }
                $avatarPath = null;
            }

            $defaultCvPath = $user->default_cv_path;
            $defaultCvOriginalName = $user->default_cv_original_name;

            if ($user->role === 'pelamar') {
                if ($request->hasFile('default_cv')) {
                    $cvFile = $request->file('default_cv');
                    $newCvPath = $cvFile->store('default-cvs', 'local');
                    if ($defaultCvPath && Storage::disk('local')->exists($defaultCvPath)) {
                        Storage::disk('local')->delete($defaultCvPath);
                    }
                    $defaultCvPath = $newCvPath;
                    $defaultCvOriginalName = $cvFile->getClientOriginalName();
                } elseif ($removeDefaultCv) {
                    if ($defaultCvPath && Storage::disk('local')->exists($defaultCvPath)) {
                        Storage::disk('local')->delete($defaultCvPath);
                    }
                    $defaultCvPath = null;
                    $defaultCvOriginalName = null;
                }
            }

            $user->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'city' => $validated['city'] ?? null,
                'bio' => $validated['bio'] ?? null,
                'avatar_path' => $avatarPath,
                'default_cv_path' => $defaultCvPath,
                'default_cv_original_name' => $defaultCvOriginalName,
            ]);

            if ($user->role === 'perusahaan') {
                $company = $user->company;
                $companyName = array_key_exists('company_name', $validated)
                    ? trim((string) $validated['company_name'])
                    : ($company?->name ?? $user->name);

                $logoPath = $company?->logo_path;

                if ($request->hasFile('company_logo')) {
                    $newLogoPath = $request->file('company_logo')->store('company-logos', 'public');
                    if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                        Storage::disk('public')->delete($logoPath);
                    }
                    $logoPath = $newLogoPath;
                } elseif ($removeCompanyLogo) {
                    if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                        Storage::disk('public')->delete($logoPath);
                    }
                    $logoPath = null;
                }

                $docPath = $company?->verification_document_path;
                $docOriginalName = $company?->verification_document_original_name;
                $docSubmittedAt = $company?->verification_submitted_at;

                if ($request->hasFile('verification_document')) {
                    $docFile = $request->file('verification_document');
                    $newDocPath = $docFile->store('company-documents', 'local');
                    if ($docPath && Storage::disk('local')->exists($docPath)) {
                        Storage::disk('local')->delete($docPath);
                    }
                    $docPath = $newDocPath;
                    $docOriginalName = $docFile->getClientOriginalName();
                    $docSubmittedAt = now();
                } elseif ($removeVerificationDocument) {
                    if ($docPath && Storage::disk('local')->exists($docPath)) {
                        Storage::disk('local')->delete($docPath);
                    }
                    $docPath = null;
                    $docOriginalName = null;
                    $docSubmittedAt = null;
                }

                $docType = array_key_exists('verification_document_type', $validated)
                    ? ($validated['verification_document_type'] ?: null)
                    : $company?->verification_document_type;
                $docNumber = array_key_exists('verification_document_number', $validated)
                    ? (trim((string) $validated['verification_document_number']) ?: null)
                    : $company?->verification_document_number;

                if ($company) {
                    $updateData = [
                        'name' => $companyName,
                        'industry' => array_key_exists('company_industry', $validated)
                            ? $validated['company_industry']
                            : $company->industry,
                        'location' => array_key_exists('company_location', $validated)
                            ? $validated['company_location']
                            : $company->location,
                        'website' => array_key_exists('company_website', $validated)
                            ? $validated['company_website']
                            : $company->website,
                        'description' => array_key_exists('company_description', $validated)
                            ? $validated['company_description']
                            : $company->description,
                        'logo_path' => $logoPath,
                        'verification_document_type' => $docType,
                        'verification_document_number' => $docNumber,
                        'verification_document_path' => $docPath,
                        'verification_document_original_name' => $docOriginalName,
                        'verification_submitted_at' => $docSubmittedAt,
                    ];

                    if ($companyName !== $company->name) {
                        $updateData['slug'] = $this->generateUniqueCompanySlug($companyName, $company->id);
                    }

                    $company->update($updateData);
                } elseif ($companyName !== '') {
                    $user->company()->create([
                        'name' => $companyName,
                        'slug' => $this->generateUniqueCompanySlug($companyName),
                        'industry' => $validated['company_industry'] ?? null,
                        'location' => $validated['company_location'] ?? ($validated['city'] ?? null),
                        'website' => $validated['company_website'] ?? null,
                        'description' => $validated['company_description'] ?? null,
                        'logo_path' => $logoPath,
                        'verification_document_type' => $docType,
                        'verification_document_number' => $docNumber,
                        'verification_document_path' => $docPath,
                        'verification_document_original_name' => $docOriginalName,
                        'verification_submitted_at' => $docSubmittedAt,
                    ]);
                }
            }
        });

        $user->refresh()->load('company');

        if (
            $user->role === 'perusahaan' &&
            ! $hadVerificationDocumentBefore &&
            $user->company?->has_verification_document &&
            ! $user->company?->is_verified
        ) {
            $admins = User::query()
                ->whereIn('role', ['admin', 'super_admin'])
                ->where('is_active', true)
                ->get(['id']);

            foreach ($admins as $admin) {
                AppNotification::notifyUser(
                    $admin->id,
                    'company_verification_requested',
                    'Dokumen Verifikasi Perusahaan Masuk',
                    "{$user->company->name} telah mengunggah dokumen legalitas dan menunggu verifikasi Admin.",
                    '/admin/dasbor?tab=companies'
                );
            }
        }

        if ($user->role === 'perusahaan') {
            PublicCatalogCache::bump();
        }

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => $user,
        ]);
    }

    public function downloadVerificationDocument(Request $request): Response
    {
        $company = $request->user()->company;

        if (! $company || ! $company->verification_document_path || ! Storage::disk('local')->exists($company->verification_document_path)) {
            return response()->json([
                'message' => 'Dokumen verifikasi perusahaan belum tersedia.',
            ], 404);
        }

        $mimeType = Storage::disk('local')->mimeType($company->verification_document_path) ?: 'application/octet-stream';

        return Storage::disk('local')->response(
            $company->verification_document_path,
            $company->verification_document_original_name ?: 'dokumen-verifikasi',
            ['Content-Type' => $mimeType]
        );
    }

    public function downloadDefaultCv(Request $request): Response
    {
        $user = $request->user();

        if (! $user->default_cv_path || ! Storage::disk('local')->exists($user->default_cv_path)) {
            return response()->json([
                'message' => 'CV utama belum tersedia di profil Anda.',
            ], 404);
        }

        return Storage::disk('local')->response(
            $user->default_cv_path,
            $user->default_cv_original_name ?: 'cv-utama.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Kata sandi saat ini tidak sesuai.',
                'errors' => [
                    'current_password' => ['Kata sandi saat ini tidak sesuai.'],
                ],
            ], 422);
        }

        $user->update([
            'password' => $validated['password'],
        ]);

        $currentTokenId = $user->currentAccessToken()?->id;
        if ($currentTokenId) {
            $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        }

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    private function generateUniqueCompanySlug(string $companyName, ?string $ignoreId = null): string
    {
        $baseSlug = Str::slug($companyName);
        if ($baseSlug === '') {
            $baseSlug = 'perusahaan';
        }

        $slug = $baseSlug;
        $counter = 2;

        while (
            Company::where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
