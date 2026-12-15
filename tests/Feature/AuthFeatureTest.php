<?php

namespace Tests\Feature;

use App\Mail\EmailOtpMail;
use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelamar_register_rejects_non_gmail_domain(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Andi Pelamar',
            'email' => 'andi@yahoo.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'pelamar',
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        Mail::assertNothingQueued();
    }

    public function test_register_rejects_weak_password_and_disposable_domain(): void
    {
        Mail::fake();

        $weakPassword = $this->postJson('/api/auth/register', [
            'name' => 'Budi Pelamar',
            'email' => 'budi.valid@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'pelamar',
        ]);

        $weakPassword
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $disposableCompany = $this->postJson('/api/auth/register', [
            'name' => 'HR Sementara',
            'email' => 'hrd@mailinator.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'perusahaan',
        ]);

        $disposableCompany
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_pelamar_can_register_verify_otp_and_fetch_me(): void
    {
        Mail::fake();

        $register = $this->postJson('/api/auth/register', [
            'name' => 'Siti Pelamar',
            'email' => 'siti.pelamar@gmail.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'pelamar',
        ]);

        $register->assertStatus(201);

        $capturedOtp = '';
        Mail::assertQueued(EmailOtpMail::class, function (EmailOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;

            return $mail->hasTo('siti.pelamar@gmail.com');
        });

        $this->assertNotSame('', $capturedOtp);

        $verify = $this->postJson('/api/auth/verify-otp', [
            'email' => 'siti.pelamar@gmail.com',
            'otp' => $capturedOtp,
        ]);

        $verify
            ->assertStatus(200)
            ->assertJsonPath('needs_profile_completion', true)
            ->assertJsonStructure(['token', 'user' => ['id', 'email', 'role', 'profile_status']]);

        $token = $verify->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.email', 'siti.pelamar@gmail.com');
    }

    public function test_company_can_register_with_office_email_domain(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Rekrutmen Mandiri',
            'email' => 'hrd@mandiritech.co.id',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'perusahaan',
        ]);

        $response->assertStatus(201);

        Mail::assertQueued(EmailOtpMail::class, fn (EmailOtpMail $mail) => $mail->hasTo('hrd@mandiritech.co.id'));
    }

    public function test_forgot_and_reset_password_via_otp(): void
    {
        Mail::fake();

        $user = User::create([
            'name' => 'Rudi Reset',
            'email' => 'rudi.reset@gmail.com',
            'password' => 'OldPass123',
            'role' => 'pelamar',
            'is_active' => true,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->postJson('/api/auth/forgot-password', [
            'email' => 'rudi.reset@gmail.com',
        ])->assertStatus(200);

        $resetOtp = '';
        Mail::assertQueued(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$resetOtp) {
            $resetOtp = $mail->otpCode;

            return $mail->hasTo('rudi.reset@gmail.com');
        });

        $this->postJson('/api/auth/reset-password', [
            'email' => 'rudi.reset@gmail.com',
            'otp' => $resetOtp,
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertStatus(200);

        $this->postJson('/api/auth/login', [
            'email' => 'rudi.reset@gmail.com',
            'password' => 'NewPass123',
        ])
            ->assertStatus(200)
            ->assertJsonStructure(['token', 'user']);
    }
}
