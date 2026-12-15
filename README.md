# SIKAT — Sistem Informasi Kehadiran Terintegrasi
**KPPN Takengon — Kementerian Keuangan Republik Indonesia**

SIKAT adalah aplikasi berbasis web yang dirancang untuk mendigitalisasi proses absensi, pengajuan administrasi (cuti, lembur, surat, lupa absen), dan rekapitulasi kehadiran Pegawai Pemerintah Non Pegawai Negeri (PPNPN) di lingkungan KPPN Takengon. Sistem ini dilengkapi validasi lokasi berbasis GPS dan bukti foto ber-*watermark* untuk mencegah manipulasi kehadiran.

## ✨ Fitur Utama
- **Multi-Role Access Control** — 4 peran: Admin, PPNPN, Pegawai, Magang.
- **Validasi GPS (Haversine)** — Absensi hanya dapat dilakukan dalam radius 200 meter dari kantor.
- **Watermark Foto (Canvas API)** — Foto absensi otomatis diberi stempel nama, tanggal, jam, alamat, koordinat, dan jarak.
- **Manajemen Shift** — Mendukung Shift Pagi dan Shift Malam dengan pencegahan duplikasi.
- **Sistem Approval Terpusat** — Persetujuan digital untuk Lembur dan Lupa Absen oleh Admin.
- **Cuti Tambahan (SICT)** — Penomoran otomatis dan manajemen kuota 12 hari khusus Pegawai.
- **Rekapitulasi Otomatis** — Tampilan matriks kehadiran dan ekspor ke Excel/PDF.
- **Fitur Khusus Satpam** — Checklist "Jaga Pos" saat absen masuk.

## 🛠️ Tech Stack
| Komponen | Teknologi |
| :--- | :--- |
| Backend | Laravel 11 (PHP 8.3) |
| Database | MySQL |
| Frontend | Blade Templating, Tailwind CSS, Vanilla JS |
| Library | Maatwebsite/Excel, Barryvdh/DomPDF, Carbon |

## 🚀 Instalasi (Local Development)
1. Clone repositori: `git clone https://github.com/username/sikat.git`
2. Masuk ke folder: `cd sikat`
3. Install dependensi: `composer install && npm install`
4. Salin konfigurasi: `cp .env.example .env`
5. Atur koneksi database di file `.env`
6. Generate key: `php artisan key:generate`
7. Migrasi & isi data awal: `php artisan migrate --seed`
8. Build aset: `npm run build` (atau `npm run dev` untuk lokal)
9. Jalankan server: `php artisan serve`

## 🔐 Akun Default (Seeder)
- **Admin:** `admin` / `admin2525`
- **Pegawai:** `pegawai` / `pegawai123`
> ⚠️ Segera ubah password setelah login pertama kali.

## 📁 Struktur Folder Utama
