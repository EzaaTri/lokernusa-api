<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\EmailOtpMail;
use App\Mail\PasswordResetOtpMail;
use App\Models\Company;
use App\Models\EmailVerificationOtp;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    private const OTP_EXPIRY_MINUTES = 10;

    private const OTP_MAX_ATTEMPTS = 5;

    private const OTP_RESEND_COOLDOWN_SECONDS = 60;

    private const DISPOSABLE_EMAIL_DOMAINS = [
        'mailinator.com',
        'yopmail.com',
        'tempmail.com',
        'temp-mail.org',
        '10minutemail.com',
        'guerrillamail.com',
        'sharklasers.com',
        'trashmail.com',
    ];

    public function register(Request $request): JsonResponse
    {
        $role = (string) $request->input('role', '');
        $normalizedEmail = strtolower(trim((string) $request->input('email', '')));
        $existingUser = $normalizedEmail !== ''
            ? User::where('email', $normalizedEmail)->first()
            : null;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) use ($existingUser) {
                    if ($existingUser && $existingUser->email_verified_at !== null) {
                        $fail('Email sudah terdaftar.');
                    }
                },
                function (string $attribute, mixed $value, \Closure $fail) use ($role) {
                    $email = strtolower(trim((string) $value));
                    $parts = explode('@', $email);
                    $domain = $parts[1] ?? '';

                    if ($role === 'pelamar' && $domain !== 'gmail.com') {
                        $fail('Pendaftaran pelamar wajib menggunakan alamat email @gmail.com.');

                        return;
                    }

                    if (in_array($domain, self::DISPOSABLE_EMAIL_DOMAINS, true)) {
                        $fail('Domain email sementara tidak diperbolehkan. Gunakan email aktif yang permanen.');
                    }
                },
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $pass = (string) $value;
                    if (! preg_match('/[A-Z]/', $pass)) {
                        $fail('Kata sandi wajib mengandung minimal 1 huruf besar.');
                    }
                    if (! preg_match('/[a-z]/', $pass)) {
                        $fail('Kata sandi wajib mengandung minimal 1 huruf kecil.');
                    }
                    if (! preg_match('/[0-9]/', $pass)) {
                        $fail('Kata sandi wajib mengandung minimal 1 angka.');
                    }
                },
            ],
            'role' => ['required', Rule::in(['pelamar', 'perusahaan'])],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:120'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'role.required' => 'Peran akun wajib dipilih.',
            'role.in' => 'Peran akun harus pelamar atau perusahaan.',
        ]);

        try {
            $user = DB::transaction(function () use ($validated, $existingUser) {
                $phone = isset($validated['phone']) && trim((string) $validated['phone']) !== '' ? trim((string) $validated['phone']) : null;
                $city = isset($validated['city']) && trim((string) $validated['city']) !== '' ? trim((string) $validated['city']) : null;

                if ($existingUser && $existingUser->email_verified_at === null) {
                    $existingUser->update([
                        'name' => trim($validated['name']),
                        'password' => $validated['password'],
                        'role' => $validated['role'],
                        'is_active' => true,
                        'phone' => $phone,
                        'city' => $city,
                    ]);

                    if ($validated['role'] === 'pelamar' && $existingUser->company) {
                        $existingUser->company->delete();
                    }

                    $user = $existingUser->refresh();
                } else {
                    $user = User::create([
                        'name' => trim($validated['name']),
                        'email' => strtolower(trim($validated['email'])),
                        'password' => $validated['password'],
                        'role' => $validated['role'],
                        'is_active' => true,
                        'phone' => $phone,
                        'city' => $city,
                    ]);
                }

                $companyName = trim((string) ($validated['company_name'] ?? ''));
                if ($validated['role'] === 'perusahaan' && $companyName !== '') {
                    if ($user->company) {
                        $user->company->update([
                            'name' => $companyName,
                            'location' => $user->city,
                        ]);
                    } else {
                        $user->company()->create([
                            'name' => $companyName,
                            'slug' => $this->generateUniqueCompanySlug($companyName),
                            'location' => $user->city,
                        ]);
                    }
                }

                $this->issueAndSendOtp($user);

                return $user;
            });
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal mengirim email kode OTP. Periksa pengaturan Gmail SMTP pada file .env.',
            ], 500);
        }

        return response()->json([
            'message' => 'Pendaftaran berhasil. Kode OTP 6 digit telah dikirim ke email Anda.',
            'requires_verification' => true,
            'email' => $user->email,
            'resend_available_in' => self::OTP_RESEND_COOLDOWN_SECONDS,
        ], 201);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 angka.',
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->first();

        if (! $user) {
            return response()->json([
                'message' => 'Akun dengan email tersebut tidak ditemukan.',
            ], 404);
        }

        if ($user->email_verified_at) {
            return response()->json([
                'message' => 'Email sudah terverifikasi sebelumnya. Silakan masuk.',
            ], 422);
        }

        $otpRecord = EmailVerificationOtp::where('user_id', $user->id)->first();

        if (! $otpRecord) {
            return response()->json([
                'message' => 'Kode OTP tidak ditemukan. Silakan kirim ulang kode OTP.',
            ], 422);
        }

        if ($otpRecord->expires_at->isPast()) {
            return response()->json([
                'message' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode OTP baru.',
            ], 422);
        }

        if ($otpRecord->attempts >= self::OTP_MAX_ATTEMPTS) {
            return response()->json([
                'message' => 'Batas 5 kali percobaan tercapai. Silakan kirim ulang kode OTP baru.',
            ], 422);
        }

        if (! Hash::check($validated['otp'], $otpRecord->code_hash)) {
            $otpRecord->increment('attempts');
            $remaining = max(0, self::OTP_MAX_ATTEMPTS - $otpRecord->attempts);

            return response()->json([
                'message' => $remaining > 0
                    ? "Kode OTP tidak sesuai. Sisa percobaan: {$remaining}."
                    : 'Batas 5 kali percobaan tercapai. Silakan kirim ulang kode OTP baru.',
                'errors' => [
                    'otp' => ['Kode OTP tidak sesuai.'],
                ],
            ], 422);
        }

        DB::transaction(function () use ($user, $otpRecord) {
            $user->forceFill(['email_verified_at' => now()])->save();
            $otpRecord->delete();
        });

        $user->refresh()->load('company');
        $token = $user->createToken('auth_token')->plainTextToken;
        $profileStatus = $user->profile_status;

        return response()->json([
            'message' => 'Email berhasil diverifikasi. Selamat datang di LokerNusa.',
            'token' => $token,
            'token_type' => 'Bearer',
            'needs_profile_completion' => ! ($profileStatus['is_complete'] ?? true),
            'user' => $user,
        ]);
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->first();

        if (! $user) {
            return response()->json([
                'message' => 'Akun dengan email tersebut tidak ditemukan.',
            ], 404);
        }

        if ($user->email_verified_at) {
            return response()->json([
                'message' => 'Email Anda sudah terverifikasi. Silakan langsung masuk.',
            ], 422);
        }

        $existingOtp = EmailVerificationOtp::where('user_id', $user->id)->first();
        if ($existingOtp) {
            $elapsed = (int) $existingOtp->last_sent_at->diffInSeconds(now());
            if ($elapsed < self::OTP_RESEND_COOLDOWN_SECONDS) {
                $retryAfter = self::OTP_RESEND_COOLDOWN_SECONDS - $elapsed;

                return response()->json([
                    'message' => "Tunggu {$retryAfter} detik sebelum mengirim ulang kode OTP.",
                    'retry_after' => $retryAfter,
                ], 429);
            }
        }

        try {
            $this->issueAndSendOtp($user);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal mengirim ulang email OTP. Periksa pengaturan Gmail SMTP pada file .env.',
            ], 500);
        }

        return response()->json([
            'message' => 'Kode OTP baru telah dikirim ke email Anda.',
            'resend_available_in' => self::OTP_RESEND_COOLDOWN_SECONDS,
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = strtolower(trim($validated['email']));
        $neutralMessage = 'Jika email terdaftar dan aktif, kode OTP 6 digit reset kata sandi telah dikirim ke email Anda.';

        $user = User::where('email', $email)->first();

        if (! $user || ! $user->is_active) {
            return response()->json([
                'message' => $neutralMessage,
                'email' => $email,
                'resend_available_in' => self::OTP_RESEND_COOLDOWN_SECONDS,
            ]);
        }

        $existingOtp = PasswordResetOtp::where('user_id', $user->id)->first();
        if ($existingOtp) {
            $elapsed = (int) $existingOtp->last_sent_at->diffInSeconds(now());
            if ($elapsed < self::OTP_RESEND_COOLDOWN_SECONDS) {
                $retryAfter = self::OTP_RESEND_COOLDOWN_SECONDS - $elapsed;

                return response()->json([
                    'message' => "Tunggu {$retryAfter} detik sebelum meminta ulang kode OTP reset kata sandi.",
                    'retry_after' => $retryAfter,
                ], 429);
            }
        }

        try {
            DB::transaction(function () use ($user) {
                $this->issueAndSendPasswordResetOtp($user);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal mengirim email kode OTP reset kata sandi. Periksa pengaturan Gmail SMTP pada file .env.',
            ], 500);
        }

        return response()->json([
            'message' => $neutralMessage,
            'email' => $user->email,
            'resend_available_in' => self::OTP_RESEND_COOLDOWN_SECONDS,
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 angka.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (! $user || ! $user->is_active) {
            return response()->json([
                'message' => 'Kode OTP tidak valid atau sudah kedaluwarsa.',
                'errors' => [
                    'otp' => ['Kode OTP tidak valid atau sudah kedaluwarsa.'],
                ],
            ], 422);
        }

        $otpRecord = PasswordResetOtp::where('user_id', $user->id)->first();

        if (! $otpRecord) {
            return response()->json([
                'message' => 'Kode OTP tidak valid atau sudah kedaluwarsa. Silakan minta kode OTP baru.',
                'errors' => [
                    'otp' => ['Kode OTP tidak ditemukan.'],
                ],
            ], 422);
        }

        if ($otpRecord->expires_at->isPast()) {
            return response()->json([
                'message' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode OTP baru.',
                'errors' => [
                    'otp' => ['Kode OTP sudah kedaluwarsa.'],
                ],
            ], 422);
        }

        if ($otpRecord->attempts >= self::OTP_MAX_ATTEMPTS) {
            return response()->json([
                'message' => 'Batas 5 kali percobaan tercapai. Silakan kirim ulang kode OTP baru.',
                'errors' => [
                    'otp' => ['Batas percobaan OTP telah tercapai.'],
                ],
            ], 422);
        }

        if (! Hash::check($validated['otp'], $otpRecord->code_hash)) {
            $otpRecord->increment('attempts');
            $remaining = max(0, self::OTP_MAX_ATTEMPTS - $otpRecord->attempts);

            return response()->json([
                'message' => $remaining > 0
                    ? "Kode OTP tidak sesuai. Sisa percobaan: {$remaining}."
                    : 'Batas 5 kali percobaan tercapai. Silakan kirim ulang kode OTP baru.',
                'errors' => [
                    'otp' => ['Kode OTP tidak sesuai.'],
                ],
            ], 422);
        }

        DB::transaction(function () use ($user, $otpRecord, $validated) {
            $user->forceFill([
                'password' => $validated['password'],
            ])->save();

            $otpRecord->delete();
            $user->tokens()->delete();
        });

        return response()->json([
            'message' => 'Kata sandi berhasil diatur ulang. Semua sesi lama telah keluar. Silakan masuk dengan kata sandi baru Anda.',
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau kata sandi salah.',
                'errors' => [
                    'email' => ['Email atau kata sandi salah.'],
                ],
            ], 422);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Akun Anda sedang dinonaktifkan oleh administrator.',
            ], 403);
        }

        if (! $user->email_verified_at) {
            return response()->json([
                'message' => 'Email Anda belum diverifikasi. Silakan masukkan kode OTP yang dikirim ke email Anda.',
                'requires_verification' => true,
                'email' => $user->email,
            ], 403);
        }

        $user->load('company');
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Berhasil masuk.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Berhasil keluar dari akun.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('company');

        return response()->json([
            'user' => $user,
        ]);
    }

    private function issueAndSendOtp(User $user): void
    {
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailVerificationOtp::updateOrCreate(
            ['user_id' => $user->id],
            [
                'code_hash' => Hash::make($otpCode),
                'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
                'attempts' => 0,
                'last_sent_at' => now(),
            ]
        );

        Mail::to($user->email)->queue(
            new EmailOtpMail($user->name, $otpCode, self::OTP_EXPIRY_MINUTES)
        );
    }

    private function issueAndSendPasswordResetOtp(User $user): void
    {
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        PasswordResetOtp::updateOrCreate(
            ['user_id' => $user->id],
            [
                'code_hash' => Hash::make($otpCode),
                'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
                'attempts' => 0,
                'last_sent_at' => now(),
            ]
        );

        Mail::to($user->email)->queue(
            new PasswordResetOtpMail($user->name, $otpCode, self::OTP_EXPIRY_MINUTES)
        );
    }

    private function generateUniqueCompanySlug(string $companyName): string
    {
        $baseSlug = Str::slug($companyName);
        if ($baseSlug === '') {
            $baseSlug = 'perusahaan';
        }

        $slug = $baseSlug;
        $counter = 2;

        while (Company::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
