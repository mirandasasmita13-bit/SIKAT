# Panduan Developer — SIKAT

Dokumen teknis untuk pengembang yang akan memelihara atau mengembangkan SIKAT.

## 1. Arsitektur
Sistem menggunakan pola MVC di Laravel 11. Terdapat 16 Controller utama dan 6 Controller Admin.

## 2. Database
9 tabel utama: `users`, `profils`, `absensis`, `pengajuan_lupa_absen`, `lembur`, `pengajuan_cuti`, `cuti_tambahan`, `cuti_sebelumnya`, `pengajuan_surat`.

## 3. Alur Logika Krusial
- **GPS Haversine:** `AbsensiController::hitungJarak()`. Ubah radius di variabel `$radiusMaksimal`.
- **Watermark:** Diproses di browser via Canvas API (`absensi/index.blade.php`).
- **Approval Anti Race-Condition:** `DB::transaction()` + `lockForUpdate()` di `Admin/LupaAbsenController`.
- **Total Jam Lembur:** `Lembur::hitungTotalJam()` dengan Carbon.

## 4. Cara Instalasi
Buka Terminal
git clone <repo>
composer install && npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan storage:link
php artisan serve