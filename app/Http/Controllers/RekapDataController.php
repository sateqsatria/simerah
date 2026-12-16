<?php

namespace App\Http\Controllers;

use App\Exports\RekapWilayahExport;
use App\Models\Desa;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Komoditas;
use App\Models\Provinsi;
use App\Models\Realisasi;
use App\Models\Target;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class RekapDataController extends Controller
{
    public function index(Request $request)
    {
        $tahun = session('tahun', 2025);
        $provinsiId = $request->provinsi;
        $kabupatenId = $request->kabupaten;

        if (empty($provinsiId) && !empty($kabupatenId)) {
            $provinsiId = Kabupaten::find($kabupatenId)?->provinsi_id;
        }

        $provinsis = Provinsi::orderBy('nama')->get();

        $kabupatens = Kabupaten::query()
            ->when($provinsiId, fn($q) => $q->where('provinsi_id', $provinsiId))
            ->orderBy('nama')
            ->get();

        $komoditasList = $this->getKomoditasWithSatuan($tahun);
        $wilayahRows = $this->buildWilayahRows($tahun, $komoditasList, $provinsiId, $kabupatenId);

        return view('rekapdata.rekap-data', compact(
            'provinsis',
            'kabupatens',
            'provinsiId',
            'kabupatenId',
            'komoditasList',
            'wilayahRows'
        ));
    }

    public function export(Request $request)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $tahun = session('tahun', 2025);
        $provinsiId = $request->provinsi;
        $kabupatenId = $request->kabupaten;

        if (empty($provinsiId) && !empty($kabupatenId)) {
            $provinsiId = Kabupaten::find($kabupatenId)?->provinsi_id;
        }

        $komoditasList = $this->getKomoditasWithSatuan($tahun);
        $wilayahRows = $this->buildWilayahRows($tahun, $komoditasList, $provinsiId, $kabupatenId);
        $filename = 'rekap-capaian-wilayah-' . $tahun . '-' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(new RekapWilayahExport($wilayahRows, $komoditasList), $filename);
    }

    private function getKomoditasWithSatuan($tahun): Collection
    {
        $komoditasList = Komoditas::orderBy('id')->get();

        $realisasiSatuan = Realisasi::query()
            ->join('satuans', 'realisasis.satuan_id', '=', 'satuans.id')
            ->where('realisasis.tahun', $tahun)
            ->select('realisasis.komoditas_id', 'satuans.nama as satuan_nama')
            ->distinct()
            ->pluck('satuan_nama', 'komoditas_id');

        $targetSatuan = Target::query()
            ->join('satuans', 'targets.satuan_id', '=', 'satuans.id')
            ->where('targets.tahun', $tahun)
            ->select('targets.komoditas_id', 'satuans.nama as satuan_nama')
            ->distinct()
            ->pluck('satuan_nama', 'komoditas_id');

        // union() menjaga key numerik komoditas_id agar tidak ter-reindex
        $satuanMap = $realisasiSatuan->union($targetSatuan);

        return $komoditasList->map(function ($kom) use ($satuanMap) {
            $kom->satuan_nama = $satuanMap->get($kom->id);
            return $kom;
        });
    }

    private function buildWilayahRows($tahun, Collection $komoditasList, $provinsiId = null, $kabupatenId = null): Collection
    {
        $komoditasIds = $komoditasList->pluck('id')->all();

        $filteredProvinsisQuery = Provinsi::orderBy('nama');
        if ($provinsiId) {
            $filteredProvinsisQuery->where('id', $provinsiId);
        }
        if ($kabupatenId) {
            $filteredProvinsisQuery->whereHas('kabupatens', fn($q) => $q->where('id', $kabupatenId));
        }
        $filteredProvinsis = $filteredProvinsisQuery->get();

        $filteredKabupatensQuery = Kabupaten::orderBy('nama');
        if ($provinsiId) {
            $filteredKabupatensQuery->where('provinsi_id', $provinsiId);
        }
        if ($kabupatenId) {
            $filteredKabupatensQuery->where('id', $kabupatenId);
        }
        $filteredKabupatens = $filteredKabupatensQuery->get()->groupBy('provinsi_id');

        $provinsiTargets = Target::select('provinsi_id', 'komoditas_id', DB::raw('SUM(target) as total_target'))
            ->where('tahun', $tahun)
            ->when($provinsiId, fn($q) => $q->where('provinsi_id', $provinsiId))
            ->when($kabupatenId, fn($q) => $q->where('kabupaten_id', $kabupatenId))
            ->groupBy('provinsi_id', 'komoditas_id')
            ->get()
            ->groupBy('provinsi_id');

        $provinsiRealisasis = Realisasi::select('provinsi_id', 'komoditas_id', DB::raw('SUM(jumlah_output) as total_realisasi'))
            ->where('tahun', $tahun)
            ->where('status', 'Bantuan Sudah Diterima')
            ->when($provinsiId, fn($q) => $q->where('provinsi_id', $provinsiId))
            ->when($kabupatenId, fn($q) => $q->where('kabupaten_id', $kabupatenId))
            ->groupBy('provinsi_id', 'komoditas_id')
            ->get()
            ->groupBy('provinsi_id');

        $kabupatenTargets = Target::select('kabupaten_id', 'komoditas_id', DB::raw('SUM(target) as total_target'))
            ->where('tahun', $tahun)
            ->when($provinsiId, fn($q) => $q->where('provinsi_id', $provinsiId))
            ->when($kabupatenId, fn($q) => $q->where('kabupaten_id', $kabupatenId))
            ->groupBy('kabupaten_id', 'komoditas_id')
            ->get()
            ->groupBy('kabupaten_id');

        $kabupatenRealisasis = Realisasi::select('kabupaten_id', 'komoditas_id', DB::raw('SUM(jumlah_output) as total_realisasi'))
            ->where('tahun', $tahun)
            ->where('status', 'Bantuan Sudah Diterima')
            ->when($provinsiId, fn($q) => $q->where('provinsi_id', $provinsiId))
            ->when($kabupatenId, fn($q) => $q->where('kabupaten_id', $kabupatenId))
            ->groupBy('kabupaten_id', 'komoditas_id')
            ->get()
            ->groupBy('kabupaten_id');

        return $filteredProvinsis->map(function ($prov) use (
            $filteredKabupatens,
            $provinsiTargets,
            $provinsiRealisasis,
            $kabupatenTargets,
            $kabupatenRealisasis,
            $komoditasIds,
            $tahun
        ) {
            $provId = $prov->id;
            $provKomoditas = [];

            foreach ($komoditasIds as $komId) {
                $target = (float) ($provinsiTargets->get($provId)?->firstWhere('komoditas_id', $komId)?->total_target ?? 0);
                $realisasi = (float) ($provinsiRealisasis->get($provId)?->firstWhere('komoditas_id', $komId)?->total_realisasi ?? 0);

                if ((int) $tahun === 2025) {
                    $target = $realisasi;
                }

                $provKomoditas[$komId] = [
                    'target' => $target,
                    'realisasi' => $realisasi,
                    'progress' => $target > 0 ? round(($realisasi / $target) * 100, 2) : 0,
                ];
            }

            $kabList = $filteredKabupatens->get($provId, collect())->map(function ($kab) use (
                $kabupatenTargets,
                $kabupatenRealisasis,
                $komoditasIds,
                $tahun
            ) {
                $kabId = $kab->id;
                $kabKomoditas = [];

                foreach ($komoditasIds as $komId) {
                    $target = (float) ($kabupatenTargets->get($kabId)?->firstWhere('komoditas_id', $komId)?->total_target ?? 0);
                    $realisasi = (float) ($kabupatenRealisasis->get($kabId)?->firstWhere('komoditas_id', $komId)?->total_realisasi ?? 0);

                    if ((int) $tahun === 2025) {
                        $target = $realisasi;
                    }

                    $kabKomoditas[$komId] = [
                        'target' => $target,
                        'realisasi' => $realisasi,
                        'progress' => $target > 0 ? round(($realisasi / $target) * 100, 2) : 0,
                    ];
                }

                return [
                    'id' => $kabId,
                    'nama' => $kab->nama,
                    'komoditas' => $kabKomoditas,
                ];
            });

            return [
                'id' => $provId,
                'nama' => $prov->nama,
                'komoditas' => $provKomoditas,
                'kabupatens' => $kabList,
            ];
        });
    }

    public function getKabupaten(Request $request)
    {
        $kabupaten = Kabupaten::where('provinsi_id', $request->provinsi)
            ->orderBy('nama')
            ->get(['id', 'nama']);

        return response()->json($kabupaten);
    }

    public function getKecamatanRows(Request $request)
    {
        $tahun = $request->tahun ?? session('tahun', 2025);
        $kabupatenId = $request->kabupaten_id;
        $komoditasList = Komoditas::orderBy('id')->get();
        $komoditasIds = $komoditasList->pluck('id')->all();

        $kecamatans = Kecamatan::where('kabupaten_id', $kabupatenId)
            ->orderBy('nama')
            ->get();

        $realisasis = Realisasi::select('kecamatan_id', 'komoditas_id', DB::raw('SUM(jumlah_output) as total_realisasi'))
            ->where('tahun', $tahun)
            ->where('kabupaten_id', $kabupatenId)
            ->where('status', 'Bantuan Sudah Diterima')
            ->groupBy('kecamatan_id', 'komoditas_id')
            ->get()
            ->groupBy('kecamatan_id');

        $rows = $kecamatans->map(function ($kec) use ($realisasis, $komoditasIds) {
            $komoditasData = [];

            foreach ($komoditasIds as $komId) {
                $realisasiItem = $realisasis->get($kec->id)?->firstWhere('komoditas_id', $komId);
                $komoditasData[$komId] = [
                    'realisasi' => $realisasiItem ? (float) $realisasiItem->total_realisasi : 0,
                ];
            }

            return [
                'id' => $kec->id,
                'nama' => $kec->nama,
                'komoditas' => $komoditasData,
            ];
        });

        return view('rekapdata.partials.kecamatan-rows', [
            'kecamatans' => $rows,
            'komoditasList' => $komoditasList,
            'kabupatenId' => $kabupatenId,
            'tahun' => $tahun,
        ]);
    }

    public function getDesaRows(Request $request)
    {
        $tahun = $request->tahun ?? session('tahun', 2025);
        $kecamatanId = $request->kecamatan_id;
        $komoditasList = Komoditas::orderBy('id')->get();
        $komoditasIds = $komoditasList->pluck('id')->all();

        $desas = Desa::where('kecamatan_id', $kecamatanId)
            ->orderBy('nama')
            ->get();

        $realisasis = Realisasi::select('desa_id', 'komoditas_id', DB::raw('SUM(jumlah_output) as total_realisasi'))
            ->where('tahun', $tahun)
            ->where('kecamatan_id', $kecamatanId)
            ->where('status', 'Bantuan Sudah Diterima')
            ->groupBy('desa_id', 'komoditas_id')
            ->get()
            ->groupBy('desa_id');

        $rows = $desas->map(function ($desa) use ($realisasis, $komoditasIds) {
            $komoditasData = [];

            foreach ($komoditasIds as $komId) {
                $realisasiItem = $realisasis->get($desa->id)?->firstWhere('komoditas_id', $komId);
                $komoditasData[$komId] = [
                    'realisasi' => $realisasiItem ? (float) $realisasiItem->total_realisasi : 0,
                ];
            }

            return [
                'id' => $desa->id,
                'nama' => $desa->nama,
                'komoditas' => $komoditasData,
            ];
        });

        return view('rekapdata.partials.desa-rows', [
            'desas' => $rows,
            'komoditasList' => $komoditasList,
            'kecamatanId' => $kecamatanId,
        ]);
    }
}
