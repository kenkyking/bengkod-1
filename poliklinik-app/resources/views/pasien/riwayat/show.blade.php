<x-layouts.app title="Detail Pemeriksaan Poli">

    @php
        $jadwal = $daftarPoli->jadwalPeriksa;
        $dokter = optional($jadwal)->dokter;
        $poli = optional($dokter)->poli;
    @endphp

    {{-- Header --}}
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('pasien.riwayat.index') }}"
            aria-label="Kembali ke riwayat pendaftaran poli"
            class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2d4499]">
            <i class="fas fa-arrow-left text-sm" aria-hidden="true"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Detail Pemeriksaan Poli
            </h1>
            <p class="text-sm text-slate-600">
                Ringkasan catatan dokter, resep obat, dan total biaya pemeriksaan Anda.
            </p>
        </div>
    </div>

    <div class="w-full flex flex-col gap-5">

        {{-- Informasi Pendaftaran & Pemeriksaan --}}
        <div class="card bg-base-100 shadow-sm rounded-xl border border-slate-200">
            <div class="card-body p-0">
                <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-bold text-slate-800">Informasi Pendaftaran</h2>
                    <span class="inline-flex items-center gap-1.5 bg-green-100 text-green-800 border border-green-300 rounded-lg px-3 py-1 text-xs font-semibold">
                        <i class="fas fa-circle-check" aria-hidden="true"></i>
                        Sudah Diperiksa
                    </span>
                </div>
                <div class="px-6 py-5 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div class="flex gap-2">
                        <span class="w-36 shrink-0 text-slate-600 font-medium">Nama Poli</span>
                        <span class="text-slate-800 font-semibold">{{ $poli->nama_poli ?? '-' }}</span>
                    </div>
                    <div class="flex gap-2">
                        <span class="w-36 shrink-0 text-slate-600 font-medium">Nama Dokter</span>
                        <span class="text-slate-800 font-semibold">{{ $dokter->nama ?? '-' }}</span>
                    </div>
                    <div class="flex gap-2">
                        <span class="w-36 shrink-0 text-slate-600 font-medium">Jadwal</span>
                        <span class="text-slate-800">
                            @if($jadwal)
                                {{ $jadwal->hari }}, {{ \Carbon\Carbon::parse($jadwal->jam_mulai)->format('H:i') }} - {{ \Carbon\Carbon::parse($jadwal->jam_selesai)->format('H:i') }}
                            @else
                                -
                            @endif
                        </span>
                    </div>
                    <div class="flex gap-2">
                        <span class="w-36 shrink-0 text-slate-600 font-medium">Nomor Antrian</span>
                        <span class="text-slate-800 font-semibold">{{ $daftarPoli->no_antrian }}</span>
                    </div>
                    <div class="flex gap-2">
                        <span class="w-36 shrink-0 text-slate-600 font-medium">Tanggal Periksa</span>
                        <span class="text-slate-800">{{ \Carbon\Carbon::parse($periksa->tgl_periksa)->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="flex gap-2">
                        <span class="w-36 shrink-0 text-slate-600 font-medium">Keluhan</span>
                        <span class="text-slate-800">{{ $daftarPoli->keluhan ?: '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Catatan Dokter --}}
        <div class="card bg-base-100 shadow-sm rounded-xl border border-slate-200">
            <div class="card-body p-0">
                <div class="px-6 py-4 border-b border-slate-200">
                    <h2 class="font-bold text-slate-800">Catatan Dokter</h2>
                </div>
                <div class="px-6 py-5 text-sm text-slate-700 leading-relaxed">
                    {{ $periksa->catatan ?: 'Tidak ada catatan dokter.' }}
                </div>
            </div>
        </div>

        {{-- Daftar Obat --}}
        <div class="card bg-base-100 shadow-sm rounded-xl border border-slate-200">
            <div class="card-body p-0">
                <div class="px-6 py-4 border-b border-slate-200">
                    <h2 class="font-bold text-slate-800">Daftar Obat</h2>
                </div>
                <div class="overflow-x-auto">
                    @if($periksa->detailPeriksas && $periksa->detailPeriksas->count() > 0)
                        <table class="table table-zebra w-full">
                            <thead class="bg-slate-100 text-slate-700 text-xs uppercase tracking-wider">
                                <tr>
                                    <th class="px-6 py-4">#</th>
                                    <th class="px-6 py-4">Nama Obat</th>
                                    <th class="px-6 py-4">Kemasan</th>
                                    <th class="px-6 py-4 text-right">Harga</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($periksa->detailPeriksas as $index => $detail)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-6 py-4 text-slate-600">{{ $index + 1 }}</td>
                                    <td class="px-6 py-4 font-semibold text-slate-800">
                                        {{ optional($detail->obat)->nama_obat ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">
                                        {{ optional($detail->obat)->kemasan ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-right text-slate-700 whitespace-nowrap">
                                        Rp {{ number_format(optional($detail->obat)->harga ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="px-6 py-5 text-sm text-slate-600">
                            Tidak ada obat yang diresepkan.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Total Biaya --}}
        <div class="card bg-base-100 shadow-sm rounded-xl border border-slate-200">
            <div class="card-body px-6 py-5 flex flex-row flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-slate-800">Total Biaya</h2>
                    <p class="text-xs text-slate-600">Sudah termasuk biaya jasa dokter dan obat yang diresepkan.</p>
                </div>
                <span class="text-2xl font-bold text-[#2d4499]">
                    Rp {{ number_format($periksa->biaya_periksa, 0, ',', '.') }}
                </span>
            </div>
        </div>

    </div>

</x-layouts.app>
