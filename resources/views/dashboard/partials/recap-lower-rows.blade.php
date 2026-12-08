@php
    $pad = ['kecamatan' => 'pl-14', 'desa' => 'pl-20', 'kelompok' => 'pl-28'][$level];
    $next = ['kecamatan' => 'desa', 'desa' => 'kelompok', 'kelompok' => null][$level];
@endphp

@forelse ($items as $item)
    <tr class="border-t border-[#E5F2E4] bg-white transition hover:bg-[#F6FFF5] {{ $next ? 'cursor-pointer' : '' }}"
        @if ($next) data-lazy-level="{{ $level }}" @endif
        data-key="{{ $level }}-{{ $komoditasId }}-{{ $item['id'] ?? $loop->index }}"
        data-parent="{{ $parentKey }}" data-id="{{ $item['id'] }}" data-komoditas="{{ $komoditasId }}">

        <td class="px-8 py-2.5"></td>

        <td class="{{ $pad }} py-2.5 pr-4 text-[13px]">
            <div class="flex items-center gap-2">
                @if ($next)
                    <img src="{{ asset('Icon-Arrow-Right.svg') }}" class="chevron h-3 w-3 transition duration-300">
                @else
                    <span class="h-1.5 w-1.5 rounded-full bg-[#949494]"></span>
                @endif
                <span>{{ $item['nama'] }}</span>
            </div>
        </td>

        <td class="px-6 py-2.5 text-center text-gray-400">-</td>

        <td class="px-6 py-2.5 text-center font-semibold text-[#138A2E]">
            {{ number_format($item['realisasi'], 0, ',', '.') }}
            <span>{{ $satuan }}</span>
        </td>

        <td class="px-6 py-2.5 text-center text-gray-400">-</td>
    </tr>
@empty
    <tr data-parent="{{ $parentKey }}">
        <td colspan="5" class="py-3 text-center text-[13px] text-gray-400">Tidak ada data.</td>
    </tr>
@endforelse
