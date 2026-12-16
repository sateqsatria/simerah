<form method="GET" action="{{ route('rekap-data') }}">

    <div class="rounded-[18px] bg-white p-5 shadow-[0_6px_18px_rgba(0,0,0,0.08)]">

        {{-- Header --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">

            <div class="flex items-center gap-3">

                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#B8F0C6]">

                    <img src="{{ asset('Icon-Filter-Lokasi.svg') }}" class="h-12 w-12">

                </div>

                <h2 class="text-[20px] font-bold text-[#111827]">
                    Filter Lokasi
                </h2>

            </div>

            <a href="{{ route('rekap-data.export', request()->only(['provinsi', 'kabupaten'])) }}"
                class="inline-flex items-center gap-2 rounded-xl bg-[#16B33A] px-4 py-2.5 text-[14px] font-semibold text-white shadow-sm transition hover:bg-[#139831]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3" />
                </svg>
                Download Excel
            </a>

        </div>

        {{-- Filter --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

            {{-- Provinsi --}}
            <div>

                <label class="mb-2 block text-[15px] font-semibold text-[#222]">
                    Provinsi
                </label>

                <select id="provinsi" name="provinsi"
                    class="h-[46px] w-full rounded-xl border border-[#D4D4D4] bg-white px-4 text-[15px] text-[#222] shadow-sm transition focus:border-[#16B33A] focus:outline-none">

                    <option value="">Semua Provinsi</option>

                    @foreach ($provinsis as $provinsi)
                        <option value="{{ $provinsi->id }}" {{ $provinsiId == $provinsi->id ? 'selected' : '' }}>
                            {{ $provinsi->nama }}
                        </option>
                    @endforeach

                </select>

            </div>

            {{-- Kabupaten --}}
            <div>

                <label class="mb-2 block text-[15px] font-semibold text-[#222]">
                    Kabupaten/Kota
                </label>

                <select id="kabupaten" name="kabupaten"
                    class="h-[46px] w-full rounded-xl border border-[#D4D4D4] bg-white px-4 text-[15px] text-[#222] shadow-sm transition focus:border-[#16B33A] focus:outline-none">

                    <option value="">Semua Kabupaten/Kota</option>

                    @foreach ($kabupatens as $kabupaten)
                        <option value="{{ $kabupaten->id }}" {{ $kabupatenId == $kabupaten->id ? 'selected' : '' }}>
                            {{ $kabupaten->nama }}
                        </option>
                    @endforeach

                </select>

            </div>

        </div>

    </div>

</form>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const provinsi = document.getElementById('provinsi');
        const kabupaten = document.getElementById('kabupaten');

        provinsi.addEventListener('change', function() {
            kabupaten.value = "";
            this.closest('form').submit();
        });

        kabupaten.addEventListener('change', function() {
            this.closest('form').submit();
        });

    });
</script>
