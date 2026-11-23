<?php

namespace App\Http\Controllers;

use App\Models\CutiTambahan;
use App\Models\TanggalMerah;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class CutiTambahanController extends Controller
{
    const KUOTA_TAHUNAN = 12;

    // PEGAWAI
    public function index()
    {
        try {
            $user = auth()->user();

            $pendingCuti = CutiTambahan::where('user_id', $user->id)
                ->where('status', 'pending')
                ->first();

            $riwayatCuti = CutiTambahan::where('user_id', $user->id)
                ->where('status', '!=', 'pending')
                ->latest('tanggal_mulai')
                ->get();

            $nomorBerikutnya = $this->generateNomorSict();
            $kuota = $this->hitungSisaKuota($user->id);

            $daftarSict = CutiTambahan::with('user')
                ->orderByRaw('CAST(SUBSTRING(nomor_sict, 6) AS UNSIGNED) ASC')
                ->get();

            return view('cuti_tambahan.index', compact(
                'riwayatCuti',
                'nomorBerikutnya',
                'daftarSict',
                'kuota',
                'pendingCuti'
            ));

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@index: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Terjadi kesalahan pada sistem. Silakan coba beberapa saat lagi.']);
        }
    }

    public function store(Request $request)
    {
        try {
            $user = auth()->user();

            $adaPending = CutiTambahan::where('user_id', $user->id)->where('status', 'pending')->exists();
            if ($adaPending) {
                return back()->withErrors(['msg' => 'Anda masih punya nomor yang belum di-upload suratnya.']);
            }

            $request->validate([
                'tanggal_mulai'   => ['required', 'date'],
                'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
                'keterangan'      => ['nullable', 'string', 'max:1000'],
            ]);

            $tanggalMulai   = Carbon::parse($request->tanggal_mulai);
            $tanggalSelesai = Carbon::parse($request->tanggal_selesai);

            $jumlahHari = $this->hitungHariKerja($tanggalMulai, $tanggalSelesai);

            if ($jumlahHari <= 0) {
                return back()->withErrors(['tanggal_mulai' => 'Rentang tanggal cuti tidak memiliki hari kerja.'])->withInput();
            }

            $kuota = $this->hitungSisaKuota($user->id);
            if ($jumlahHari > $kuota['sisa']) {
                return back()->withErrors(['tanggal_mulai' => "Kuota tidak cukup. Sisa: {$kuota['sisa']} hari."])->withInput();
            }

            DB::transaction(function () use ($user, $request, $jumlahHari) {
                $nomorSict = $this->generateNomorSict();

                CutiTambahan::create([
                    'user_id'           => $user->id,
                    'nomor_sict'        => $nomorSict,
                    'tanggal_pengajuan' => now()->format('Y-m-d'),
                    'tanggal_mulai'     => $request->tanggal_mulai,
                    'tanggal_selesai'   => $request->tanggal_selesai,
                    'jumlah_hari'       => $jumlahHari,
                    'status'            => 'pending',
                    'surat'             => '-',
                    'nama_surat'        => null,
                    'keterangan'        => $request->keterangan,
                ]);
            });

            return back()->with('success', 'Nomor SICT berhasil di-reserve! Silakan buat surat dan upload di bawah.');

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@store: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Gagal menyimpan data. Sistem sedang sibuk, silakan coba lagi.'])->withInput();
        }
    }

    public function uploadSurat(Request $request, CutiTambahan $cutiTambahan)
    {
        try {
            if ($cutiTambahan->user_id !== auth()->id() || $cutiTambahan->status !== 'pending') {
                abort(403);
            }

            $request->validate([
                'surat' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            ]);

            $surat = $request->file('surat')->store('surat-cuti', 'public');
            $namaSurat = $request->file('surat')->getClientOriginalName();

            $cutiTambahan->update([
                'status'     => 'aktif',
                'surat'      => $surat,
                'nama_surat' => $namaSurat,
            ]);

            return back()->with('success', 'Surat berhasil di-upload! Cuti Tambahan Anda sekarang aktif.');

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@uploadSurat: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Gagal mengunggah surat. Silakan coba lagi.']);
        }
    }

    public function batalPending(Request $request, CutiTambahan $cutiTambahan)
    {
        try {
            if ($cutiTambahan->user_id !== auth()->id() || $cutiTambahan->status !== 'pending') {
                abort(403);
            }

            $cutiTambahan->update([
                'status'          => 'dibatalkan',
                'dibatalkan_at'   => now(),
                'dibatalkan_oleh' => auth()->id(),
                'alasan_batal'    => 'Dibatalkan oleh pegawai (sebelum TTE)',
            ]);

            return back()->with('success', 'Reservasi nomor dibatalkan. Silakan ajukan ulang jika diperlukan.');

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@batalPending: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Gagal membatalkan reservasi. Silakan coba lagi.']);
        }
    }

    public function cancel(Request $request, CutiTambahan $cutiTambahan)
    {
        try {
            $user = auth()->user();

            if ($cutiTambahan->user_id !== $user->id) {
                abort(403, 'Anda tidak berhak membatalkan cuti ini.');
            }

            if ($cutiTambahan->status === 'dibatalkan') {
                return back()->withErrors(['msg' => 'Cuti ini sudah dibatalkan.']);
            }

            $cutiTambahan->update([
                'status'          => 'dibatalkan',
                'dibatalkan_at'   => now(),
                'dibatalkan_oleh' => $user->id,
                'alasan_batal'    => $request->alasan_batal,
            ]);

            return back()->with('success', "Cuti {$cutiTambahan->nomor_sict} berhasil dibatalkan. Nomor SICT kembali tersedia.");

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@cancel: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Gagal membatalkan cuti. Silakan coba lagi.']);
        }
    }

    // =========================================================
    // ADMIN — MONITORING
    // =========================================================

    public function adminIndex(Request $request)
    {
        try {
            $query = CutiTambahan::with('user');

            if ($request->filled('user_id')) {
                $query->where('user_id', $request->user_id);
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_sict', 'like', "%{$search}%")
                      ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%"));
                });
            }

            $daftarSict = $query
                ->orderByRaw('CAST(SUBSTRING(nomor_sict, 6) AS UNSIGNED) ASC')
                ->get();

            $daftarPegawai = User::where('role', 'pegawai')
                ->where('status', 'aktif')
                ->orderBy('name')
                ->get();

            $rekapKuota = $daftarPegawai->map(function ($pegawai) {
                $terpakai = CutiTambahan::where('user_id', $pegawai->id)
                    ->whereIn('status', ['aktif', 'pending'])
                    ->whereYear('tanggal_mulai', now()->year)
                    ->sum('jumlah_hari');

                return [
                    'id'       => $pegawai->id,
                    'nama'     => $pegawai->name,
                    'total'    => self::KUOTA_TAHUNAN,
                    'terpakai' => (int) $terpakai,
                    'sisa'     => self::KUOTA_TAHUNAN - (int) $terpakai,
                ];
            });

            $totalAktif      = CutiTambahan::aktif()->count();
            $totalDibatalkan = CutiTambahan::dibatalkan()->count();

            return view('cuti_tambahan.admin_index', compact(
                'daftarSict',
                'daftarPegawai',
                'rekapKuota',
                'totalAktif',
                'totalDibatalkan'
            ));

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@adminIndex: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Gagal memuat halaman monitoring. Silakan coba lagi.']);
        }
    }

    public function adminUpdate(Request $request, CutiTambahan $cutiTambahan)
    {
        try {
            $request->validate([
                'tanggal_mulai'   => ['required', 'date'],
                'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
                'keterangan'      => ['nullable', 'string', 'max:1000'],
            ]);

            $tanggalMulai   = Carbon::parse($request->tanggal_mulai);
            $tanggalSelesai = Carbon::parse($request->tanggal_selesai);

            $jumlahHari = $this->hitungHariKerja($tanggalMulai, $tanggalSelesai);

            if ($jumlahHari <= 0) {
                return back()->withErrors(['tanggal_mulai' => 'Rentang tanggal cuti tidak memiliki hari kerja.'])->withInput();
            }

            $cutiTambahan->update([
                'tanggal_mulai'   => $request->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai,
                'jumlah_hari'     => $jumlahHari,
                'keterangan'      => $request->keterangan,
                'diedit_at'       => now(),
                'diedit_oleh'     => auth()->id(),
            ]);

            return back()->with('success', "SICT {$cutiTambahan->nomor_sict} berhasil diupdate.");

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@adminUpdate: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Gagal mengupdate data. Silakan coba lagi.']);
        }
    }

    public function adminCancel(Request $request, CutiTambahan $cutiTambahan)
    {
        try {
            if ($cutiTambahan->status === 'dibatalkan') {
                return back()->withErrors(['msg' => 'Cuti ini sudah dibatalkan.']);
            }

            $cutiTambahan->update([
                'status'          => 'dibatalkan',
                'dibatalkan_at'   => now(),
                'dibatalkan_oleh' => auth()->id(),
                'alasan_batal'    => $request->alasan_batal ?? 'Dibatalkan oleh admin',
            ]);

            return back()->with('success', "SICT {$cutiTambahan->nomor_sict} berhasil dibatalkan.");

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@adminCancel: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Gagal membatalkan SICT. Silakan coba lagi.']);
        }
    }

    public function downloadSurat(CutiTambahan $cutiTambahan)
    {
        if (!$cutiTambahan->surat || $cutiTambahan->surat === '-') {
            abort(404, 'Surat tidak tersedia.');
        }

        $path = storage_path('app/public/' . $cutiTambahan->surat);

        if (!file_exists($path)) {
            abort(404, 'File surat tidak ditemukan.');
        }

        $nama = $cutiTambahan->nama_surat ?: 'surat-' . $cutiTambahan->nomor_sict . '.pdf';

        return response()->download($path, $nama);
    }

    // =========================================================
    // HELPER
    // =========================================================

    private function hitungHariKerja(Carbon $mulai, Carbon $selesai): int
    {
        $jumlah  = 0;
        $tanggal = $mulai->copy();

        while ($tanggal->lte($selesai)) {
            if ($tanggal->isWeekend()) {
                $tanggal->addDay();
                continue;
            }

            if (TanggalMerah::isMerah($tanggal->format('Y-m-d'))) {
                $tanggal->addDay();
                continue;
            }

            $jumlah++;
            $tanggal->addDay();
        }

        return $jumlah;
    }

    private function generateNomorSict(): string
    {
        // 1. Ambil nomor yang statusnya BUKAN dibatalkan (cuma aktif & pending)
        $nomorTerpakai = CutiTambahan::whereIn('status', ['aktif', 'pending'])
            ->pluck('nomor_sict')
            ->map(function ($item) {
                return (int) str_replace('SICT-', '', $item);
            })
            ->toArray();

        // 2. Cari nomor terkecil mulai dari 1 yang belum dipakai
        $angka = 1;
        while (in_array($angka, $nomorTerpakai)) {
            $angka++;
        }

        return 'SICT-' . $angka;
    }

    private function hitungSisaKuota($userId): array
    {
        $terpakai = CutiTambahan::where('user_id', $userId)
            ->whereIn('status', ['aktif', 'pending']) 
            ->whereYear('tanggal_mulai', now()->year)
            ->sum('jumlah_hari');

        return [
            'total'    => self::KUOTA_TAHUNAN,
            'terpakai' => $terpakai,
            'sisa'     => self::KUOTA_TAHUNAN - $terpakai,
        ];
    }
}