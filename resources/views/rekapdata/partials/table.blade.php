<div x-data="{
    openRows: {
        @if ($provinsiId) '{{ $provinsiId }}': true @endif
    }
}" class="overflow-hidden rounded-[14px] bg-white shadow-[0_4px_12px_rgba(0,0,0,0.08)]">

    {{-- ========================= --}}
    {{-- HEADER --}}
    {{-- ========================= --}}
    <div class="border-b border-[#E5E7EB] px-4 py-3">

        <div class="flex items-start gap-4">

            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#B8F0C6]">

                <img src="{{ asset('Icon-Tabel-Komoditas.svg') }}" class="h-7 w-7">

            </div>

            <div>

                <h2 class="text-[22px] font-bold text-[#1F2937]">
                    Tabel Capaian Wilayah (Pivot)
                </h2>

                <p class="mt-1 text-[14px] text-[#6B7280]">
                    Klik tanda &gt; untuk melihat rincian hingga tingkat Desa.
                    Geser tabel ke kanan atau ke bawah untuk melihat seluruh data.
                </p>

            </div>

        </div>

    </div>

    {{-- ========================= --}}
    {{-- TABLE --}}
    {{-- ========================= --}}
    <div class="overflow-x-auto">

        <table id="pivotWilayahTable" class="min-w-full border-collapse">

            <thead>

                {{-- Header Komoditas Dinamis --}}
                <tr class="bg-[#F1FFF8]">

                    <th rowspan="2"
                        class="min-w-[260px] border border-[#E5E7EB] px-5 py-6 text-center text-[15px] font-bold text-[#24434D]">
                        WILAYAH
                    </th>

                    @foreach ($komoditasList as $kom)
                        <th colspan="3"
                            class="min-w-[230px] border border-[#E5E7EB] px-3 py-3 text-center text-[15px] font-bold text-[#24434D]">
                            {{ strtoupper($kom->nama) }}
                            @if (!empty($kom->satuan_nama))
                                <span class="text-[12px] font-medium text-gray-500">({{ $kom->satuan_nama }})</span>
                            @endif
                        </th>
                    @endforeach

                </tr>

                {{-- Sub Header --}}
                <tr class="bg-white">

                    @foreach ($komoditasList as $kom)
                        <th class="border border-[#E5E7EB] px-3 py-3 text-[13px] font-semibold text-center">
                            Target
                        </th>

                        <th class="border border-[#E5E7EB] px-3 py-3 text-[13px] font-semibold text-center">
                            Realisasi
                        </th>

                        <th class="border border-[#E5E7EB] px-3 py-3 text-[13px] font-semibold text-center">
                            %
                        </th>
                    @endforeach

                </tr>

            </thead>

            <tbody class="text-[13px]">

                @foreach ($wilayahRows as $prov)
                    {{-- Provinsi Row --}}
                    <tr @click="openRows[{{ $prov['id'] }}] = !openRows[{{ $prov['id'] }}]"
                        class="cursor-pointer bg-[#F8FBFF] hover:bg-[#EEF6FF] transition">

                        {{-- Wilayah --}}
                        <td class="border border-[#E5E7EB] px-4 py-3">

                            <div class="flex items-center gap-3">

                                <svg class="h-4 w-4 transition duration-300"
                                    :class="{ 'rotate-90': openRows[{{ $prov['id'] }}] }" fill="none"
                                    stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">

                                    <path d="M9 5l7 7-7 7" />

                                </svg>

                                <span class="font-semibold text-[13px]">
                                    Prov. {{ $prov['nama'] }}
                                </span>

                            </div>

                        </td>

                        {{-- Semua Komoditas --}}
                        @foreach ($komoditasList as $kom)
                            @php
                                $komData = $prov['komoditas'][$kom->id] ?? [
                                    'target' => 0,
                                    'realisasi' => 0,
                                    'progress' => 0,
                                ];
                            @endphp
                            <td class="border px-3 py-2 text-center">
                                {{ $komData['target'] > 0 ? number_format($komData['target'], 0, ',', '.') : '0' }}
                            </td>
                            <td class="border px-3 py-2 text-center">
                                {{ $komData['realisasi'] > 0 ? number_format($komData['realisasi'], 0, ',', '.') : '0' }}
                            </td>
                            <td class="border px-3 py-2 text-center">
                                @if ($komData['target'] > 0)
                                    @php
                                        $progressRound = round($komData['progress']);
                                    @endphp
                                    @if ($progressRound <= 50)
                                        <span
                                            class="rounded-full bg-red-100 px-2 py-1 text-[11px] font-semibold text-red-600">
                                            {{ $progressRound }}%
                                        </span>
                                    @elseif($progressRound <= 75)
                                        <span
                                            class="rounded-full bg-yellow-100 px-2 py-1 text-[11px] font-semibold text-yellow-800">
                                            {{ $progressRound }}%
                                        </span>
                                    @else
                                        <span
                                            class="rounded-full bg-green-100 px-2 py-1 text-[11px] font-semibold text-green-600">
                                            {{ $progressRound }}%
                                        </span>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                        @endforeach

                    </tr>

                    {{-- Kabupaten Rows --}}
                    @foreach ($prov['kabupatens'] as $kab)
                        <tr x-show="openRows[{{ $prov['id'] }}]" x-transition
                            class="kabupatenRow cursor-pointer hover:bg-[#F6FFF5] transition"
                            data-id="{{ $kab['id'] }}" data-tahun="{{ $tahun ?? session('tahun', 2025) }}">

                            <td class="border border-[#E5E7EB] py-3 pl-10 pr-4">

                                <div class="flex items-center gap-3">

                                    <svg class="chevron h-3.5 w-3.5 transition duration-300" fill="none"
                                        stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">

                                        <path d="M9 5l7 7-7 7" />

                                    </svg>

                                    <span>Kab. {{ $kab['nama'] }}</span>

                                </div>

                            </td>

                            @foreach ($komoditasList as $kom)
                                @php
                                    $komData = $kab['komoditas'][$kom->id] ?? [
                                        'target' => 0,
                                        'realisasi' => 0,
                                        'progress' => 0,
                                    ];
                                @endphp
                                <td class="border px-3 py-2 text-center">
                                    {{ $komData['target'] > 0 ? number_format($komData['target'], 0, ',', '.') : '0' }}
                                </td>
                                <td class="border px-3 py-2 text-center">
                                    {{ $komData['realisasi'] > 0 ? number_format($komData['realisasi'], 0, ',', '.') : '0' }}
                                </td>
                                <td class="border px-3 py-2 text-center">
                                    @if ($komData['target'] > 0)
                                        @php
                                            $progressRound = round($komData['progress']);
                                        @endphp
                                        @if ($progressRound <= 50)
                                            <span
                                                class="rounded-full bg-red-100 px-2 py-1 text-[11px] font-semibold text-red-600">
                                                {{ $progressRound }}%
                                            </span>
                                        @elseif($progressRound <= 75)
                                            <span
                                                class="rounded-full bg-yellow-100 px-2 py-1 text-[11px] font-semibold text-yellow-800">
                                                {{ $progressRound }}%
                                            </span>
                                        @else
                                            <span
                                                class="rounded-full bg-green-100 px-2 py-1 text-[11px] font-semibold text-green-600">
                                                {{ $progressRound }}%
                                            </span>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                            @endforeach

                        </tr>
                    @endforeach
                @endforeach

            </tbody>

        </table>

    </div>

</div>

@push('scripts')
    <script>
        // ===============================
        // LAZY LOAD: Kabupaten -> Kecamatan
        // ===============================

        document.addEventListener('click', function(e) {

            const kabRow = e.target.closest('.kabupatenRow');

            if (kabRow) {

                const kabId = kabRow.dataset.id;
                const tahun = kabRow.dataset.tahun;

                const existing = document.querySelectorAll('.group-kab-' + kabId);

                if (existing.length > 0) {
                    existing.forEach(function(row) {
                        row.classList.toggle('hidden');
                    });

                    const chevronOpen = !existing[0].classList.contains('hidden');
                    if (!chevronOpen) {
                        existing.forEach(function(kecRow) {
                            document.querySelectorAll('.group-kec-' + kecRow.dataset.id)
                                .forEach(function(desaRow) {
                                    desaRow.classList.add('hidden');
                                });
                        });
                    }

                    kabRow.querySelector('.chevron').classList.toggle('rotate-90');
                    return;
                }

                fetch(`{{ route('rekap-data.getKecamatanRows') }}?kabupaten_id=${kabId}&tahun=${tahun}`)
                    .then(response => response.text())
                    .then(html => {
                        kabRow.insertAdjacentHTML('afterend', html);
                        kabRow.querySelector('.chevron').classList.toggle('rotate-90');
                    });

                return;
            }

            // ===============================
            // LAZY LOAD: Kecamatan -> Desa
            // ===============================

            const kecRow = e.target.closest('.kecamatanRow');

            if (kecRow) {

                const kecId = kecRow.dataset.id;
                const tahun = kecRow.dataset.tahun;

                const existing = document.querySelectorAll('.group-kec-' + kecId);

                if (existing.length > 0) {
                    existing.forEach(function(row) {
                        row.classList.toggle('hidden');
                    });
                    kecRow.querySelector('.chevron').classList.toggle('rotate-90');
                    return;
                }

                fetch(`{{ route('rekap-data.getDesaRows') }}?kecamatan_id=${kecId}&tahun=${tahun}`)
                    .then(response => response.text())
                    .then(html => {
                        kecRow.insertAdjacentHTML('afterend', html);
                        kecRow.querySelector('.chevron').classList.toggle('rotate-90');
                    });

            }

        });
    </script>
@endpush
