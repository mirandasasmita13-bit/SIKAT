<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Absensi {{ \Carbon\Carbon::create($tahun, $bulan, 1)->translatedFormat('F') }} {{ $tahun }}</title>

    <style>
        @page { size: A3 landscape; margin: 12px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #222; }

        h2 { text-align: center; margin: 0 0 5px 0; font-size: 16px; color: #4C1D95; }
        .periode { text-align: center; margin-bottom: 12px; font-size: 10px; color: #555; }

        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #94A3B8; padding: 2px; text-align: center; vertical-align: middle; }

        th { font-weight: bold; background: #EDE9FE; color: #4C1D95; }

        th.no      { width: 25px; }
        th.nama    { width: 140px; } /* Lebar nama ditambahin */
        th.jabatan { width: 90px; }
        th.tgl     { width: 30px; }
        th.ringkas { width: 30px; }

        /* Biar nama gak kepotong */
        td.nama, td.jabatan { 
            text-align: left; 
            white-space: normal; 
            word-wrap: break-word; 
        }

        .weekend-header { background: #FFE4E6; color: #9F1239; }
        .ringkasan { font-weight: bold; background: #F8FAFC; color: #334155; }

        /* Kode & jam dalam cell */
        .kode   { display: block; font-size: 8px; font-weight: bold; line-height: 1.1; }
        .jam-in { display: block; font-size: 6.5px; line-height: 1.1; margin-top: 1px; color: #475569; }
        .jam-out{ display: block; font-size: 6.5px; line-height: 1.1; color: #64748B; }

        .footer { margin-top: 10px; font-size: 8px; color: #666; }
    </style>
</head>

<body>

    <h2>REKAP ABSENSI PPNPN</h2>
    <div class="periode">Periode: {{ \Carbon\Carbon::create($tahun, $bulan, 1)->translatedFormat('F') }} {{ $tahun }}</div>

    <table>
        <thead>
            <tr>
                <th class="no">No</th>
                <th class="nama">Nama PPNPN</th>
                <th class="jabatan">Jabatan</th>

                @foreach ($tanggal as $tgl)
                    <th class="tgl {{ $tgl->isWeekend() ? 'weekend-header' : '' }}">
                        {{ $tgl->format('d') }}<br>
                        <span style="font-size:7px;">{{ $tgl->translatedFormat('D') }}</span>
                    </th>
                @endforeach

                <th class="ringkas">Hadir</th>
                <th class="ringkas">Cuti</th>
                <th class="ringkas">CAP</th>
                <th class="ringkas">Sakit</th>
                <th class="ringkas">Lupa</th>
                <th class="ringkas">Pending</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($ppnpn as $index => $user)

                @php
                    $jumlahHadir = 0; $jumlahCuti = 0; $jumlahCAP = 0;
                    $jumlahSakit = 0; $jumlahLupa = 0; $jumlahPending = 0;
                @endphp

                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="nama">{{ $user->name }}</td>
                    <td class="jabatan">{{ $user->profil?->jabatan ?? 'PPNPN' }}</td>

                    @foreach ($tanggal as $tgl)
                        @php
                            $tanggalKey = $tgl->format('Y-m-d');
                            $absensiHariIniArr = $absensi[$user->id][$tanggalKey] ?? [];
                            $cutiHariIni       = $cuti[$user->id][$tanggalKey] ?? null;
                            $lupaHariIni       = $lupaAbsen[$user->id][$tanggalKey] ?? null;
                            $sakitHariIni      = $suratSakit[$user->id][$tanggalKey] ?? null;

                            $lupaApproved = false;
                            if ($lupaHariIni) {
                                $approvedVals = ['approved', 'disetujui', 'diterima', 'setuju', 'accept', 'accepted', 'terima'];
                                foreach (['status', 'status_approval', 'status_pengajuan', 'approval_status'] as $f) {
                                    if (isset($lupaHariIni->$f) && in_array(strtolower(trim((string) $lupaHariIni->$f)), $approvedVals, true)) {
                                        $lupaApproved = true; break;
                                    }
                                }
                            }

                            $shiftPagi = null; $shiftMalam = null;
                            $pendingPagi = null; $pendingMalam = null;

                            foreach ($absensiHariIniArr as $absen) {
                                if ($absen->shift === 'malam') {
                                    if ($absen->status_approval === 'pending' && !$lupaApproved) $pendingMalam = $absen;
                                    elseif ($absen->jam_masuk) $shiftMalam = $absen;
                                } else {
                                    if ($absen->status_approval === 'pending' && !$lupaApproved) $pendingPagi = $absen;
                                    elseif ($absen->jam_masuk) $shiftPagi = $absen;
                                }
                            }
                            
                            $adaAbsensiValid = $shiftPagi || $shiftMalam;
                            $adaPending = $pendingPagi || $pendingMalam;

                            $kode = '-'; 
                            $jamMasukText = null; $jamPulangText = null;
                            
                            // Default Warna
                            $bgColor = '#FFFFFF';
                            $textColor = '#94A3B8';

                            // Cek Status
                            if ($tgl->isWeekend()) {
                                if ($adaAbsensiValid) {
                                    if ($shiftMalam) { $kode = 'M'; $bgColor = '#EDE9FE'; $textColor = '#6D28D9'; }
                                    else { $kode = 'H'; $bgColor = '#D1FAE5'; $textColor = '#065F46'; }
                                    $jumlahHadir++;
                                    $tempMasuk = $shiftPagi ? $shiftPagi->jam_masuk : $shiftMalam->jam_masuk;
                                    $tempPulang = $shiftPagi ? $shiftPagi->jam_pulang : $shiftMalam->jam_pulang;
                                    $jamMasukText  = \Carbon\Carbon::parse($tempMasuk)->format('H:i');
                                    $jamPulangText = $tempPulang ? \Carbon\Carbon::parse($tempPulang)->format('H:i') : null;
                                } elseif ($adaPending) {
                                    $kode = 'P'; $bgColor = '#FED7AA'; $textColor = '#9A3412'; $jumlahPending++;
                                    $tempMasuk = $pendingPagi ? $pendingPagi->jam_masuk : $pendingMalam->jam_masuk;
                                    $jamMasukText = $tempMasuk ? \Carbon\Carbon::parse($tempMasuk)->format('H:i') : null;
                                } else {
                                    $kode = 'LIB'; $bgColor = '#FEE2E2'; $textColor = '#B91C1C';
                                }
                            } else {
                                if ($sakitHariIni) {
                                    $kode = 'S'; $bgColor = '#FFE4E6'; $textColor = '#9F1239'; $jumlahSakit++;
                                } elseif ($cutiHariIni) {
                                    if ($cutiHariIni->jenis_cuti === 'alasan_penting') {
                                        $kode = 'CAP'; $bgColor = '#FFEDD5'; $textColor = '#C2410C'; $jumlahCAP++;
                                    } else {
                                        $kode = 'C'; $bgColor = '#FEF3C7'; $textColor = '#92400E'; $jumlahCuti++;
                                    }
                                } elseif ($adaAbsensiValid) {
                                    if ($shiftMalam) { $kode = 'M'; $bgColor = '#EDE9FE'; $textColor = '#6D28D9'; }
                                    else { $kode = 'H'; $bgColor = '#D1FAE5'; $textColor = '#065F46'; }
                                    $jumlahHadir++;
                                    $tempMasuk = $shiftPagi ? $shiftPagi->jam_masuk : $shiftMalam->jam_masuk;
                                    $tempPulang = $shiftPagi ? $shiftPagi->jam_pulang : $shiftMalam->jam_pulang;
                                    $jamMasukText  = \Carbon\Carbon::parse($tempMasuk)->format('H:i');
                                    $jamPulangText = $tempPulang ? \Carbon\Carbon::parse($tempPulang)->format('H:i') : null;
                                } elseif ($lupaApproved) {
                                    $kode = 'H'; $bgColor = '#D1FAE5'; $textColor = '#065F46'; $jumlahHadir++;
                                } elseif ($lupaHariIni && !$adaPending) {
                                    $kode = 'LA'; $bgColor = '#E0F2FE'; $textColor = '#075985'; $jumlahLupa++;
                                } elseif ($adaPending) {
                                    $kode = 'P'; $bgColor = '#FED7AA'; $textColor = '#9A3412'; $jumlahPending++;
                                    $tempMasuk = $pendingPagi ? $pendingPagi->jam_masuk : $pendingMalam->jam_masuk;
                                    $jamMasukText = $tempMasuk ? \Carbon\Carbon::parse($tempMasuk)->format('H:i') : null;
                                }
                            }
                        @endphp

                        {{-- PAKAI INLINE STYLE BIAR WARNA KEBACA DI PDF --}}
                        <td style="background-color: {{ $bgColor }}; color: {{ $textColor }}; border: 1px solid #94A3B8; padding: 2px; text-align: center; vertical-align: middle;">
                            
                            @if($shiftPagi)
                                <span class="kode">H</span>
                                @if($shiftPagi->jam_masuk)<span class="jam-in">↓{{ \Carbon\Carbon::parse($shiftPagi->jam_masuk)->format('H:i') }}</span>@endif
                                @if($shiftPagi->jam_pulang)<span class="jam-out">↑{{ \Carbon\Carbon::parse($shiftPagi->jam_pulang)->format('H:i') }}</span>@endif
                            @endif
                            
                            @if($shiftMalam)
                                <hr style="border: 0; border-top: 1px dashed #999; margin: 2px 0;">
                                <span class="kode">M</span>
                                @if($shiftMalam->jam_masuk)<span class="jam-in">↓{{ \Carbon\Carbon::parse($shiftMalam->jam_masuk)->format('H:i') }}</span>@endif
                                @if($shiftMalam->jam_pulang)<span class="jam-out">↑{{ \Carbon\Carbon::parse($shiftMalam->jam_pulang)->format('H:i') }}</span>@endif
                            @endif

                            {{-- Jika tidak ada Pagi/Malam, tapi ada kode lain --}}
                            @if(!$shiftPagi && !$shiftMalam)
                                <span class="kode">{{ $kode }}</span>
                                @if($jamMasukText)<span class="jam-in">↓{{ $jamMasukText }}</span>@endif
                                @if($jamPulangText)<span class="jam-out">↑{{ $jamPulangText }}</span>@endif
                            @endif
                        </td>
                    @endforeach

                    <td class="ringkasan">{{ $jumlahHadir }}</td>
                    <td class="ringkasan">{{ $jumlahCuti }}</td>
                    <td class="ringkasan">{{ $jumlahCAP }}</td>
                    <td class="ringkasan">{{ $jumlahSakit }}</td>
                    <td class="ringkasan">{{ $jumlahLupa }}</td>
                    <td class="ringkasan">{{ $jumlahPending }}</td>
                </tr>

            @empty
                <tr><td colspan="{{ $tanggal->count() + 9 }}">Tidak ada data PPNPN.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <strong>Keterangan:</strong>
        H = Hadir pagi · M = Masuk malam · LIB = Hari libur · C = Cuti tahunan · CAP = Cuti alasan penting ·
        S = Surat sakit · LA = Lupa absen · P = Pending ·
        <strong>↓ = Jam masuk · ↑ = Jam pulang.</strong>
        <br>
        Sabtu dan Minggu otomatis dianggap hari libur, kecuali terdapat data absensi.
        Absensi pending tidak dihitung sebagai kehadiran.
        Lupa absen yang sudah disetujui otomatis dihitung sebagai kehadiran.
    </div>

</body>
</html>