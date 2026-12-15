<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ============================================================
        // ADMIN
        // ============================================================
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name'                    => 'Admin Utama',
                'password'                => Hash::make(env('SEEDER_ADMIN_PASSWORD', 'ubah-password-admin-di-env')),
                'role'                    => 'admin',
                'status'                  => 'aktif',
                'jatah_cuti_tahunan'      => 12,
                'cuti_tahunan_sebelumnya' => 0,
                'tahun_cuti'              => now()->year,
            ]
        );

        User::firstOrCreate(
            ['username' => 'icanbbn'],
            [
                'name'                    => 'Ica',
                'password'                => Hash::make(env('SEEDER_ADMIN2_PASSWORD', 'ubah-password-admin2-di-env')),
                'role'                    => 'admin',
                'status'                  => 'aktif',
                'jatah_cuti_tahunan'      => 12,
                'cuti_tahunan_sebelumnya' => 0,
                'tahun_cuti'              => now()->year,
            ]
        );

        User::firstOrCreate(
            ['username' => 'fachri.irvanto'],
            [
                'name'                    => 'Fachri',
                'password'                => Hash::make(env('SEEDER_ADMIN3_PASSWORD', 'ubah-password-admin3-di-env')),
                'role'                    => 'admin',
                'status'                  => 'aktif',
                'jatah_cuti_tahunan'      => 12,
                'cuti_tahunan_sebelumnya' => 0,
                'tahun_cuti'              => now()->year,
            ]
        );

        // Super admin
        User::firstOrCreate(
            ['username' => 'mrnda'],
            [
                'name'                    => 'Mirandaa Yeppo',
                'password'                => Hash::make(env('SEEDER_SUPERADMIN_PASSWORD', 'ubah-password-superadmin-di-env')),
                'role'                    => 'admin',
                'status'                  => 'aktif',
                'jatah_cuti_tahunan'      => 12,
                'cuti_tahunan_sebelumnya' => 0,
                'tahun_cuti'              => now()->year,
            ]
        );


        // ============================================================
        // DATA PEGAWAI
        // ============================================================
        $pegawai = [
            ['username' => 'ulum',       'name' => 'Bachrul Ulum'],
            ['username' => 'shafiq',     'name' => 'Achmad Shafiq Bafadhal'],
            ['username' => 'jefrizal',   'name' => 'Jefrizal'],
            ['username' => 'triyono',    'name' => 'Triyono'],
            ['username' => 'harunsyah',  'name' => 'Harunsyah H. Galung'],
            ['username' => 'rianda',     'name' => 'Rianda Imanullah'],
            ['username' => 'fakhri',     'name' => 'Fakhri Irvanto'],
            ['username' => 'klarisa',    'name' => 'Klarisa Judhika Nathaniece Nababan'],
            ['username' => 'prisicilla', 'name' => 'Prisicilla Frederica Br Purba'],
            ['username' => 'aksha',      'name' => 'Aksha Mahdar Alwi'],
            ['username' => 'ghulam',     'name' => 'Ghulam Aly'],
        ];

        foreach ($pegawai as $data) {
            User::updateOrCreate(
                ['username' => $data['username']],
                [
                    'name'                    => trim($data['name']),
                    // Password pegawai: {username} + env suffix
                    'password'                => Hash::make($data['username'] . env('SEEDER_PEGAWAI_SUFFIX', '123')),
                    'role'                    => 'pegawai',
                    'status'                  => 'aktif',
                    'jatah_cuti_tahunan'      => 12,
                    'cuti_tahunan_sebelumnya' => 0,
                    'tahun_cuti'              => now()->year,
                ]
            );
        }

        $this->command->info('✅ Berhasil update ' . count($pegawai) . ' akun pegawai.');


        // ============================================================
        // DUMMY USER — HANYA DI LOKAL
        // ============================================================
        if (app()->environment('local', 'testing')) {
            User::updateOrCreate(
                ['username' => 'pegawai'],
                [
                    'name'                    => 'Pegawai Test',
                    'password'                => Hash::make(env('SEEDER_DUMMY_PASSWORD', 'pegawai123')),
                    'role'                    => 'pegawai',
                    'status'                  => 'aktif',
                    'jatah_cuti_tahunan'      => 12,
                    'cuti_tahunan_sebelumnya' => 0,
                    'tahun_cuti'              => now()->year,
                ]
            );
        }
    }
}