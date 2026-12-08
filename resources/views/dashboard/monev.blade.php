@extends('layouts.app')

@section('title', 'Monev Dashboard')

@section('navbar-title')
    Monev Dashboard
@endsection

@section('content')

    <style>
        .monev-tab.active {
            border-bottom-color: #16a34a;
            color: #16a34a;
        }

        .monev-tab.active .monev-badge {
            background-color: #dcfce7;
            color: #166534;
        }

        .monev-tab:not(.active):hover {
            color: #16a34a;
        }
    </style>

    <div class="min-h-screen bg-gradient-to-br from-gray-50 via-white to-blue-50/40 p-4 md:p-8">

        {{-- ====================================== --}}
        {{-- HEADER + CATATAN DAN LEGEND --}}
        {{-- ====================================== --}}

        <div class="mb-10 grid grid-cols-1 gap-4 lg:grid-cols-2 lg:items-stretch">

            {{-- KIRI: HEADER --}}
            <div
                class="relative overflow-hidden flex flex-col justify-between gap-5 bg-white p-4 md:p-6 rounded-2xl border border-gray-100 shadow-sm">

                {{-- Strip aksen kiri --}}
                <div class="absolute left-0 top-0 h-full w-1.5 bg-gradient-to-b from-blue-500 to-indigo-600"></div>

                {{-- Dekorasi lingkaran --}}
                <div class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-blue-50"></div>

                <div class="relative pl-2">
                    <h1 class="text-2xl md:text-3xl font-bold tracking-tight text-gray-800">
                        Monitoring dan Evaluasi
                    </h1>

                    <p class="text-sm text-gray-500 mt-1">
                        Monitoring Target dan Realisasi Tahun Anggaran {{ $tahun }}
                    </p>
                </div>

                {{-- FILTER TAHUN --}}
                <form action="{{ route('monev') }}" method="GET" class="relative pl-2">

                    <div class="flex w-fit items-center gap-3 rounded-xl bg-gray-50 px-4 py-2 border border-gray-100">

                        <label for="tahun" class="flex items-center gap-2 text-sm font-semibold text-gray-600">

                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-blue-500" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>

                            Tahun
                        </label>

                        <select name="tahun" id="tahun" onchange="this.form.submit()"
                            class="rounded-lg border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:border-blue-400 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">

                            @foreach ($tahunList as $tahunItem)
                                <option value="{{ $tahunItem }}" {{ $tahun == $tahunItem ? 'selected' : '' }}>
                                    {{ $tahunItem }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                </form>

            </div>


            {{-- KANAN: CATATAN DAN LEGEND --}}
            <div class="flex flex-col gap-4">

                {{-- NOTES --}}
                <div class="flex-1 rounded-xl border border-[#D3D3D3] bg-[#D3D3D3] px-5 py-4">

                    <div class="flex items-start gap-3">

                        <img src="{{ asset('Icon-Tanda-Seru-Login.svg') }}" class="h-6 w-6 flex-shrink-0 mt-0.5"
                            alt="Info">

                        <p class="text-sm font-medium text-black">
                            <span class="font-bold">Catatan:</span>
                            Target output berdasarkan <strong>Rencana Kerja</strong>.
                        </p>

                    </div>

                </div>


                {{-- LEGEND --}}
                <div class="flex-1 rounded-xl border border-gray-200 bg-white px-5 py-4 shadow-sm">

                    <div class="mb-3 text-sm font-semibold text-gray-700">
                        Progress
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">

                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1.5 text-red-700 ring-1 ring-inset ring-red-200">
                            <span class="h-2.5 w-2.5 rounded-full bg-red-500"></span>
                            0–49%
                        </span>

                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-yellow-50 px-3 py-1.5 text-yellow-700 ring-1 ring-inset ring-yellow-200">
                            <span class="h-2.5 w-2.5 rounded-full bg-yellow-400"></span>
                            50–74%
                        </span>

                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-green-50 px-3 py-1.5 text-green-700 ring-1 ring-inset ring-green-200">
                            <span class="h-2.5 w-2.5 rounded-full bg-green-500"></span>
                            75–100%
                        </span>

                        <span class="mt-1 text-[12px] font-medium text-[#6B7280]">

                            Last updated data:

                            <span class="font-semibold text-[#16B33A]">
                                {{ $lastUpdatedData?->updated_at
                                    ? \Carbon\Carbon::parse($lastUpdatedData->updated_at)->format('d M Y H:i')
                                    : '-' }}
                            </span>

                        </span>

                    </div>

                </div>

            </div>

        </div>

        {{-- ====================================== --}}
        {{-- TAB NAVIGATION --}}
        {{-- ====================================== --}}

        <div class="mb-6">
            <div class="flex flex-wrap gap-2 border-b border-gray-200">

                {{-- TAB DIREKTORAT --}}
                <button type="button" data-tab="direktorat"
                    class="monev-tab inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold border-b-2 border-transparent text-gray-500 hover:text-green-600 transition">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01M15 13v.01M15 16v.01M15 19v.01" />
                    </svg>

                    Direktorat

                    <span class="monev-badge rounded-full bg-gray-100 px-2 py-0.5 text-xs">
                        {{ $dataDirektorat->count() }}
                    </span>
                </button>

                {{-- TAB KEGIATAN --}}
                <button type="button" data-tab="kegiatan"
                    class="monev-tab inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold border-b-2 border-transparent text-gray-500 hover:text-green-600 transition">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>

                    Kegiatan

                    <span class="monev-badge rounded-full bg-gray-100 px-2 py-0.5 text-xs">
                        {{ $dataKegiatan->count() }}
                    </span>
                </button>

                {{-- TAB KOMODITAS --}}
                <button type="button" data-tab="komoditas"
                    class="monev-tab inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold border-b-2 border-transparent text-gray-500 hover:text-green-600 transition">

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z" />
                    </svg>

                    Komoditas

                    <span class="monev-badge rounded-full bg-gray-100 px-2 py-0.5 text-xs">
                        {{ $dataKomoditas->count() }}
                    </span>
                </button>

            </div>
        </div>


        {{-- ====================================== --}}
        {{-- TAB CONTENT: DIREKTORAT --}}
        {{-- ====================================== --}}

        <div id="tab-direktorat" class="monev-panel">

            <div
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5 pb-4 border-b-2 border-blue-100">

                <div class="text-center">
                    <h3 class="text-xl font-bold text-gray-800">
                        Monitoring per Direktorat
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Target dan realisasi masing-masing direktorat
                    </p>
                </div>

                <span
                    class="w-fit rounded-full bg-blue-600 px-4 py-1.5 text-sm font-semibold text-white shadow-sm shadow-blue-200">
                    {{ $dataDirektorat->count() }} Direktorat
                </span>

            </div>


            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">

                @forelse ($dataDirektorat as $item)
                    @include('dashboard.partials.monev-card', [
                        'item' => $item,
                        'warna' => 'blue',
                    ])

                @empty

                    <div
                        class="col-span-full flex flex-col items-center gap-3 rounded-2xl border-2 border-dashed border-blue-200 bg-white/70 p-10 text-center">

                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-400">

                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                            </svg>

                        </div>

                        <p class="text-sm text-gray-500">
                            Belum ada data direktorat untuk tahun {{ $tahun }}.
                        </p>

                    </div>
                @endforelse

            </div>

        </div>


        {{-- ====================================== --}}
        {{-- TAB CONTENT: KEGIATAN --}}
        {{-- ====================================== --}}

        <div id="tab-kegiatan" class="monev-panel hidden">

            <div
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5 pb-4 border-b-2 border-green-100">

                <div>
                    <h3 class="text-xl font-bold text-gray-800">
                        Monitoring per Kegiatan
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Target dan realisasi masing-masing kegiatan
                    </p>
                </div>

                <span
                    class="w-fit rounded-full bg-green-600 px-4 py-1.5 text-sm font-semibold text-white shadow-sm shadow-green-200">
                    {{ $dataKegiatan->count() }} Kegiatan
                </span>

            </div>


            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">

                @forelse ($dataKegiatan as $item)
                    @include('dashboard.partials.monev-card', [
                        'item' => $item,
                        'warna' => 'green',
                    ])

                @empty

                    <div
                        class="col-span-full flex flex-col items-center gap-3 rounded-2xl border-2 border-dashed border-green-200 bg-white/70 p-10 text-center">

                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-green-50 text-green-400">

                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                            </svg>

                        </div>

                        <p class="text-sm text-gray-500">
                            Belum ada data kegiatan untuk tahun {{ $tahun }}.
                        </p>

                    </div>
                @endforelse

            </div>

        </div>


        {{-- ====================================== --}}
        {{-- TAB CONTENT: KOMODITAS --}}
        {{-- ====================================== --}}

        <div id="tab-komoditas" class="monev-panel hidden">

            <div
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5 pb-4 border-b-2 border-amber-100">

                <div class="text-center">
                    <h3 class="text-xl font-bold text-gray-800">
                        Monitoring per Komoditas
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Target dan realisasi setiap komoditas beserta satuannya
                    </p>
                </div>

                <span
                    class="w-fit rounded-full bg-amber-600 px-4 py-1.5 text-sm font-semibold text-white shadow-sm shadow-amber-200">
                    {{ $dataKomoditas->count() }} Komoditas
                </span>

            </div>


            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">

                @forelse ($dataKomoditas as $item)
                    @include('dashboard.partials.monev-card', [
                        'item' => $item,
                        'warna' => 'amber',
                    ])

                @empty

                    <div
                        class="col-span-full flex flex-col items-center gap-3 rounded-2xl border-2 border-dashed border-amber-200 bg-white/70 p-10 text-center">

                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-400">

                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                            </svg>

                        </div>

                        <p class="text-sm text-gray-500">
                            Belum ada data komoditas untuk tahun {{ $tahun }}.
                        </p>

                    </div>
                @endforelse

            </div>

        </div>

    </div>


    {{-- ====================================== --}}
    {{-- CHART.JS --}}
    {{-- ====================================== --}}

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>


    {{-- ====================================== --}}
    {{-- JAVASCRIPT TAB DAN CHART --}}
    {{-- ====================================== --}}

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const tabs = document.querySelectorAll('.monev-tab');
            const panels = document.querySelectorAll('.monev-panel');

            /*
            |--------------------------------------------------------------------------
            | INISIALISASI CHART
            |--------------------------------------------------------------------------
            */

            function initCharts(panel) {

                if (typeof Chart === 'undefined') {
                    console.error('Chart.js belum berhasil dimuat.');
                    return;
                }

                panel.querySelectorAll('.monev-chart').forEach(function(canvas) {

                    // Mencegah chart dibuat berulang kali
                    if (canvas.dataset.initialized === 'true') {
                        return;
                    }

                    let data;

                    try {
                        data = JSON.parse(canvas.dataset.chart);
                    } catch (error) {
                        console.error('Data grafik tidak valid:', error);
                        return;
                    }

                    new Chart(canvas, {

                        type: 'bar',

                        data: {
                            labels: data.labels,

                            datasets: [

                                {
                                    label: 'Target',
                                    data: data.target,

                                    backgroundColor: 'rgba(59, 130, 246, 0.8)',
                                    borderColor: 'rgb(37, 99, 235)',

                                    borderWidth: 1,
                                    borderRadius: 5,
                                    maxBarThickness: 45,
                                },

                                {
                                    label: 'Realisasi',
                                    data: data.realisasi,

                                    backgroundColor: 'rgba(34, 197, 94, 0.8)',
                                    borderColor: 'rgb(22, 163, 74)',

                                    borderWidth: 1,
                                    borderRadius: 5,
                                    maxBarThickness: 45,
                                }

                            ]
                        },

                        options: {

                            responsive: true,
                            maintainAspectRatio: false,

                            interaction: {
                                intersect: false,
                                mode: 'index',
                            },

                            plugins: {

                                legend: {

                                    position: 'bottom',

                                    labels: {
                                        usePointStyle: true,
                                        padding: 20,

                                        font: {
                                            size: 11,
                                        }
                                    }

                                },

                                tooltip: {

                                    callbacks: {

                                        label: function(context) {

                                            return context.dataset.label + ': ' +

                                                new Intl.NumberFormat('id-ID', {
                                                    maximumFractionDigits: 2
                                                }).format(context.raw);

                                        }

                                    }

                                }

                            },

                            scales: {

                                y: {

                                    beginAtZero: true,

                                    ticks: {

                                        callback: function(value) {

                                            return new Intl.NumberFormat('id-ID', {
                                                notation: 'compact',
                                                maximumFractionDigits: 1
                                            }).format(value);

                                        }

                                    },

                                    grid: {
                                        color: 'rgba(156, 163, 175, 0.15)'
                                    }

                                },

                                x: {

                                    grid: {
                                        display: false
                                    },

                                    ticks: {

                                        font: {
                                            size: 10
                                        }

                                    }

                                }

                            }

                        }

                    });

                    canvas.dataset.initialized = 'true';

                });

            }


            /*
            |--------------------------------------------------------------------------
            | MENGGANTI TAB
            |--------------------------------------------------------------------------
            */

            function showTab(tabName) {

                // Sembunyikan semua panel
                panels.forEach(function(panel) {

                    panel.classList.toggle(
                        'hidden',
                        panel.id !== 'tab-' + tabName
                    );

                });


                // Atur tampilan tombol tab
                tabs.forEach(function(tab) {

                    const active = tab.dataset.tab === tabName;

                    // Reset class warna
                    tab.classList.remove(
                        'border-blue-600',
                        'text-blue-600',
                        'border-green-600',
                        'text-green-600',
                        'border-amber-600',
                        'text-amber-600'
                    );

                    if (active) {

                        if (tabName === 'direktorat') {

                            tab.classList.add(
                                'border-blue-600',
                                'text-blue-600'
                            );

                        } else if (tabName === 'kegiatan') {

                            tab.classList.add(
                                'border-green-600',
                                'text-green-600'
                            );

                        } else if (tabName === 'komoditas') {

                            tab.classList.add(
                                'border-amber-600',
                                'text-amber-600'
                            );

                        }

                    } else {

                        tab.classList.add(
                            'border-transparent',
                            'text-gray-500'
                        );

                    }

                });


                // Inisialisasi chart setelah panel ditampilkan
                const activePanel = document.getElementById('tab-' + tabName);

                if (activePanel) {
                    initCharts(activePanel);
                }

            }


            /*
            |--------------------------------------------------------------------------
            | EVENT KLIK TAB
            |--------------------------------------------------------------------------
            */

            tabs.forEach(function(tab) {

                tab.addEventListener('click', function() {

                    showTab(this.dataset.tab);

                });

            });


            /*
            |--------------------------------------------------------------------------
            | TAB DEFAULT
            |--------------------------------------------------------------------------
            */

            showTab('direktorat');

        });
    </script>

    <script>
        document.querySelectorAll('.monev-tab').forEach(tab => {
            tab.addEventListener('click', function() {

                // Hapus active dari semua tab
                document.querySelectorAll('.monev-tab').forEach(item => {
                    item.classList.remove('active');
                });

                // Aktifkan tab yang diklik
                this.classList.add('active');

                // Tampilkan konten sesuai tab
                const tabName = this.dataset.tab;

                document.querySelectorAll('.monev-content').forEach(content => {
                    content.classList.add('hidden');
                });

                document.getElementById('content-' + tabName)?.classList.remove('hidden');
            });
        });
    </script>

@endsection
