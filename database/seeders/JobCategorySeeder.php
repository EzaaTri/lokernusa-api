<?php

namespace Database\Seeders;

use App\Models\JobCategory;
use Illuminate\Database\Seeder;

class JobCategorySeeder extends Seeder
{
    /**
     * Seed default job categories.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Teknologi Informasi',
                'slug' => 'teknologi-informasi',
                'description' => 'Pengembangan perangkat lunak, data, keamanan siber, dan infrastruktur IT.',
            ],
            [
                'name' => 'Desain dan Kreatif',
                'slug' => 'desain-dan-kreatif',
                'description' => 'Desain UI/UX, desain grafis, ilustrasi, video, dan produksi konten visual.',
            ],
            [
                'name' => 'Pemasaran Digital',
                'slug' => 'pemasaran-digital',
                'description' => 'Strategi kampanye digital, SEO, media sosial, dan manajemen merek.',
            ],
            [
                'name' => 'Keuangan dan Akuntansi',
                'slug' => 'keuangan-dan-akuntansi',
                'description' => 'Akuntansi, perpajakan, audit, dan perencanaan keuangan perusahaan.',
            ],
            [
                'name' => 'Sumber Daya Manusia',
                'slug' => 'sumber-daya-manusia',
                'description' => 'Rekrutmen, pengembangan talenta, administrasi personalia, dan budaya kerja.',
            ],
            [
                'name' => 'Operasional dan Logistik',
                'slug' => 'operasional-dan-logistik',
                'description' => 'Manajemen rantai pasok, pergudangan, distribusi, dan operasional harian.',
            ],
            [
                'name' => 'Penjualan dan Bisnis',
                'slug' => 'penjualan-dan-bisnis',
                'description' => 'Pengembangan bisnis, kemitraan strategis, dan penjualan B2B maupun B2C.',
            ],
            [
                'name' => 'Layanan Pelanggan',
                'slug' => 'layanan-pelanggan',
                'description' => 'Dukungan pelanggan, penanganan kendala, dan kepuasan pengguna.',
            ],
        ];

        foreach ($categories as $category) {
            JobCategory::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
