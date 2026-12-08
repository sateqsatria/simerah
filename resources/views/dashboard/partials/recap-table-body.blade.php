<tbody>

    @forelse ($rows as $row)
        @php
            $satuan = match (strtolower($row['komoditas'])) {
                'p2b' => 'Kelompok',
                'anggur' => 'M2',
                default => 'Ha',
            };
        @endphp

        <tr x-data="{ open: false }" class="border-b border-[#DCEFD9] bg-[#E9FFE8]">

            <td colspan="5" class="p-0">

                <table class="w-full table-fixed">

                    <colgroup>
                        <col class="w-[22%]">
                        <col class="w-[25%]">
                        <col class="w-[18%]">
                        <col class="w-[18%]">
                        <col class="w-[17%]">
                    </colgroup>

                    {{-- ================= NASIONAL ================= --}}
                    <tr class="transition hover:bg-[#DDF7DB]">

                        <td class="px-8 py-5 align-middle">{{ $row['komoditas'] }}</td>

                        <td class="px-6 py-5 align-middle">
                            <button @click="open = !open" class="flex items-center gap-3">
                                <img src="{{ asset('Icon-Arrow-Right.svg') }}" class="h-4 w-4 transition duration-300"
                                    :class="{ 'rotate-90': open }">
                                <span>Nasional</span>
                            </button>
                        </td>

                        <td class="px-6 py-5 text-center align-middle">
                            {{ number_format($row['target'], 0, ',', '.') }}
                            <span class="text-gray-500">{{ $satuan }}</span>
                        </td>

                        <td class="px-6 py-5 text-center align-middle font-semibold text-[#138A2E]">
                            {{ number_format($row['realisasi'], 0, ',', '.') }}
                            <span class="text-[#138A2E]">{{ $satuan }}</span>
                        </td>

                        <td class="px-6 py-5 text-center align-middle">
                            @php
                                $badge =
                                    $row['progress'] >= 75
                                        ? 'bg-green-100 text-green-700'
                                        : ($row['progress'] >= 50
                                            ? 'bg-yellow-100 text-yellow-700'
                                            : 'bg-red-100 text-red-700');
                            @endphp
                            <span
                                class="inline-flex items-center justify-center rounded-lg px-3 py-1 {{ $badge }}">
                                {{ number_format($row['progress'], 2) }}%
                            </span>
                        </td>
                    </tr>

                    {{-- ================= PROVINSI ================= --}}
                    <tr x-show="open" x-transition>
                        <td colspan="5" class="bg-[#F7FFF6] p-0">

                            <table class="w-full table-fixed">

                                <colgroup>
                                    <col class="w-[22%]">
                                    <col class="w-[25%]">
                                    <col class="w-[18%]">
                                    <col class="w-[18%]">
                                    <col class="w-[17%]">
                                </colgroup>

                                @foreach ($row['provinsi'] as $provinsi)
                                    <tbody x-data="{ openProv: false }">

                                        <tr class="border-t border-[#DCEFD9]">

                                            <td class="px-8 py-4"></td>

                                            <td class="px-6 py-4">
                                                <button @click="openProv = !openProv" class="flex items-center gap-3">
                                                    <img src="{{ asset('Icon-Arrow-Right.svg') }}"
                                                        class="h-3 w-3 transition" :class="{ 'rotate-90': openProv }">
                                                    <span>{{ $provinsi['provinsi'] }}</span>
                                                </button>
                                            </td>

                                            <td class="px-6 py-4 text-center">
                                                {{ number_format($provinsi['target'], 0, ',', '.') }}
                                                <span class="text-gray-500">{{ $satuan }}</span>
                                            </td>

                                            <td class="px-6 py-4 text-center font-semibold text-[#138A2E]">
                                                {{ number_format($provinsi['realisasi'], 0, ',', '.') }}
                                                <span class="text-[#138A2E]">{{ $satuan }}</span>
                                            </td>

                                            <td class="px-6 py-4 text-center">
                                                @php
                                                    $badge =
                                                        $provinsi['progress'] >= 75
                                                            ? 'bg-green-100 text-green-700'
                                                            : ($provinsi['progress'] >= 50
                                                                ? 'bg-yellow-100 text-yellow-700'
                                                                : 'bg-red-100 text-red-700');
                                                @endphp
                                                <span
                                                    class="inline-flex items-center justify-center rounded-lg px-3 py-1 {{ $badge }}">
                                                    {{ number_format($provinsi['progress'], 2) }}%
                                                </span>
                                            </td>
                                        </tr>

                                        {{-- ================= KABUPATEN ================= --}}
                                        <tr x-show="openProv" x-transition>
                                            <td colspan="5" class="bg-[#FBFFFB] p-0">

                                                <table class="w-full table-fixed">

                                                    <colgroup>
                                                        <col class="w-[22%]">
                                                        <col class="w-[25%]">
                                                        <col class="w-[18%]">
                                                        <col class="w-[18%]">
                                                        <col class="w-[17%]">
                                                    </colgroup>

                                                    @foreach ($provinsi['kabupaten'] as $kabupaten)
                                                        <tr class="cursor-pointer border-t border-[#E5F2E4] hover:bg-[#F6FFF5]"
                                                            data-lazy-level="kabupaten"
                                                            data-key="kabupaten-{{ $row['komoditas_id'] }}-{{ $kabupaten['kabupaten_id'] }}"
                                                            data-id="{{ $kabupaten['kabupaten_id'] }}"
                                                            data-komoditas="{{ $row['komoditas_id'] }}">

                                                            <td class="px-8 py-3"></td>

                                                            <td class="px-10 py-3">
                                                                <div class="flex items-center gap-3">
                                                                    <img src="{{ asset('Icon-Arrow-Right.svg') }}"
                                                                        class="chevron h-3 w-3 transition duration-300">
                                                                    <span>{{ $kabupaten['kabupaten'] }}</span>
                                                                </div>
                                                            </td>

                                                            <td class="px-6 py-3 text-center">
                                                                {{ number_format($kabupaten['target'], 0, ',', '.') }}
                                                                <span class="text-gray-500">{{ $satuan }}</span>
                                                            </td>

                                                            <td
                                                                class="px-6 py-3 text-center font-semibold text-[#138A2E]">
                                                                {{ number_format($kabupaten['realisasi'], 0, ',', '.') }}
                                                                <span class="text-[#138A2E]">{{ $satuan }}</span>
                                                            </td>

                                                            <td class="px-6 py-3 text-center">
                                                                @php
                                                                    $badge =
                                                                        $kabupaten['progress'] >= 75
                                                                            ? 'bg-green-100 text-green-700'
                                                                            : ($kabupaten['progress'] >= 50
                                                                                ? 'bg-yellow-100 text-yellow-700'
                                                                                : 'bg-red-100 text-red-700');
                                                                @endphp
                                                                <span
                                                                    class="inline-flex items-center justify-center rounded-lg px-3 py-1 {{ $badge }}">
                                                                    {{ number_format($kabupaten['progress'], 2) }}%
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    @endforeach

                                                </table>
                                            </td>
                                        </tr>

                                    </tbody>
                                @endforeach

                            </table>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>

    @empty
        <tr>
            <td colspan="5" class="py-10 text-center text-gray-500">Tidak ada data.</td>
        </tr>
    @endforelse

</tbody>
