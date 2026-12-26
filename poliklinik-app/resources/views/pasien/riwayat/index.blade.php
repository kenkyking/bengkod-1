<x-layouts.app title="Riwayat Pendaftaran Poli">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Riwayat Pendaftaran Poli
            </h1>
            <p class="text-sm text-slate-600 mt-1">
                Daftar seluruh pendaftaran poli Anda, diurutkan dari yang terbaru.
            </p>
        </div>

        <a href="{{ route('pasien.daftar') }}"
            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-lg bg-[#2d4499] hover:bg-[#1e2d6b] text-white text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2d4499]">
            <i class="fas fa-plus" aria-hidden="true"></i>
            Daftar Poli Baru
        </a>
    </div>

    {{-- Card --}}
    <div class="card bg-base-100 shadow-sm rounded-xl border border-slate-200">
        <div class="card-body p-0">

            <div class="overflow-x-auto">
                <table class="table table-zebra w-full">

                    <thead class="bg-slate-100 text-slate-700 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-4">No. Antrian</th>
                            <th class="px-6 py-4">Nama Poli</th>
                            <th class="px-6 py-4">Nama Dokter</th>
                            <th class="px-6 py-4">Tanggal Jadwal</th>
                            <th class="px-6 py-4">Status Pemeriksaan</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($riwayatPolis as $daftar)
                        @php
                            $sudahDiperiksa = $daftar->periksas->isNotEmpty();
                            $jadwal = $daftar->jadwalPeriksa;
                            $dokter = optional($jadwal)->dokter;
                            $poli = optional($dokter)->poli;
                        @endphp
                        <tr class="hover:bg-slate-50 transition">

                            <td class="px-6 py-4 font-bold text-slate-800 whitespace-nowrap">
                                {{ $daftar->no_antrian }}
                            </td>

                            <td class="px-6 py-4 font-semibold text-slate-800">
                                {{ $poli->nama_poli ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-slate-700">
                                {{ $dokter->nama ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-slate-700">
                                @if($jadwal)
                                    <div class="font-medium text-slate-800">
                                        {{ $jadwal->hari }}, {{ \Carbon\Carbon::parse($jadwal->jam_mulai)->format('H:i') }} - {{ \Carbon\Carbon::parse($jadwal->jam_selesai)->format('H:i') }}
                                    </div>
                                @else
                                    <div class="font-medium text-slate-800">-</div>
                                @endif
                                @if($daftar->created_at)
                                    <div class="text-xs text-slate-600 mt-0.5">
                                        Daftar: {{ $daftar->created_at->format('d/m/Y H:i') }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($sudahDiperiksa)
                                    <span class="inline-flex items-center gap-1.5 bg-green-100 text-green-800 border border-green-300 rounded-lg px-3 py-1 text-xs font-semibold">
                                        <i class="fas fa-circle-check" aria-hidden="true"></i>
                                        Sudah Diperiksa
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 bg-amber-100 text-amber-800 border border-amber-300 rounded-lg px-3 py-1 text-xs font-semibold">
                                        <i class="fas fa-clock" aria-hidden="true"></i>
                                        Belum Diperiksa
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                @if($sudahDiperiksa)
                                    <a href="{{ route('pasien.riwayat.show', $daftar->id) }}"
                                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 rounded-lg bg-[#2d4499] hover:bg-[#1e2d6b] text-white text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2d4499]">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                        Detail
                                    </a>
                                @else
                                    <span class="text-xs font-medium text-slate-600">
                                        Menunggu pemeriksaan
                                    </span>
                                @endif
                            </td>

                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-14 px-6">
                                <div class="flex flex-col items-center justify-center gap-3">
                                    <i class="fas fa-clipboard-list text-3xl text-slate-400" aria-hidden="true"></i>
                                    <div>
                                        <p class="font-semibold text-slate-800">
                                            Belum ada riwayat pendaftaran poli
                                        </p>
                                        <p class="text-sm text-slate-600 mt-1">
                                            Anda belum pernah mendaftar ke poli. Silakan daftar untuk mendapatkan nomor antrian.
                                        </p>
                                    </div>
                                    <a href="{{ route('pasien.daftar') }}"
                                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 mt-1 rounded-lg bg-[#2d4499] hover:bg-[#1e2d6b] text-white text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2d4499]">
                                        <i class="fas fa-plus" aria-hidden="true"></i>
                                        Daftar Poli Sekarang
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

        </div>
    </div>

</x-layouts.app>
