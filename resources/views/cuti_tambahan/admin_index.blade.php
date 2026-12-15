@extends('layouts.utama')

@section('title', 'Monitoring Cuti Tambahan')

@section('content')

<div class="mb-6">

    {{-- HEADER --}}
    <div class="mb-6">
        <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">Monitoring Cuti Tambahan</h2>
        <p class="mt-2 text-slate-500">Daftar semua pengajuan cuti tambahan pegawai.</p>
    </div>

    {{-- SUCCESS / ERROR --}}
    @if(session('success'))
        <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc list-inside space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- FILTER --}}
    <div class="rounded-2xl border border-purple-200 bg-gradient-to-r from-purple-50 to-white shadow-sm p-4 mb-5">
        <form method="GET" class="flex flex-col sm:flex-row gap-2">
            <input type="hidden" name="tab" value="cuti-tambahan">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama pegawai..."
                   class="flex-1 rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-100">
            <select name="user_id" class="rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-100">
                <option value="">Semua Pegawai</option>
                @foreach($daftarPegawai as $p)
                    <option value="{{ $p->id }}" @selected(request('user_id') == $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-100">
                <option value="">Semua Status</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="dibatalkan" @selected(request('status') === 'dibatalkan')>Dibatalkan</option>
            </select>
            <button type="submit" class="rounded-lg bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700 transition whitespace-nowrap shadow-sm">Filter</button>
            <a href="{{ route('admin.control', ['tab' => 'cuti-tambahan']) }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition whitespace-nowrap text-center">Reset</a>
        </form>
    </div>

    {{-- 2 KOLOM --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- KIRI: DAFTAR CUTI TAMBAHAN --}}
        <div class="lg:col-span-2">
            <div class="rounded-2xl border border-purple-200 bg-white shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-purple-100 bg-gradient-to-r from-purple-50 to-white">
                    <h2 class="font-bold text-purple-800 flex items-center gap-2"><span>📋</span><span>Daftar Cuti Tambahan</span></h2>
                    <p class="text-xs text-slate-500 mt-1">Semua pengajuan cuti tambahan pegawai.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-purple-100 text-purple-800">
                            <tr>
                                <th class="px-4 py-3 text-left font-bold">Nama Pemohon</th>
                                <th class="px-4 py-3 text-left font-bold">Tanggal</th>
                                <th class="px-4 py-3 text-left font-bold">Hari</th>
                                <th class="px-4 py-3 text-left font-bold">Status</th>
                                <th class="px-4 py-3 text-center font-bold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($daftarCuti as $cuti)
                                <tr class="hover:bg-purple-50/50 transition">
                                    <td class="px-4 py-3 text-slate-700 font-medium">{{ $cuti->user->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-600 whitespace-nowrap">
                                        {{ $cuti->tanggal_mulai->translatedFormat('d M Y') }}
                                        @if($cuti->tanggal_selesai->ne($cuti->tanggal_mulai))
                                            <span class="text-slate-400">–</span> {{ $cuti->tanggal_selesai->translatedFormat('d M Y') }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">{{ $cuti->jumlah_hari }} hari</span></td>
                                    <td class="px-4 py-3">
                                        @if($cuti->status === 'aktif')
                                            <span class="px-2 py-1 rounded-full bg-green-100 text-green-700 text-xs font-semibold">Aktif</span>
                                        @elseif($cuti->status === 'pending')
                                            <span class="px-2 py-1 rounded-full bg-amber-100 text-amber-700 text-xs font-semibold">Pending</span>
                                        @else
                                            <span class="px-2 py-1 rounded-full bg-red-100 text-red-700 text-xs font-semibold">Batal</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-center gap-1.5">
                                            
                                            {{-- Tombol Download --}}
                                            @if($cuti->surat && $cuti->surat !== '-')
                                                <a href="{{ route('cuti_tambahan.admin.download', $cuti->id) }}" 
                                                   title="Download Surat"
                                                   class="p-1.5 text-blue-500 bg-blue-50 hover:bg-blue-100 hover:text-blue-700 rounded-lg transition-colors duration-200">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                    </svg>
                                                </a>
                                            @endif
                                            
                                            {{-- Tombol Batalkan --}}
                                            @if($cuti->status === 'aktif' || $cuti->status === 'pending')
                                                <form action="{{ route('cuti_tambahan.admin.cancel', $cuti->id) }}" method="POST" onsubmit="return confirm('Batalkan cuti tambahan ini?');" class="inline">
                                                    @csrf
                                                    <button type="submit" 
                                                            title="Batalkan Cuti"
                                                            class="p-1.5 text-amber-500 bg-amber-50 hover:bg-amber-100 hover:text-amber-700 rounded-lg transition-colors duration-200">
                                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif

                                            {{-- Tombol Hapus --}}
                                            <form action="{{ route('cuti_tambahan.admin.delete', $cuti->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus PERMANEN data ini? Surat juga akan terhapus.');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" 
                                                        title="Hapus Permanen"
                                                        class="p-1.5 text-red-500 bg-red-50 hover:bg-red-100 hover:text-red-700 rounded-lg transition-colors duration-200">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                    </svg>
                                                </button>
                                            </form>

                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada data cuti tambahan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- KANAN: REKAP KUOTA (Tetap Sama) --}}
        <div class="lg:col-span-1">
            <div class="rounded-2xl border border-purple-200 bg-white shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-purple-100 bg-gradient-to-r from-purple-50 to-white">
                    <h2 class="font-bold text-purple-800 flex items-center gap-2"><span>📊</span><span>Rekap Kuota</span></h2>
                    <p class="text-xs text-slate-500 mt-1">Cuti tambahan pegawai {{ date('Y') }}.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-purple-100 text-purple-800">
                            <tr>
                                <th class="px-4 py-3 text-left font-bold">Nama</th>
                                <th class="px-4 py-3 text-center font-bold">Pakai</th>
                                <th class="px-4 py-3 text-center font-bold">Sisa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($rekapKuota as $r)
                                @php
                                    $warnaPakai = $r['terpakai'] == 0 ? 'text-slate-400' : 'text-slate-700 font-semibold';
                                    $warnaSisa = $r['sisa'] <= 0 ? 'bg-red-100 text-red-700' : ($r['sisa'] <= 3 ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700');
                                @endphp
                                <tr class="hover:bg-purple-50/50 transition">
                                    <td class="px-4 py-2.5 text-slate-700 font-medium">{{ $r['nama'] }}</td>
                                    <td class="px-4 py-2.5 text-center {{ $warnaPakai }}">{{ $r['terpakai'] }}</td>
                                    <td class="px-4 py-2.5 text-center"><span class="inline-flex items-center justify-center min-w-[2.5rem] px-2.5 py-0.5 rounded-full text-xs font-bold {{ $warnaSisa }}">{{ $r['sisa'] }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400">Belum ada pegawai.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-4 py-3 border-t border-purple-100 bg-purple-50">
                    <div class="flex justify-between text-xs text-purple-800 font-semibold">
                        <span>👥 Total: {{ count($rekapKuota) }} pegawai</span>
                        <span>🎯 Kuota: 12/pegawai</span>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>

@endsection