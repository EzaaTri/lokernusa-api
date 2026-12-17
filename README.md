# LokerNusa API

Backend REST API untuk portal lowongan pekerjaan Indonesia **LokerNusa**, dibangun dengan Laravel 12, Laravel Sanctum, Laravel Reverb, antrean email berbasis Queue, serta identifikasi entitas berformat UUID.

## Fitur Utama

- **Autentikasi dan Keamanan**
  - Registrasi akun pelamar dan perusahaan dengan verifikasi OTP email.
  - Aturan domain email pendaftaran: pelamar wajib menggunakan `@gmail.com`, perusahaan mendukung domain kantor dan umum dengan pemblokiran domain email sementara.
  - Validasi kata sandi kuat untuk pendaftaran baru dan alur lupa kata sandi via OTP email.
  - Autentikasi Bearer Token menggunakan Laravel Sanctum dan pembatasan peran berbasis middleware (`pelamar`, `perusahaan`, `admin`, `super_admin`).
- **Portal Publik**
  - Daftar lowongan kerja aktif dengan pencarian kata kunci, filter kategori, mode kerja, tipe pekerjaan, rentang gaji tanpa membocorkan gaji tersembunyi, filter gaji transparan, dan filter waktu tayang (`24h`, `7d`, `30d`).
  - Direktori perusahaan publik (`/api/companies`) dengan pencarian, filter industri, filter terverifikasi, filter buka lowongan, dan profil publik perusahaan (`/api/companies/{slug}`).
- **Alur Pelamar**
  - Kelengkapan profil wajib sebelum melamar pekerjaan, dukungan CV bawaan (PDF), unggah CV per lamaran, serta maksimal 3 tautan portofolio.
  - Simpan lowongan favorit, pantau riwayat lamaran, dan batalkan lamaran.
- **Alur Perusahaan**
  - Pengunggahan dokumen legalitas perusahaan ke penyimpanan privat untuk verifikasi admin.
  - Pengelolaan lowongan kerja penuh (CRUD), dasbor statistik beserta tren 6 bulan terakhir, pengelolaan status pelamar, penjadwalan wawancara, dan ekspor data pelamar ke CSV.
- **Alur Admin dan Super Admin**
  - Dasbor ringkasan portal beserta grafik tren 6 bulan terakhir.
  - Verifikasi perusahaan beserta tinjauan dokumen legalitas privat, moderasi lowongan, pengelolaan kategori, pengelolaan akun pengguna, pembuatan akun admin baru oleh Super Admin, serta penghapusan akun dengan email pemberitahuan.
- **Email Antrean dan Notifikasi Realtime**
  - Seluruh email transaksional (OTP pendaftaran, OTP reset kata sandi, undangan wawancara, hasil lamaran diterima atau ditolak, status verifikasi perusahaan, dan penghapusan akun) menggunakan templat HTML responsif dan dikirim secara asinkron lewat Laravel Queue.
  - Mendukung pengiriman email via SMTP (`MAIL_MAILER=smtp`) untuk pengembangan lokal serta transport khusus Brevo HTTPS API (`MAIL_MAILER=brevo` dan `BREVO_API_KEY`) melalui port 443 untuk lingkungan hosting yang memblokir port SMTP.
  - Notifikasi dalam aplikasi dikirim secara realtime melalui WebSocket Laravel Reverb (lokal) atau Pusher Channels (produksi).

## Teknologi

- PHP `^8.2`
- Laravel Framework `^12.0`
- Laravel Sanctum `^4.0`
- Laravel Reverb `^1.0`
- PHPUnit `^11.5`
- MySQL untuk pengembangan lokal dan SQLite in-memory untuk pengujian otomatis

## Instalasi Lokal

1. Pasang dependensi PHP:
   ```bash
   composer install
   ```
2. Salin berkas konfigurasi dan buat kunci aplikasi:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Sesuaikan pengaturan di `.env` untuk basis data MySQL, konfigurasi email (`MAIL_MAILER=smtp` untuk lokal atau `MAIL_MAILER=brevo` + `BREVO_API_KEY` untuk produksi), antrean (`QUEUE_CONNECTION=database`), serta siaran realtime (`reverb` untuk lokal atau `pusher` untuk produksi).
4. Jalankan migrasi, seeder data contoh, dan tautan penyimpanan:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

## Menjalankan Layanan

Untuk menjalankan API server, WebSocket Reverb, dan queue worker sekaligus dalam satu perintah:

```bash
composer run dev:api
```

Atau jalankan secara terpisah pada tiga terminal:

```bash
php artisan serve
php artisan reverb:start
php artisan queue:work --tries=3 --timeout=30
```

## Akun Demo Seeder

Seluruh akun demo bawaan menggunakan kata sandi `password123`.

| Peran | Email |
| --- | --- |
| Super Admin | `superadmin@lokernusa.id` |
| Admin | `admin@lokernusa.id` |
| Perusahaan (Terverifikasi) | `hrd@nusantaratech.id` |
| Perusahaan (Terverifikasi) | `talent@kreasidigital.id` |
| Pelamar | `budi@example.com` |

## Ringkasan Grup Endpoint

| Grup | Prefix | Keterangan |
| --- | --- | --- |
| Kesehatan Sistem | `/api/health` | Status aplikasi dan koneksi basis data |
| Autentikasi | `/api/auth/*` | Register, verifikasi OTP, lupa kata sandi, login, logout, profil sesi |
| Publik | `/api/categories`, `/api/jobs`, `/api/companies` | Eksplorasi kategori, lowongan, dan direktori perusahaan |
| Profil dan Notifikasi | `/api/profile/*`, `/api/notifications/*` | Pembaruan profil, sandi, CV, dokumen legalitas, dan notifikasi |
| Pelamar | `/api/jobs/{slug}/apply`, `/api/applications`, `/api/saved-jobs` | Pelamaran, riwayat lamaran, dan lowongan tersimpan |
| Perusahaan | `/api/company/*` | Dasbor tren, manajemen lowongan, manajemen pelamar, ekspor CSV |
| Admin dan Super Admin | `/api/admin/*` | Dasbor tren, kategori, verifikasi perusahaan, moderasi lowongan, manajemen pengguna |

Koleksi Postman siap pakai tersedia di `postman/LokerNusa_API.postman_collection.json`.

## Pengujian Otomatis dan CI

Jalankan seluruh pengujian fitur PHPUnit dengan basis data SQLite memori:

```bash
php artisan test
```

Alur GitHub Actions tersedia di `.github/workflows/ci.yml` dan otomatis menjalankan pengujian pada setiap push maupun pull request ke cabang `main` atau `master`.
