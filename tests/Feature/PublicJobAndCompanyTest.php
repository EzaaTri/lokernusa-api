<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicJobAndCompanyTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalog(): array
    {
        $category = JobCategory::create([
            'name' => 'Teknologi Informasi',
            'slug' => 'teknologi-informasi',
            'description' => 'Rekayasa perangkat lunak',
        ]);

        $verifiedUser = User::create([
            'name' => 'HR Nusantara',
            'email' => 'hrd@nusantara.id',
            'password' => 'Password123',
            'role' => 'perusahaan',
            'is_active' => true,
        ]);
        $verifiedCompany = Company::create([
            'user_id' => $verifiedUser->id,
            'name' => 'PT Nusantara Digital',
            'slug' => 'pt-nusantara-digital',
            'industry' => 'Teknologi Informasi',
            'location' => 'Jakarta Selatan',
            'description' => 'Perusahaan teknologi cloud.',
            'is_verified' => true,
        ]);

        $unverifiedUser = User::create([
            'name' => 'HR Baru',
            'email' => 'hrd@baru.id',
            'password' => 'Password123',
            'role' => 'perusahaan',
            'is_active' => true,
        ]);
        $unverifiedCompany = Company::create([
            'user_id' => $unverifiedUser->id,
            'name' => 'CV Karya Baru',
            'slug' => 'cv-karya-baru',
            'industry' => 'Kreatif',
            'location' => 'Bandung',
            'description' => 'Studio desain baru.',
            'is_verified' => false,
        ]);

        $visibleJob = JobVacancy::create([
            'company_id' => $verifiedCompany->id,
            'category_id' => $category->id,
            'title' => 'Senior Backend Laravel',
            'slug' => 'senior-backend-laravel',
            'location' => 'Jakarta',
            'work_mode' => 'remote',
            'employment_type' => 'full_time',
            'salary_min' => 12000000,
            'salary_max' => 18000000,
            'is_salary_visible' => true,
            'description' => 'Membangun API skala produksi.',
            'requirements' => 'Berpengalaman dengan Laravel.',
            'status' => 'published',
            'published_at' => now()->subHours(6),
            'deadline_at' => now()->addDays(20),
        ]);

        $hiddenSalaryJob = JobVacancy::create([
            'company_id' => $verifiedCompany->id,
            'category_id' => $category->id,
            'title' => 'Lead DevOps Engineer',
            'slug' => 'lead-devops-engineer',
            'location' => 'Jakarta',
            'work_mode' => 'hybrid',
            'employment_type' => 'full_time',
            'salary_min' => 20000000,
            'salary_max' => 25000000,
            'is_salary_visible' => false,
            'description' => 'Mengelola infrastruktur cloud.',
            'requirements' => 'Menguasai Linux dan CI/CD.',
            'status' => 'published',
            'published_at' => now()->subDays(14),
            'deadline_at' => now()->addDays(20),
        ]);

        return compact('category', 'verifiedCompany', 'unverifiedCompany', 'visibleJob', 'hiddenSalaryJob');
    }

    public function test_public_jobs_filter_salary_range_without_leaking_hidden_salary(): void
    {
        $this->seedCatalog();

        $all = $this->getJson('/api/jobs')->assertStatus(200);
        $hidden = collect($all->json('data'))->firstWhere('slug', 'lead-devops-engineer');
        $this->assertNotNull($hidden);
        $this->assertNull($hidden['salary_min']);
        $this->assertNull($hidden['salary_max']);

        $filtered = $this->getJson('/api/jobs?salary_min=15000000&salary_max=22000000')
            ->assertStatus(200);

        $slugs = collect($filtered->json('data'))->pluck('slug')->all();
        $this->assertContains('senior-backend-laravel', $slugs);
        $this->assertNotContains('lead-devops-engineer', $slugs);
    }

    public function test_public_jobs_filter_by_posted_within(): void
    {
        $this->seedCatalog();

        $recent = $this->getJson('/api/jobs?posted_within=24h')->assertStatus(200);
        $slugs = collect($recent->json('data'))->pluck('slug')->all();

        $this->assertSame(['senior-backend-laravel'], $slugs);
    }

    public function test_public_companies_directory_filters_and_counts_active_jobs(): void
    {
        $this->seedCatalog();

        $all = $this->getJson('/api/companies')
            ->assertStatus(200)
            ->assertJsonStructure(['data', 'industries', 'meta']);

        $this->assertCount(2, $all->json('data'));
        $first = $all->json('data.0');
        $this->assertSame('pt-nusantara-digital', $first['slug']);
        $this->assertSame(2, $first['active_jobs_count']);

        $verifiedActive = $this->getJson('/api/companies?verified=1&has_active_jobs=1')
            ->assertStatus(200);

        $this->assertCount(1, $verifiedActive->json('data'));
        $this->assertSame('pt-nusantara-digital', $verifiedActive->json('data.0.slug'));
    }

    public function test_public_company_profile_returns_company_or_404(): void
    {
        $this->seedCatalog();

        $this->getJson('/api/companies/pt-nusantara-digital')
            ->assertStatus(200)
            ->assertJsonPath('company.name', 'PT Nusantara Digital')
            ->assertJsonPath('active_jobs_count', 2);

        $this->getJson('/api/companies/perusahaan-tidak-ada')
            ->assertStatus(404);
    }
}
