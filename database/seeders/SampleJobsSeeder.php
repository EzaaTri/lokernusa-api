<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Database\Seeder;

class SampleJobsSeeder extends Seeder
{
    /**
     * Seed sample companies and job vacancies for testing.
     */
    public function run(): void
    {
        $categories = JobCategory::pluck('id', 'slug');
        if ($categories->isEmpty()) {
            return;
        }

        $budi = User::updateOrCreate(
            ['email' => 'budi@example.com'],
            [
                'name' => 'Budi Santoso',
                'password' => 'password123',
                'role' => 'pelamar',
                'phone' => '081234567890',
                'city' => 'Bandung',
                'bio' => 'Web developer yang fokus pada Laravel dan React JS.',
            ]
        );
        if (! $budi->email_verified_at) {
            $budi->forceFill(['email_verified_at' => now()])->save();
        }

        $techUser = User::updateOrCreate(
            ['email' => 'hrd@nusantaratech.id'],
            [
                'name' => 'Rina Wijaya',
                'password' => 'password123',
                'role' => 'perusahaan',
                'phone' => '0215551234',
                'city' => 'Jakarta Selatan',
                'bio' => 'Talent Acquisition di PT Nusantara Tech Indonesia.',
            ]
        );
        if (! $techUser->email_verified_at) {
            $techUser->forceFill(['email_verified_at' => now()])->save();
        }

        $techCompany = Company::updateOrCreate(
            ['user_id' => $techUser->id],
            [
                'name' => 'PT Nusantara Tech Indonesia',
                'slug' => 'pt-nusantara-tech-indonesia',
                'industry' => 'Teknologi Informasi',
                'location' => 'Jakarta Selatan',
                'website' => 'https://nusantaratech.example.id',
                'description' => 'Perusahaan pengembang perangkat lunak dan layanan cloud untuk UMKM serta korporasi di Indonesia.',
                'is_verified' => true,
            ]
        );

        $creativeUser = User::updateOrCreate(
            ['email' => 'talent@kreasidigital.id'],
            [
                'name' => 'Dimas Pratama',
                'password' => 'password123',
                'role' => 'perusahaan',
                'phone' => '0224448899',
                'city' => 'Bandung',
                'bio' => 'People Operations di CV Kreasi Digital Mandiri.',
            ]
        );
        if (! $creativeUser->email_verified_at) {
            $creativeUser->forceFill(['email_verified_at' => now()])->save();
        }

        $creativeCompany = Company::updateOrCreate(
            ['user_id' => $creativeUser->id],
            [
                'name' => 'CV Kreasi Digital Mandiri',
                'slug' => 'cv-kreasi-digital-mandiri',
                'industry' => 'Agensi Kreatif dan Pemasaran',
                'location' => 'Bandung',
                'website' => 'https://kreasidigital.example.id',
                'description' => 'Studio desain produk digital dan strategi pemasaran berbasis data di Bandung.',
                'is_verified' => true,
            ]
        );

        $jobs = [
            [
                'company_id' => $techCompany->id,
                'category_id' => $categories['teknologi-informasi'] ?? $categories->first(),
                'title' => 'Backend Developer Laravel',
                'slug' => 'backend-developer-laravel-nusantara-tech',
                'location' => 'Jakarta Selatan',
                'employment_type' => 'full_time',
                'work_mode' => 'hybrid',
                'salary_min' => 9000000,
                'salary_max' => 14000000,
                'is_salary_visible' => true,
                'deadline' => now()->addDays(30)->toDateString(),
                'description' => "Membangun dan memelihara REST API menggunakan Laravel 12 untuk aplikasi web dan mobile perusahaan.\nBekerja sama dengan tim frontend React dan tim produk dalam merancang skema database yang skalabel serta aman.",
                'requirements' => "- Pengalaman minimal 2 tahun menggunakan PHP dan Laravel\n- Menguasai perancangan REST API, MySQL, dan autentikasi token\n- Terbiasa menggunakan Git dan menulis pengujian dasar\n- Mampu berkomunikasi dengan jelas dalam tim lintas fungsi",
                'status' => 'published',
                'published_at' => now()->subDays(1),
            ],
            [
                'company_id' => $techCompany->id,
                'category_id' => $categories['teknologi-informasi'] ?? $categories->first(),
                'title' => 'Frontend Developer React JS',
                'slug' => 'frontend-developer-react-js-nusantara-tech',
                'location' => 'Jakarta Selatan',
                'employment_type' => 'full_time',
                'work_mode' => 'remote',
                'salary_min' => 8500000,
                'salary_max' => 13000000,
                'is_salary_visible' => true,
                'deadline' => now()->addDays(25)->toDateString(),
                'description' => "Mengembangkan antarmuka web modern dan responsif menggunakan React JS dan Tailwind CSS.\nMengintegrasikan API backend serta menjaga performa dan aksesibilitas halaman.",
                'requirements' => "- Menguasai JavaScript modern, React JS, dan Tailwind CSS\n- Berpengalaman mengonsumsi REST API dengan Axios atau Fetch\n- Memahami pengelolaan state dan routing SPA\n- Memiliki portofolio proyek web yang dapat ditinjau",
                'status' => 'published',
                'published_at' => now()->subDays(2),
            ],
            [
                'company_id' => $creativeCompany->id,
                'category_id' => $categories['desain-dan-kreatif'] ?? $categories->first(),
                'title' => 'UI/UX Product Designer',
                'slug' => 'ui-ux-product-designer-kreasi-digital',
                'location' => 'Bandung',
                'employment_type' => 'full_time',
                'work_mode' => 'hybrid',
                'salary_min' => 7500000,
                'salary_max' => 11500000,
                'is_salary_visible' => true,
                'deadline' => now()->addDays(21)->toDateString(),
                'description' => "Merancang alur pengguna, wireframe, prototipe interaktif, dan sistem desain untuk berbagai produk digital klien.\nMelakukan riset kegunaan bersama pengguna untuk memastikan pengalaman yang intuitif.",
                'requirements' => "- Mahir menggunakan Figma untuk komponen dan design system\n- Memiliki portofolio studi kasus desain web atau aplikasi mobile\n- Memahami prinsip desain responsif dan aksesibilitas warna\n- Mampu berkolaborasi erat dengan developer frontend",
                'status' => 'published',
                'published_at' => now()->subDays(3),
            ],
            [
                'company_id' => $creativeCompany->id,
                'category_id' => $categories['pemasaran-digital'] ?? $categories->first(),
                'title' => 'Digital Marketing Specialist',
                'slug' => 'digital-marketing-specialist-kreasi-digital',
                'location' => 'Bandung',
                'employment_type' => 'contract',
                'work_mode' => 'wfo',
                'salary_min' => 6000000,
                'salary_max' => 8500000,
                'is_salary_visible' => true,
                'deadline' => now()->addDays(18)->toDateString(),
                'description' => "Mengelola kampanye iklan berbayar di Meta Ads dan Google Ads serta menyusun laporan performa mingguan.\nMengoptimalkan konversi halaman arahan bersama tim konten dan desain.",
                'requirements' => "- Pengalaman minimal 1 tahun mengelola iklan digital berbayar\n- Mampu membaca metrik konversi dan Google Analytics\n- Kreatif dalam merancang naskah iklan berbahasa Indonesia\n- Terbiasa bekerja dengan target bulanan",
                'status' => 'published',
                'published_at' => now()->subDays(4),
            ],
            [
                'company_id' => $techCompany->id,
                'category_id' => $categories['keuangan-dan-akuntansi'] ?? $categories->first(),
                'title' => 'Finance and Accounting Staff',
                'slug' => 'finance-and-accounting-staff-nusantara-tech',
                'location' => 'Surabaya',
                'employment_type' => 'full_time',
                'work_mode' => 'wfo',
                'salary_min' => 6500000,
                'salary_max' => 9000000,
                'is_salary_visible' => true,
                'deadline' => now()->addDays(14)->toDateString(),
                'description' => "Menyusun laporan keuangan bulanan, rekonsiliasi bank, pencatatan transaksi operasional, dan pelaporan pajak perusahaan.",
                'requirements' => "- Pendidikan minimal S1 Akuntansi atau Manajemen Keuangan\n- Menguasai Microsoft Excel dan perangkat lunak akuntansi\n- Teliti, rapi, dan memahami dasar perpajakan Indonesia\n- Pengalaman minimal 1 tahun di bidang serupa",
                'status' => 'published',
                'published_at' => now()->subDays(5),
            ],
            [
                'company_id' => $creativeCompany->id,
                'category_id' => $categories['layanan-pelanggan'] ?? $categories->first(),
                'title' => 'Customer Success Intern',
                'slug' => 'customer-success-intern-kreasi-digital',
                'location' => 'Yogyakarta',
                'employment_type' => 'internship',
                'work_mode' => 'remote',
                'salary_min' => 2500000,
                'salary_max' => 3500000,
                'is_salary_visible' => true,
                'deadline' => now()->addDays(12)->toDateString(),
                'description' => "Mendampingi onboarding pengguna baru, menjawab pertanyaan melalui chat dan email, serta merangkum masukan pelanggan untuk tim produk.",
                'requirements' => "- Mahasiswa tingkat akhir atau lulusan baru semua jurusan\n- Komunikatif, ramah, dan sigap menyelesaikan masalah\n- Memiliki koneksi internet stabil untuk kerja jarak jauh\n- Bersedia magang minimal 3 bulan",
                'status' => 'published',
                'published_at' => now()->subDays(6),
            ],
        ];

        foreach ($jobs as $job) {
            JobVacancy::updateOrCreate(
                ['slug' => $job['slug']],
                $job
            );
        }
    }
}
