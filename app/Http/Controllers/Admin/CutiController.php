<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\pengajuancuti;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;

class CutiController extends Controller
{
    public function index(Request $request)
    {
        $jenisCuti = $request->get('jenis_cuti');
        $userId    = $request->get('user_id');
        $tahun     = $request->get('tahun', now()->year);

        $query = pengajuancuti::with(['user', 'user.profil'])
            ->orderBy('tanggal_mulai', 'desc');

        if ($jenisCuti) $query->where('jenis_cuti', $jenisCuti);
        if ($userId)    $query->where('user_id', $userId);
        if ($tahun)     $query->whereYear('tanggal_mulai', $tahun);

        $data['cutis']        = $query->limit(100)->get();
        $data['users']        = User::whereIn('role', ['ppnpn', 'magang'])->orderBy('name')->get();
        $data['filterJenis']  = $jenisCuti;
        $data['filterUser']   = $userId;
        $data['filterTahun']  = $tahun;

        $data['sisaCutiPerUser'] = User::whereIn('role', ['ppnpn'])
            ->with('profil')
            ->orderBy('name')
            ->get()
            ->map(function ($u) use ($tahun) {
                $terpakai = pengajuancuti::where('user_id', $u->id)
                    ->where('jenis_cuti', 'tahunan')
                    ->whereYear('tanggal_mulai', $tahun)
                    ->sum('jumlah_hari');

                $jatah      = $u->jatah_cuti_tahunan ?? 12;
                $sebelumnya = $u->cuti_tahunan_sebelumnya ?? 0;

                return [
                    'user'       => $u,
                    'jatah'      => $jatah,
                    'sebelumnya' => $sebelumnya,
                    'terpakai'   => $terpakai,
                    'sisa'       => max(0, $jatah - $sebelumnya - $terpakai),
                ];
            });

        return view('admin.control', [
            'tab'  => 'cuti',
            'data' => $data,
        ]);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'jenis_cuti'        => ['required', 'in:tahunan,alasan_penting'],
            'tanggal_mulai'     => ['required', 'date'],
            'tanggal_selesai'   => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'hari_libur_tengah' => ['required', 'integer', 'min:0', 'max:30'], // <--- GANTI
            'keterangan'        => ['nullable', 'string', 'max:1000'],
        ]);

        $cuti = pengajuancuti::findOrFail($id);

        // Hitung ulang hari kerja & kurangi libur tengah
        $hariKerja = 0;
        $tgl     = Carbon::parse($validated['tanggal_mulai']);
        $selesai = Carbon::parse($validated['tanggal_selesai']);

        while ($tgl->lte($selesai)) {
            if ($tgl->isWeekday()) $hariKerja++;
            $tgl->addDay();
        }

        $jumlahHariBaru = $hariKerja - $validated['hari_libur_tengah'];

        if ($jumlahHariBaru <= 0) {
            return back()->withInput()->with('error', 'Total hari cuti tidak boleh 0 atau minus.');
        }

        $validated['jumlah_hari'] = $jumlahHariBaru;

        $cuti->update($validated);

        return redirect()
            ->route('admin.control', ['tab' => 'cuti'])
            ->with('success', 'Pengajuan cuti berhasil diperbarui. Total potong cuti: ' . $jumlahHariBaru . ' hari.');
    }

    public function destroy($id)
    {
        $cuti = pengajuancuti::findOrFail($id);

        if ($cuti->surat && Storage::disk('public')->exists($cuti->surat)) {
            Storage::disk('public')->delete($cuti->surat);
        }

        $cuti->delete();

        return back()->with('success', 'Pengajuan cuti berhasil dihapus.');
    }
}