@extends('layouts.utama')

@section('title', 'Cuti Tambahan')

@section('content')

<div class="mb-6">
    <div class="flex flex-col gap-6">

        {{-- JUDUL --}}
        <div>
            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">
                Cuti Tambahan
            </h2>
            <p class="mt-2 text-slate-500">
                Kelola dan lihat riwayat cuti tambahan Anda.
            </p>
        </div>

        {{-- SUCCESS / ERROR --}}
        @if(session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- CARD: KUOTA + NOMOR SICT --}}
        <div class="rounded-2xl border border-purple-200 bg-gradient-to-br from-purple-50 to-white shadow-sm overflow-hidden">
            <div class="grid grid-cols-1 sm:grid-cols-2">
                {{-- KIRI: KUOTA --}}
                <div class="p-6">
                    <p class="text-sm font-semibold text-purple-600 uppercase tracking-wide">
                        Kuota Cuti Tambahan {{ date('Y') }}
                    </p>
                    <div class="mt-3 flex items-baseline gap-2">
                        <p class="text-4xl font-extrabold text-purple-700">{{ $kuota['sisa'] }}</p>
                        <p class="text-slate-500 text-sm">dari {{ $kuota['total'] }} hari</p>
                    </div>
                    <div class="mt-3 h-2 rounded-full bg-purple-100 overflow-hidden">
                        <div class="h-full bg-purple-500"
                            style="width: {{ $kuota['total'] > 0 ? ($kuota['terpakai'] / $kuota['total']) * 100 : 0 }}%"></div>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">
                        Terpakai {{ $kuota['terpakai'] }} hari. Kuota hangus di akhir tahun.
                    </p>
                </div>
                {{-- KANAN: NOMOR SICT --}}
                <div class="p-6">
                    <p class="text-sm font-semibold text-purple-600 uppercase tracking-wide">
                        Nomor SICT Berikutnya
                    </p>
                    <p class="mt-3 text-4xl font-extrabold text-purple-700">
                        {{ $nomorBerikutnya }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500">
                        Nomor ini otomatis diberikan saat Anda menyimpan cuti tambahan.
                    </p>
                </div>
            </div>
        </div>

        {{-- AREA FORM / UPLOAD --}}
        @if($pendingCuti)

            <div class="overflow-hidden rounded-2xl border border-purple-200 bg-white shadow-sm">

                {{-- HEADER --}}
                <div class="flex items-center gap-3 border-b border-purple-100 bg-purple-50/70 px-5 py-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-purple-100 text-purple-700">
                        <span class="text-xl">⏳</span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <h3 class="font-bold text-purple-900">
                            Nomor SICT Berhasil Di-hold!
                        </h3>

                        <p class="text-sm text-purple-700">
                            Nomor Anda:
                            <strong class="text-lg font-bold">
                                {{ $pendingCuti->nomor_sict }}
                            </strong>
                        </p>
                    </div>

                    <span class="hidden sm:inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                        Menunggu Upload
                    </span>
                </div>

                {{-- BODY --}}
                <div class="space-y-4 p-5">

                    <div>
                        <h4 class="text-sm font-semibold text-slate-800">
                            Unggah Surat Cuti
                        </h4>

                        <p class="mt-1 text-sm leading-relaxed text-slate-500">
                            Buat surat cuti fisik menggunakan nomor SICT di atas,
                            kemudian unggah dokumennya di sini.
                        </p>
                    </div>

                    {{-- FORM UPLOAD --}}
                    <form action="{{ route('cuti_tambahan.upload', $pendingCuti->id) }}"
                          method="POST"
                          enctype="multipart/form-data">
                        @csrf

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-[minmax(0,1fr)_auto_auto]">

                            {{-- INPUT FILE --}}
                            <div class="min-w-0">
                                <label for="fileSurat"
                                       class="flex min-h-[48px] w-full cursor-pointer items-center gap-3 rounded-xl border border-slate-300 bg-white px-3 py-2 transition hover:border-purple-400 hover:bg-purple-50/30">

                                    <span class="shrink-0 rounded-lg bg-purple-100 px-3 py-2 text-sm font-semibold text-purple-700">
                                        Pilih File
                                    </span>

                                    <span id="fileName"
                                          class="min-w-0 flex-1 truncate text-sm text-slate-400">
                                        Belum ada file dipilih
                                    </span>
                                </label>

                                <input type="file"
                                       name="surat"
                                       id="fileSurat"
                                       accept=".pdf,.jpg,.jpeg,.png"
                                       required
                                       class="hidden"
                                       onchange="document.getElementById('fileName').textContent = this.files[0] ? this.files[0].name : 'Belum ada file dipilih'">

                                <p class="mt-1.5 text-xs text-slate-400">
                                    Format PDF, JPG, JPEG, PNG. Maksimal 5 MB.
                                </p>
                            </div>

                            {{-- TOMBOL UPLOAD --}}
                            <button type="submit"
                                    class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-xl bg-purple-600 px-7 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-purple-700">
                                <span>⬆</span>
                                Upload Surat
                            </button>

                            {{-- TOMBOL BATAL --}}
                            <button type="button"
                                    onclick="if(confirm('Yakin ingin membatalkan pengajuan cuti tambahan ini?')) document.getElementById('formBatalPending').submit();"
                                    class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-xl border border-red-200 bg-white px-5 py-3 text-sm font-semibold text-red-600 transition hover:bg-red-50">
                                <span>✕</span>
                                Batalkan
                            </button>

                        </div>
                    </form>

                    {{-- FORM BATAL (HIDDEN) --}}
                    <form id="formBatalPending"
                          action="{{ route('cuti_tambahan.batal_pending', $pendingCuti->id) }}"
                          method="POST"
                          class="hidden">
                        @csrf
                    </form>

                </div>
            </div>

        @else

            {{-- FORM PENGAJUAN (KALAU BELUM ADA PENDING) --}}
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-100 px-6 py-5">
                    <h2 class="font-bold text-slate-800">
                        Ambil Nomor SICT & Ajukan Cuti
                    </h2>
                </div>

                <form action="{{ route('cuti_tambahan.store') }}"
                      method="POST"
                      class="space-y-6 p-6">
                    @csrf

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Tanggal Mulai
                            </label>

                            <input type="date"
                                   name="tanggal_mulai"
                                   value="{{ old('tanggal_mulai') }}"
                                   required
                                   class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-100">
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Tanggal Selesai
                            </label>

                            <input type="date"
                                   name="tanggal_selesai"
                                   value="{{ old('tanggal_selesai') }}"
                                   required
                                   class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-100">
                        </div>

                    </div>

                    <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-700">
                        ℹ️ <strong>Info:</strong>
                        Anda akan mendapatkan Nomor SICT setelah klik tombol di bawah.
                        Surat bisa di-upload belakangan setelah di-TTE atasan.
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-xl bg-purple-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-purple-700">
                            Ambil Nomor SICT
                        </button>
                    </div>

                </form>
            </div>

        @endif


        {{-- DAFTAR SICT --}}
        <div>
            <div class="mb-4">
                <h2 class="text-lg font-bold text-slate-800">Daftar SICT Tahun {{ date('Y') }}</h2>
                <p class="text-sm text-slate-500 mt-1">Agenda penomoran cuti tambahan tahun ini.</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Nomor SICT</th>
                                <th class="px-4 py-3 text-left font-semibold">Nama Pemohon</th>
                                <th class="px-4 py-3 text-left font-semibold">Tanggal Cuti</th>
                                <th class="px-4 py-3 text-left font-semibold">Jumlah Hari</th>
                                <th class="px-4 py-3 text-left font-semibold">Status</th>
                                <th class="px-4 py-3 text-left font-semibold">Surat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($daftarSict as $sict)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-semibold text-purple-700">{{ $sict->nomor_sict }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $sict->user->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-600">
                                        {{ $sict->tanggal_mulai->translatedFormat('d M Y') }}
                                        @if($sict->tanggal_selesai->ne($sict->tanggal_mulai))
                                            - {{ $sict->tanggal_selesai->translatedFormat('d M Y') }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $sict->jumlah_hari }} hari</td>
                                    <td class="px-4 py-3">
                                        @if($sict->status === 'aktif')
                                            <span class="px-2 py-1 rounded-full bg-green-100 text-green-700 text-xs font-semibold">Aktif</span>
                                        @elseif($sict->status === 'pending')
                                            <span class="px-2 py-1 rounded-full bg-amber-100 text-amber-700 text-xs font-semibold">Pending</span>
                                        @else
                                            <span class="px-2 py-1 rounded-full bg-red-100 text-red-700 text-xs font-semibold">Dibatalkan</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($sict->surat && $sict->surat !== '-')
                                            <a href="{{ asset('storage/' . $sict->surat) }}" target="_blank"
                                               class="text-purple-600 hover:underline font-semibold">Lihat</a>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada data SICT.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- RIWAYAT PRIBADI --}}
        <div>
            <div class="mb-4">
                <h2 class="text-lg font-bold text-slate-800">Riwayat Cuti Tambahan Saya</h2>
                <p class="text-sm text-slate-500 mt-1">Daftar cuti tambahan yang pernah Anda ajukan.</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                @forelse($riwayatCuti as $cuti)
                    <div class="p-5 border-b border-slate-100 last:border-b-0">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div>
                                <p class="font-semibold text-purple-700">{{ $cuti->nomor_sict ?? '-' }}</p>
                                <p class="font-semibold text-slate-800 mt-1">
                                    {{ $cuti->tanggal_mulai->translatedFormat('d F Y') }}
                                    @if($cuti->tanggal_selesai->format('Y-m-d') !== $cuti->tanggal_mulai->format('Y-m-d'))
                                        - {{ $cuti->tanggal_selesai->translatedFormat('d F Y') }}
                                    @endif
                                </p>
                                <p class="mt-1 text-sm text-slate-500">{{ $cuti->jumlah_hari }} hari</p>

                                @if($cuti->status === 'dibatalkan')
                                    <span class="inline-block mt-2 px-2 py-1 rounded-full bg-red-100 text-red-700 text-xs font-semibold">Dibatalkan</span>
                                @endif

                                @if($cuti->keterangan)
                                    <p class="mt-2 text-sm text-slate-600">{{ $cuti->keterangan }}</p>
                                @endif
                            </div>

                            <div class="flex flex-col gap-2 sm:items-end">
                                @if($cuti->surat && $cuti->surat !== '-')
                                    <a href="{{ asset('storage/' . $cuti->surat) }}" target="_blank"
                                       class="inline-flex items-center justify-center rounded-lg border border-purple-200 px-4 py-2 text-sm font-semibold text-purple-600 hover:bg-purple-50 transition">
                                        Lihat Surat
                                    </a>
                                @endif

                                @if($cuti->status === 'aktif')
                                    <form action="{{ route('cuti_tambahan.cancel', $cuti->id) }}" method="POST"
                                          onsubmit="return confirm('Yakin batalkan cuti {{ $cuti->nomor_sict }}? Nomor SICT akan kembali tersedia.');">
                                        @csrf
                                        <button type="submit"
                                                class="w-full inline-flex items-center justify-center rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50 transition">
                                            Batalkan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-6 py-12 text-center">
                        <p class="mt-4 font-semibold text-slate-700">Belum ada cuti tambahan</p>
                        <p class="mt-1 text-sm text-slate-400">Riwayat cuti tambahan Anda akan muncul di sini.</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</div>

@endsection