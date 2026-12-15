<?php

namespace Tests\Feature;

use App\Mail\AccountDeletedMail;
use App\Mail\CompanyVerificationMail;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@lokernusa.id',
            'password' => 'Password123',
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $superAdmin->forceFill(['email_verified_at' => now()])->save();

        return $superAdmin;
    }

    public function test_admin_can_verify_company_and_queue_verification_email(): void
    {
        Mail::fake();
        $superAdmin = $this->createSuperAdmin();

        $companyUser = User::create([
            'name' => 'Owner Startup',
            'email' => 'owner@startupkita.id',
            'password' => 'Password123',
            'role' => 'perusahaan',
            'is_active' => true,
        ]);
        $company = Company::create([
            'user_id' => $companyUser->id,
            'name' => 'PT Startup Kita',
            'slug' => 'pt-startup-kita',
            'industry' => 'Teknologi',
            'location' => 'Yogyakarta',
            'description' => 'Startup edukasi.',
            'is_verified' => false,
        ]);

        $this->actingAs($superAdmin, 'sanctum')
            ->patchJson("/api/admin/companies/{$company->id}/verify", [
                'is_verified' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('company.is_verified', true)
            ->assertJsonPath('email_sent', true);

        Mail::assertQueued(CompanyVerificationMail::class, fn (CompanyVerificationMail $mail) => $mail->hasTo('owner@startupkita.id') && $mail->isVerified === true);
    }

    public function test_admin_dashboard_returns_stats_and_six_month_trends(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonStructure([
                'stats' => ['total_users', 'total_companies', 'total_jobs', 'total_applications'],
                'trends' => ['monthly'],
                'recent_jobs',
                'recent_users',
            ]);

        $this->assertCount(6, $response->json('trends.monthly'));
    }

    public function test_super_admin_can_create_admin_and_delete_user_with_email(): void
    {
        Mail::fake();
        $superAdmin = $this->createSuperAdmin();

        $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/admin/admins', [
                'name' => 'Admin Moderasi',
                'email' => 'moderasi@lokernusa.id',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
            ])
            ->assertStatus(201)
            ->assertJsonPath('user.role', 'admin');

        $pelamar = User::create([
            'name' => 'Akun Spam',
            'email' => 'spam.user@gmail.com',
            'password' => 'Password123',
            'role' => 'pelamar',
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin, 'sanctum')
            ->deleteJson("/api/admin/users/{$pelamar->id}", [
                'reason' => 'Melanggar ketentuan komunitas.',
            ])
            ->assertStatus(200);

        $this->assertDatabaseMissing('users', ['id' => $pelamar->id]);

        Mail::assertQueued(AccountDeletedMail::class, fn (AccountDeletedMail $mail) => $mail->hasTo('spam.user@gmail.com') && $mail->deletionReason === 'Melanggar ketentuan komunitas.');
    }

    public function test_pelamar_cannot_access_admin_endpoints(): void
    {
        $pelamar = User::create([
            'name' => 'User Biasa',
            'email' => 'biasa@gmail.com',
            'password' => 'Password123',
            'role' => 'pelamar',
            'is_active' => true,
        ]);

        $this->actingAs($pelamar, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertStatus(403);
    }
}
