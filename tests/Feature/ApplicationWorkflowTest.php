<?php

namespace Tests\Feature;

use App\Mail\ApplicationStatusMail;
use App\Mail\InterviewScheduledMail;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedCompanyAndJob(): array
    {
        $category = JobCategory::create([
            'name' => 'Produk Digital',
            'slug' => 'produk-digital',
        ]);

        $companyUser = User::create([
            'name' => 'HRD Produk',
            'email' => 'hrd@produk.co.id',
            'password' => 'Password123',
            'role' => 'perusahaan',
            'is_active' => true,
        ]);
        $companyUser->forceFill(['email_verified_at' => now()])->save();

        $company = Company::create([
            'user_id' => $companyUser->id,
            'name' => 'PT Produk Hebat',
            'slug' => 'pt-produk-hebat',
            'industry' => 'Teknologi',
            'location' => 'Jakarta',
            'description' => 'Membangun aplikasi SaaS Indonesia.',
            'verification_document_type' => 'nib',
            'verification_document_number' => '1234567890123',
            'verification_document_path' => 'company-verification-docs/nib.pdf',
            'verification_document_original_name' => 'nib.pdf',
            'verification_submitted_at' => now(),
            'is_verified' => true,
        ]);

        $job = JobVacancy::create([
            'company_id' => $company->id,
            'category_id' => $category->id,
            'title' => 'Product Designer',
            'slug' => 'product-designer',
            'location' => 'Jakarta',
            'work_mode' => 'hybrid',
            'employment_type' => 'full_time',
            'salary_min' => 10000000,
            'salary_max' => 14000000,
            'is_salary_visible' => true,
            'description' => 'Merancang antarmuka web modern.',
            'requirements' => 'Menguasai Figma dan riset pengguna.',
            'status' => 'published',
            'published_at' => now(),
            'deadline_at' => now()->addDays(15),
        ]);

        return compact('category', 'companyUser', 'company', 'job');
    }

    public function test_incomplete_pelamar_profile_cannot_apply_to_job(): void
    {
        Storage::fake('local');
        $setup = $this->createVerifiedCompanyAndJob();

        $pelamar = User::create([
            'name' => 'Pelamar Baru',
            'email' => 'pelamar.baru@gmail.com',
            'password' => 'Password123',
            'role' => 'pelamar',
            'is_active' => true,
        ]);
        $pelamar->forceFill(['email_verified_at' => now()])->save();

        $response = $this->actingAs($pelamar, 'sanctum')
            ->post("/api/jobs/{$setup['job']->slug}/apply", [
                'cover_letter' => 'Saya tertarik melamar.',
                'cv' => UploadedFile::fake()->create('cv.pdf', 120, 'application/pdf'),
            ], ['Accept' => 'application/json']);

        $response
            ->assertStatus(422)
            ->assertJsonPath('requires_profile_completion', true);
    }

    public function test_pelamar_apply_save_job_and_company_interview_to_accepted_workflow(): void
    {
        Storage::fake('local');
        Mail::fake();
        $setup = $this->createVerifiedCompanyAndJob();

        $pelamar = User::create([
            'name' => 'Budi Lengkap',
            'email' => 'budi.lengkap@gmail.com',
            'password' => 'Password123',
            'role' => 'pelamar',
            'phone' => '081234567890',
            'city' => 'Bandung',
            'bio' => 'Product designer berpengalaman 3 tahun.',
            'is_active' => true,
        ]);
        $pelamar->forceFill(['email_verified_at' => now()])->save();

        $apply = $this->actingAs($pelamar, 'sanctum')
            ->post("/api/jobs/{$setup['job']->slug}/apply", [
                'cover_letter' => 'Saya siap berkontribusi untuk tim desain.',
                'portfolio_links' => [
                    ['label' => 'Dribbble', 'url' => 'https://dribbble.com/budi'],
                    ['label' => 'GitHub', 'url' => 'https://github.com/budi'],
                ],
                'cv' => UploadedFile::fake()->create('cv-budi.pdf', 200, 'application/pdf'),
            ], ['Accept' => 'application/json']);

        $apply->assertStatus(201);
        $applicationId = $apply->json('application.id');

        $this->actingAs($pelamar, 'sanctum')
            ->postJson("/api/jobs/{$setup['job']->slug}/save")
            ->assertStatus(201)
            ->assertJsonPath('saved', true);

        $this->actingAs($setup['companyUser'], 'sanctum')
            ->patchJson("/api/company/applications/{$applicationId}/status", [
                'status' => 'interview',
                'interview_scheduled_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'interview_type' => 'online',
                'interview_location' => 'https://meet.google.com/abc-defg-hij',
                'company_notes' => 'Siapkan portofolio terbaru.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('email_sent', true);

        Mail::assertQueued(InterviewScheduledMail::class, fn ($m) => $m->hasTo('budi.lengkap@gmail.com'));

        $this->actingAs($setup['companyUser'], 'sanctum')
            ->patchJson("/api/company/applications/{$applicationId}/status", [
                'status' => 'accepted',
                'company_notes' => 'Selamat bergabung.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('email_sent', true);

        Mail::assertQueued(ApplicationStatusMail::class, fn (ApplicationStatusMail $m) => $m->hasTo('budi.lengkap@gmail.com') && $m->status === 'accepted');

        $dashboard = $this->actingAs($setup['companyUser'], 'sanctum')
            ->getJson('/api/company/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('stats.total_applications', 1);

        $this->assertCount(6, $dashboard->json('trends.monthly'));
    }

    public function test_unverified_company_cannot_post_job(): void
    {
        $category = JobCategory::create([
            'name' => 'Keuangan',
            'slug' => 'keuangan',
        ]);

        $companyUser = User::create([
            'name' => 'HR Belum Verified',
            'email' => 'hrd@belumverified.co.id',
            'password' => 'Password123',
            'role' => 'perusahaan',
            'is_active' => true,
        ]);
        $companyUser->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($companyUser, 'sanctum')
            ->postJson('/api/company/jobs', [
                'category_id' => $category->id,
                'title' => 'Finance Staff',
                'location' => 'Surabaya',
                'work_mode' => 'onsite',
                'employment_type' => 'full_time',
                'description' => 'Mengelola pembukuan.',
                'requirements' => 'S1 Akuntansi.',
                'status' => 'published',
            ])
            ->assertStatus(403);
    }
}
