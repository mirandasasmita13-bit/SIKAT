<?php

namespace App\Http\Controllers;

use App\Models\CutiTambahan;
use App\Models\TanggalMerah;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

            // Ambil riwayat cuti tambahan user ini
            $riwayatCuti = CutiTambahan::where('user_id', $user->id)
                ->latest('tanggal_mulai')
                ->get();

            $kuota = $this->hitungSisaKuota($user->id);

            return view('cuti_tambahan.index', compact('riwayatCuti', 'kuota'));

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@index: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Terjadi kesalahan pada sistem.']);
        }
    }

    public function store(Request $request)
    {
        try {
            $user = auth()->user();

            $request->validate([
                'tanggal_mulai'   => ['required', 'date'],
                'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
                'surat'           => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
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

            // Simpan file surat
            $surat = $request->file('surat')->store('surat-cuti', 'public');
            $namaSurat = $request->file('surat')->getClientOriginalName();

            CutiTambahan::create([
                'user_id'           => $user->id,
                'nomor_sict'        => '-', // Kita isi '-' aja biar database nggak error
                'tanggal_pengajuan' => now()->format('Y-m-d'),
                'tanggal_mulai'     => $request->tanggal_mulai,
                'tanggal_selesai'   => $request->tanggal_selesai,
                'jumlah_hari'       => $jumlahHari,
                'status'            => 'aktif', // Langsung aktif karena surat udah diupload
                'surat'             => $surat,
                'nama_surat'        => $namaSurat,
                'keterangan'        => $request->keterangan,
            ]);

            return back()->with('success', 'Cuti tambahan berhasil diajukan!');

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@store: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Gagal menyimpan data: ' . $e->getMessage()])->withInput();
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
                'alasan_batal'    => $request->alasan_batal ?? 'Dibatalkan oleh pegawai',
            ]);

            return back()->with('success', "Cuti tambahan berhasil dibatalkan.");

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@cancel: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Gagal membatalkan cuti: ' . $e->getMessage()]);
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
                    $q->whereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%"));
                });
            }

            $daftarCuti = $query->latest('tanggal_mulai')->get();

            $daftarPegawai = User::whereIn('role', ['pegawai'])
                ->orderBy('name')
                ->get();

            $rekapKuota = $daftarPegawai->map(function ($pegawai) {
                $terpakai = CutiTambahan::where('user_id', $pegawai->id)
                    ->whereIn('status', ['aktif'])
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

            return view('cuti_tambahan.admin_index', compact(
                'daftarCuti',
                'daftarPegawai',
                'rekapKuota'
            ));

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@adminIndex: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Gagal memuat halaman monitoring: ' . $e->getMessage()]);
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

            return back()->with('success', "Cuti tambahan berhasil dibatalkan.");

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@adminCancel: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Gagal membatalkan: ' . $e->getMessage()]);
        }
    }

        public function adminDelete($id)
    {
        try {
            $cuti = CutiTambahan::findOrFail($id);

            // Hapus file surat jika ada
            if ($cuti->surat && $cuti->surat !== '-' && \Illuminate\Support\Facades\Storage::disk('public')->exists($cuti->surat)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($cuti->surat);
            }

            $cuti->delete();

            return back()->with('success', "Data cuti tambahan berhasil dihapus permanen.");

        } catch (Exception $e) {
            Log::error('Error di CutiTambahan@adminDelete: ' . $e->getMessage());
            return back()->withErrors(['msg' => 'Gagal menghapus data: ' . $e->getMessage()]);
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

        $nama = $cutiTambahan->nama_surat ?: 'surat-cuti.pdf';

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

    private function hitungSisaKuota($userId): array
    {
        $terpakai = CutiTambahan::where('user_id', $userId)
            ->whereIn('status', ['aktif']) 
            ->whereYear('tanggal_mulai', now()->year)
            ->sum('jumlah_hari');

        return [
            'total'    => self::KUOTA_TAHUNAN,
            'terpakai' => $terpakai,
            'sisa'     => self::KUOTA_TAHUNAN - $terpakai,
        ];
    }
}