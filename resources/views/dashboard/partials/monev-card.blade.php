<div
    class="group bg-white rounded-2xl border border-gray-100 shadow-sm p-5 transition duration-300 hover:shadow-lg hover:-translate-y-0.5">

    {{-- HEADER CARD --}}
    <div class="flex items-start justify-between gap-3 mb-5">

        <div class="flex items-start gap-3 min-w-0">

            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl
                {{ $warna === 'blue'
                    ? 'bg-blue-50 text-blue-600'
                    : ($warna === 'green'
                        ? 'bg-green-50 text-green-600'
                        : 'bg-amber-50 text-amber-600') }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>

            <div class="min-w-0">
                <h3 class="font-bold text-gray-800 text-base leading-snug">
                    {{ $item->nama }}
                </h3>

                <p class="text-xs text-gray-400 mt-1">
                    Tahun Anggaran {{ $tahun }}
                </p>
            </div>

        </div>

        <span
            class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold
            {{ $warna === 'blue'
                ? 'bg-blue-50 text-blue-700'
                : ($warna === 'green'
                    ? 'bg-green-50 text-green-700'
                    : 'bg-amber-50 text-amber-700') }}">
            {{ $item->detail->count() }} Satuan
        </span>

    </div>


    {{-- RINCIAN TARGET DAN REALISASI PER SATUAN --}}
    <div class="space-y-4">
        @foreach ($item->detail as $detail)
            @php
                $capaian = (float) $detail->persentase;
                $progressWidth = min(max($capaian, 0), 100);

                // Ketentuan warna sesuai legend: 0-49 merah, 50-74 kuning, 75-100 hijau
                if ($capaian >= 75) {
                    $warnaTeks = 'text-green-700';
                    $warnaChip = 'bg-green-50 text-green-700 ring-green-200';
                    $warnaDot = 'bg-green-500';
                    $warnaProgress = 'bg-green-500';
                    $warnaStrip = 'bg-green-500';
                } elseif ($capaian >= 50) {
                    $warnaTeks = 'text-yellow-700';
                    $warnaChip = 'bg-yellow-50 text-yellow-700 ring-yellow-200';
                    $warnaDot = 'bg-yellow-400';
                    $warnaProgress = 'bg-yellow-400';
                    $warnaStrip = 'bg-yellow-400';
                } else {
                    $warnaTeks = 'text-red-700';
                    $warnaChip = 'bg-red-50 text-red-700 ring-red-200';
                    $warnaDot = 'bg-red-500';
                    $warnaProgress = 'bg-red-500';
                    $warnaStrip = 'bg-red-500';
                }
            @endphp

            <div class="relative overflow-hidden rounded-xl border border-gray-100 bg-gray-50/60 p-4 pl-5">

                {{-- Strip aksen sesuai status capaian --}}
                <div class="absolute left-0 top-0 h-full w-1.5 {{ $warnaStrip }}"></div>

                {{-- NAMA SATUAN DAN PERSENTASE --}}
                <div class="flex items-center justify-between gap-3 mb-3">

                    <span class="text-sm font-semibold text-gray-700">
                        Satuan: {{ $detail->nama_satuan }}
                    </span>

                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $warnaChip }}">
                        <span class="h-2 w-2 rounded-full {{ $warnaDot }}"></span>
                        {{ number_format($capaian, 2, ',', '.') }}%
                    </span>

                </div>


                {{-- TARGET DAN REALISASI --}}
                <div class="grid grid-cols-2 gap-3">

                    <div class="rounded-xl bg-white border border-blue-100 p-3 shadow-sm">
                        <div class="flex items-center gap-1.5 text-xs font-medium text-blue-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9" />
                            </svg>
                            Target
                        </div>

                        <p class="text-lg font-bold text-gray-800 mt-1 break-words">
                            {{ number_format($detail->target, 2, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white border border-green-100 p-3 shadow-sm">
                        <div class="flex items-center gap-1.5 text-xs font-medium text-green-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Realisasi
                        </div>

                        <p class="text-lg font-bold text-gray-800 mt-1 break-words">
                            {{ number_format($detail->realisasi, 2, ',', '.') }}
                        </p>
                    </div>

                </div>


                {{-- PROGRESS BAR --}}
                <div class="mt-4">

                    <div class="flex justify-between text-xs text-gray-500 mb-2">
                        <span>Progress capaian</span>
                        <span class="font-semibold {{ $warnaTeks }}">
                            {{ number_format($progressWidth, 2, ',', '.') }}%
                        </span>
                    </div>

                    <div class="relative w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">

                        <div class="h-2.5 rounded-full transition-all duration-700 {{ $warnaProgress }}"
                            style="width: {{ $progressWidth }}%">
                        </div>

                        {{-- Penanda batas 50% dan 75% --}}
                        <span class="absolute top-0 h-full w-px bg-white/80" style="left: 50%"></span>
                        <span class="absolute top-0 h-full w-px bg-white/80" style="left: 75%"></span>

                    </div>

                </div>


                {{-- SELISIH TARGET --}}
                <div
                    class="flex items-center justify-between gap-3 mt-3 rounded-lg bg-white px-3 py-2 text-xs border border-gray-100">

                    @if ($detail->selisih >= 0)
                        <span class="text-gray-500">
                            Sisa Target
                        </span>

                        <span class="font-semibold text-gray-700 text-right">
                            {{ number_format($detail->selisih, 2, ',', '.') }}
                            {{ $detail->nama_satuan }}
                        </span>
                    @else
                        <span class="font-medium text-green-600">
                            Melebihi Target
                        </span>

                        <span class="font-semibold text-green-700 text-right">
                            {{ number_format(abs($detail->selisih), 2, ',', '.') }}
                            {{ $detail->nama_satuan }}
                        </span>
                    @endif

                </div>

            </div>
        @endforeach
    </div>

    {{-- GRAFIK PERBANDINGAN TARGET DAN REALISASI --}}
    <div class="mt-6 border-t border-gray-100 pt-5">

        <div class="mb-3">
            <h4 class="text-sm font-bold text-gray-700">
                Perbandingan Target dan Realisasi
            </h4>
            <p class="text-xs text-gray-400 mt-1">
                Berdasarkan satuan output
            </p>
        </div>

        <div class="relative h-64 w-full">
            <canvas class="monev-chart"
                data-chart="{{ json_encode([
                    'labels' => $item->detail->pluck('nama_satuan')->values(),
                    'target' => $item->detail->pluck('target')->map(fn($v) => (float) $v)->values(),
                    'realisasi' => $item->detail->pluck('realisasi')->map(fn($v) => (float) $v)->values(),
                ]) }}">
            </canvas>
        </div>

    </div>

</div>
