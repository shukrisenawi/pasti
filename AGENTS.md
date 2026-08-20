# Arahan Repo

## Struktur dan Aliran

- Ini aplikasi Laravel 12 (`PHP >=8.2`) berasaskan Blade dan Livewire; `app/` mengandungi controller, model, service, middleware dan komponen Livewire.
- `routes/web.php` ialah aliran web berperanan admin/guru; `routes/api.php` ialah API guru mudah alih berasaskan Sanctum dan endpoint n8n bertoken; `routes/console.php` mentakrif command serta scheduler.
- Paparan berada di `resources/views/`; aset Vite masuk melalui `resources/css/app.css` dan `resources/js/app.js` seperti dalam `vite.config.js`.
- Output `npm run build` ditulis ke `public/build/` dan folder itu dikesan Git. Folder root `frontend/` diabaikan Git dan bukan sumber aplikasi ini.
- Integrasi n8n dan Firebase mengambil konfigurasi daripada `.env` melalui `config/services.php`; jangan hardcode token, service account atau URL persekitaran.

## Perintah

- Setup baharu: `composer run setup` memasang dependency, menyediakan `.env`, menjana key, migrate, memasang npm dependency dan build aset.
- Pembangunan penuh: `composer run dev` menjalankan server Laravel, queue worker, Pail dan Vite serentak. Jika backend sudah berjalan, `npm run dev` hanya untuk aset.
- Build wajib: `npm run build`.
- Ujian penuh: `composer run test` (clear config kemudian `php artisan test`). Ujian fokus boleh guna `php artisan test tests/Feature/NamaTest.php` atau `php artisan test --filter=nama_test`.
- Format PHP: `vendor/bin/pint`; tiada skrip npm lint, typecheck atau test tambahan dalam `package.json`.
- Scheduler KPI: `php artisan app:recalculate-kpi-snapshots` dijadualkan setiap hari pada 01:00.

## Ujian

- `phpunit.xml` memaksa `APP_ENV=testing`, SQLite `:memory:`, queue sync dan cache/session array; ujian biasa tidak memerlukan database aplikasi atau service luaran.
- Banyak feature test membina schema SQLite minimum sendiri dalam `setUp`, jadi perubahan query/schema mungkin memerlukan kemas kini fixture test tersebut.
- Ujian integrasi n8n/Firebase menggunakan fake HTTP, Mockery atau konfigurasi sementara; jangan hantar request sebenar atau gunakan credential sebenar semasa test.

## Git

- Untuk setiap perubahan kod atau konfigurasi, jalankan `npm run build` yang berjaya sebelum commit; commit dan push terus tanpa menunggu pengesahan.
- Gunakan mesej commit ringkas dalam Bahasa Melayu. Jika tiada perubahan fail, jangan commit.
- Jangan commit `.env`, credential Firebase atau token integrasi. Jika push gagal, selesaikan konflik/masalah remote dan cuba push semula.
- Komunikasi kerja utama dalam Bahasa Melayu dan ringkas.
