<?php

namespace Database\Seeders;

use App\Models\CutiTambahan;
use App\Models\TanggalMerah;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CutiTambahanSeeder extends Seeder
{
    public function run(): void
    {
        // =========================================================
        // DATA SICT (SUDAH DIGABUNG & DIURUTKAN BERDASARKAN BULAN)
        // Format: [Username, Tanggal Mulai, Tanggal Selesai]
        // Nomor SICT akan di-generate otomatis di bawah
        // =========================================================
        $data = [
            // --- JANUARI ---
            ['triyono',     '2026-01-06', '2026-01-09'], // Sebelumnya SICT-18
            ['ulum',     '2026-01-06', '2026-01-07'], // BARU: Bachrul Ulum

            // --- FEBRUARI ---
            ['fakhri',      '2026-02-18', '2026-02-18'], // Sebelumnya SICT-2
            ['prisicilla',  '2026-02-19', '2026-02-20'], // Sebelumnya SICT-1
            ['jefrizal',    '2026-02-19', '2026-02-20'], // Sebelumnya SICT-4
            ['aksha',       '2026-02-19', '2026-02-21'], // Sebelumnya SICT-5
            ['klarisa',     '2026-02-25', '2026-02-26'], // Sebelumnya SICT-6

            // --- MARET ---
            ['fakhri',      '2026-03-09', '2026-03-17'], // Sebelumnya SICT-8
            ['klarisa',     '2026-03-17', '2026-03-17'], // Sebelumnya SICT-3
            ['jefrizal',    '2026-03-17', '2026-03-17'], // Sebelumnya SICT-7
            ['triyono',     '2026-03-25', '2026-03-26'], // Sebelumnya SICT-19
            ['triyono',     '2026-03-31', '2026-04-02'], // Sebelumnya SICT-20 (mulai Maret)
            ['ulum',     '2026-03-31', '2026-04-02'], // BARU: Bachrul Ulum

            // --- MEI ---
            ['ghulam',      '2026-05-25', '2026-05-25'], // BARU: Ghulam Aly

            // --- JUNI ---
            ['jefrizal',    '2026-06-08', '2026-06-11'], // Sebelumnya SICT-10
            ['prisicilla',  '2026-06-18', '2026-06-19'], // Sebelumnya SICT-9

            // --- AGUSTUS ---
            ['jefrizal',    '2026-08-03', '2026-08-06'], // Sebelumnya SICT-11
            ['rianda',      '2026-08-05', '2026-08-14'], // Sebelumnya SICT-12
            ['triyono',     '2026-08-27', '2026-08-28'], // Sebelumnya SICT-13
            ['klarisa',     '2026-08-27', '2026-08-28'], // Sebelumnya SICT-14

            // --- SEPTEMBER ---
            ['fakhri',      '2026-09-16', '2026-09-18'], // Sebelumnya SICT-15

            // --- OKTOBER ---
            ['jefrizal',    '2026-10-06', '2026-10-06'], // Sebelumnya SICT-16
            ['aksha',       '2026-10-28', '2026-10-30'], // Sebelumnya SICT-17
        ];

        // =========================================================
        // PROSES INSERT & GENERATE NOMOR SICT BERURUTAN
        // =========================================================
        $counter = 1;

        foreach ($data as $item) {
            [$username, $mulai, $selesai] = $item;

            // MATCH BY USERNAME
            $user = User::where('username', $username)
                ->where('role', 'pegawai')
                ->first();

            if (!$user) {
                $this->command->warn("⚠️ User tidak ditemukan: {$username}");
                continue;
            }

            $jumlahHari = $this->hitungHariKerja($mulai, $selesai);
            $nomorSict  = 'SICT-' . $counter;

            CutiTambahan::create([
                'user_id'           => $user->id,
                'nomor_sict'        => $nomorSict,
                'tanggal_pengajuan' => $mulai,
                'tanggal_mulai'     => $mulai,
                'tanggal_selesai'   => $selesai,
                'jumlah_hari'       => $jumlahHari,
                'status'            => 'aktif',
                'surat'             => '-',
                'nama_surat'        => null,
                'keterangan'        => 'Data dari Excel',
            ]);

            $this->command->info("✅ {$nomorSict} — {$user->name} ({$mulai} s/d {$selesai})");

            $counter++;
        }

        $this->command->info("🎉 Total data terinput: " . ($counter - 1));
    }

    private function hitungHariKerja(string $mulai, string $selesai): int
    {
        $jumlah  = 0;
        $tanggal = Carbon::parse($mulai);
        $akhir   = Carbon::parse($selesai);

        while ($tanggal->lte($akhir)) {
            if (!$tanggal->isWeekend() && !TanggalMerah::isMerah($tanggal->format('Y-m-d'))) {
                $jumlah++;
            }
            $tanggal->addDay();
        }

        return $jumlah;
    }
}