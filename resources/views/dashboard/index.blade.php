@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

    <div class="w-full space-y-8">


        {{-- Summary Cards Reguler --}}
        <div class="w-full min-w-0 rounded-[28px] bg-white p-8 shadow-[0_8px_30px_rgba(0,0,0,0.08)]">
            @include('dashboard.partials.summary-cards')
        </div>

        {{-- Summary Cards ABT --}}

        @if ($summaryABT->isNotEmpty())
            <div class="w-full min-w-0 rounded-[28px] bg-white p-8 shadow-[0_8px_30px_rgba(0,0,0,0.08)]">
                <p class="text-3xl text-center font-bold">ABT</p>
                @include('dashboard.partials.summary-cards-abt')
            </div>
        @endif

        <div class="mt-5 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

            {{-- Notes --}}
            <div class="flex-1 rounded-xl border border-[#D3D3D3] bg-[#D3D3D3] px-5 py-4">

                <div class="flex items-start gap-3">

                    <img src="{{ asset('Icon-Tanda-Seru-Login.svg') }}" class="h-6 w-6 flex-shrink-0 mt-0.5" alt="Info">

                    <p class="text-sm font-medium text-black">

                        <span class="font-bold">
                            Catatan:
                        </span>

                        Target output berdasarkan
                        <strong>Rencana Kerja</strong>.

                    </p>


                </div>

            </div>

            {{-- Legend --}}
            <div class="rounded-xl border border-gray-200 bg-white px-5 py-4 shadow-sm">

                <div class="mb-2 text-sm font-semibold text-gray-700">
                    Progress
                </div>

                <div class="flex flex-wrap items-center gap-5 text-sm">

                    <div class="flex items-center gap-2">
                        <span class="h-3.5 w-3.5 rounded-full bg-red-500"></span>
                        <span class="text-gray-600">
                            0–49%
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="h-3.5 w-3.5 rounded-full bg-yellow-400"></span>
                        <span class="text-gray-600">
                            50–74%
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="h-3.5 w-3.5 rounded-full bg-green-500"></span>
                        <span class="text-gray-600">
                            75–100%
                        </span>
                    </div>

                </div>

            </div>

        </div>


        {{-- Filter --}}
        <div class="rounded-[28px] bg-white p-8 shadow-[0_8px_30px_rgba(0,0,0,0.08)]">
            @include('dashboard.partials.filter')
        </div>

        {{-- Rekap Table --}}
        <div class="rounded-[28px] bg-white p-8 shadow-[0_8px_30px_rgba(0,0,0,0.08)]">
            <div id="rekapTable">
                @include('dashboard.partials.recap-table')
            </div>
        </div>

        {{-- Chart --}}
        <div class="rounded-[28px] bg-white p-8 shadow-[0_8px_30px_rgba(0,0,0,0.08)]">
            @include('dashboard.partials.chart')
        </div>

        {{-- Map --}}
        <div class="rounded-[28px] bg-white p-8 shadow-[0_8px_30px_rgba(0,0,0,0.08)]">
            @include('dashboard.partials.map')
        </div>

    </div>

    @push('scripts')
        <script>
            (function() {

                const url = "{{ route('dashboard.filterTable') }}";

                const childrenOf = key => document.querySelectorAll(`tr[data-parent="${key}"]`);

                function setOpen(row, open) {
                    row.dataset.open = open ? '1' : '0';
                    row.querySelector('.chevron')?.classList.toggle('rotate-90', open);

                    childrenOf(row.dataset.key).forEach(child => {
                        if (open) {
                            child.classList.remove('hidden');
                        } else {
                            child.classList.add('hidden');
                            // tutup juga semua turunannya
                            if (child.dataset.lazyLevel) setOpen(child, false);
                        }
                    });
                }

                // Delegasi event di document, jadi tetap jalan setelah #rekapTable di-refresh oleh filter
                document.addEventListener('click', async function(e) {

                    const row = e.target.closest('tr[data-lazy-level]');

                    if (!row || row.dataset.loading === '1') return;

                    // Sudah pernah dimuat: cukup toggle tampil/sembunyi
                    if (row.dataset.loaded === '1') {
                        setOpen(row, row.dataset.open !== '1');
                        return;
                    }

                    const params = new URLSearchParams({
                        level: row.dataset.lazyLevel,
                        id: row.dataset.id,
                        komoditas_id: row.dataset.komoditas,
                        parent_key: row.dataset.key,
                    });

                    row.dataset.loading = '1';
                    row.classList.add('opacity-60');

                    try {
                        const response = await fetch(url + '?' + params.toString());

                        if (!response.ok) throw new Error('HTTP ' + response.status);

                        row.insertAdjacentHTML('afterend', await response.text());

                        row.dataset.loaded = '1';
                        setOpen(row, true);

                    } catch (err) {
                        console.error('Gagal memuat rincian wilayah:', err);
                        alert('Gagal memuat data.');
                    } finally {
                        row.dataset.loading = '0';
                        row.classList.remove('opacity-60');
                    }
                });

            })();
        </script>
    @endpush

@endsection
