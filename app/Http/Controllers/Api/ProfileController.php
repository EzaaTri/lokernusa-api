<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
            $rules['company_website'] = ['nullable', 'url', 'max:255'];
            $rules['company_description'] = ['nullable', 'string', 'max:2000'];
            $rules['company_logo'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
            $rules['remove_company_logo'] = ['nullable'];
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
        ]);

        $removeAvatar = filter_var($request->input('remove_avatar', false), FILTER_VALIDATE_BOOLEAN);
        $removeDefaultCv = filter_var($request->input('remove_default_cv', false), FILTER_VALIDATE_BOOLEAN);
        $removeCompanyLogo = filter_var($request->input('remove_company_logo', false), FILTER_VALIDATE_BOOLEAN);

        DB::transaction(function () use ($request, $user, $validated, $removeAvatar, $removeDefaultCv, $removeCompanyLogo) {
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
                    ];

                    if ($companyName !== $company->name) {
                        $updateData['slug'] = $this->generateUniqueCompanySlug($companyName, $company->id);
                    }

                    $company->update($updateData);
                } else {
                    $user->company()->create([
                        'name' => $companyName,
                        'slug' => $this->generateUniqueCompanySlug($companyName),
                        'industry' => $validated['company_industry'] ?? null,
                        'location' => $validated['company_location'] ?? ($validated['city'] ?? null),
                        'website' => $validated['company_website'] ?? null,
                        'description' => $validated['company_description'] ?? null,
                        'logo_path' => $logoPath,
                    ]);
                }
            }
        });

        $user->refresh()->load('company');

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => $user,
        ]);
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
