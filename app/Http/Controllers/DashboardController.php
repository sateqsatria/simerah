<?php

namespace App\Http\Controllers;

use App\Models\Realisasi;
use App\Models\Target;
use App\Models\Provinsi;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Desa;
use App\Models\Komoditas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const STATUS_DITERIMA = 'Bantuan Sudah Diterima';

    private const ICON_MAP = [
        'Bawang Putih' => 'Bawang-Putih-Card.svg',
        'Bawang Merah' => 'Bawang-Merah-Card.svg',
        'Cabai'        => 'Cabai-Card.svg',
        'Durian'       => 'Durian-Card.svg',
        'P2B'          => 'P2B-Card.svg',
        'Sayuran Lainnya' => 'Sayuran-Lain-card.svg'
    ];

    public function index()
    {
        if (request()->filled('tahun')) {
            session(['tahun' => (string) request('tahun')]);
        }

        // fallback aman: kalau session kosong/null/'' pakai tahun berjalan
        $tahun       = (string) (session('tahun') ?: date('Y'));
        $provinsiId  = request('provinsi');
        $kabupatenId = request('kabupaten');

        $provinsis  = Provinsi::orderBy('nama')->get();
        $kabupatens = Kabupaten::when($provinsiId, fn($q) => $q->where('provinsi_id', $provinsiId))
            ->orderBy('nama')
            ->get();

        [$rows, $realisasiTable, $targets] = $this->buildRekap($tahun, $provinsiId, $kabupatenId);

        $chartData = $realisasiTable->map(fn($item) => [
            'komoditas' => $item->komoditas->nama,
            'target'    => $targets[$item->komoditas_id] ?? 0,
            'realisasi' => $item->total_realisasi,
        ]);

        $summary = $this->buildSummary($tahun, $provinsiId, $kabupatenId);
        $summaryABT = $this->buildSummaryABT($tahun, $provinsiId, $kabupatenId);

        $mapData = $this->buildMapData($tahun, $provinsiId, null);

        $komoditas = Komoditas::whereHas('targets', fn($q) => $q->where('tahun', $tahun))
            ->orderBy('nama')
            ->get();

        $lastUpdatedData = Realisasi::latest('updated_at')->first();

        return view('dashboard.index', compact(
            'summary',
            'summaryABT',
            'rows',
            'chartData',
            'tahun',
            'komoditas',
            'provinsis',
            'kabupatens',
            'provinsiId',
            'kabupatenId',
            'mapData',
            'lastUpdatedData'
        ));
    }

    public function mapData()
    {
        $tahun       = session('tahun', date('Y'));
        $komoditasId = request('komoditas');
        $provinsiId  = request('provinsi');

        $mapData = $this->buildMapData($tahun, $provinsiId, $komoditasId);

        return response()->json($mapData);
    }

    public function getKabupaten(Request $request)
    {
        $kabupaten = Kabupaten::where('provinsi_id', $request->provinsi)
            ->orderBy('nama')
            ->get(['id', 'nama']);

        return response()->json($kabupaten);
    }

    public function getKecamatan(Request $request)
    {
        $kecamatan = Kecamatan::where('kabupaten_id', $request->kabupaten)
            ->orderBy('nama')
            ->get(['id', 'nama']);

        return response()->json($kecamatan);
    }

    public function getDesa(Request $request)
    {
        $desa = Desa::where('kecamatan_id', $request->kecamatan)
            ->orderBy('nama')
            ->get(['id', 'nama']);

        return response()->json($desa);
    }

    public function filterTable(Request $request)
    {
        $tahun = session('tahun', date('Y'));

        // ============================================================
        // LAZY LOAD: kabupaten -> kecamatan -> desa -> kelompok
        // (hanya menampilkan realisasi, target hanya ada sampai kabupaten)
        // ============================================================
        if ($request->filled('level')) {

            $levels = [
                'kabupaten' => ['where' => 'kabupaten_id', 'group' => 'kecamatan_id', 'relasi' => 'kecamatan', 'child' => 'kecamatan'],
                'kecamatan' => ['where' => 'kecamatan_id', 'group' => 'desa_id',      'relasi' => 'desa',      'child' => 'desa'],
                'desa'      => ['where' => 'desa_id',      'group' => 'nama_kelompok', 'relasi' => null,        'child' => 'kelompok'],
            ];

            abort_unless(isset($levels[$request->level]), 404);

            $cfg = $levels[$request->level];

            $query = Realisasi::select(
                $cfg['group'],
                DB::raw('SUM(jumlah_output) as total_realisasi')
            )
                ->where('tahun', $tahun)
                ->where('komoditas_id', $request->komoditas_id)
                ->where($cfg['where'], $request->id)
                ->where('status', self::STATUS_DITERIMA)
                ->groupBy($cfg['group']);

            if ($cfg['relasi']) {
                $query->with($cfg['relasi'] . ':id,nama');
            }

            $items = $query->get()
                ->map(function ($r) use ($cfg) {
                    if ($cfg['relasi']) {
                        return [
                            'id'        => $r->{$cfg['group']},
                            'nama'      => $r->{$cfg['relasi']}->nama ?? '-',
                            'realisasi' => $r->total_realisasi,
                        ];
                    }

                    return [
                        'id'        => null,
                        'nama'      => $r->nama_kelompok ?: '-',
                        'realisasi' => $r->total_realisasi,
                    ];
                })
                ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)
                ->values();

            $komoditas = Komoditas::find($request->komoditas_id);

            return view('dashboard.partials.recap-lower-rows', [
                'level'       => $cfg['child'],
                'items'       => $items,
                'komoditasId' => $request->komoditas_id,
                'parentKey'   => $request->parent_key,
                'satuan'      => strtolower($komoditas->nama ?? '') === 'p2b' ? 'Kelompok' : 'Ha',
            ]);
        }

        // ============================================================
        // Filter provinsi / kabupaten (perilaku asli)
        // ============================================================
        $provinsiId  = $request->provinsi;
        $kabupatenId = $request->kabupaten;

        [$rows] = $this->buildRekap($tahun, $provinsiId, $kabupatenId);

        return view('dashboard.partials.recap-table', compact('rows'));
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    // Progress = (Realisasi / Target) × 100. $roundUpToFull membulatkan otomatis
    // ke 100% jika realisasi >= target atau selisihnya sangat kecil (khusus summary card).
    private function calcProgress($realisasi, $target, bool $roundUpToFull = false): float
    {
        if ($target <= 0) {
            return 0;
        }

        if ($roundUpToFull && ($realisasi >= $target || abs($realisasi - $target) < 0.01)) {
            return 100;
        }

        return round($realisasi / $target * 100, 2);
    }

    // ============================================================
    // Query SUM(target) dari tabel targets
    // ============================================================
    private function sumTarget(
        string $tahun,
        array $groupBy,
        $provinsiId = null,
        $kabupatenId = null,
        $komoditasId = null
    ) {
        return Target::select(
            array_merge(
                $groupBy,
                [DB::raw('SUM(target) as total_target')]
            )
        )
            ->where('tahun', $tahun)
            ->where('direktorat_id', '!=', 3)
            ->when($provinsiId, fn($q) => $q->where('provinsi_id', $provinsiId))
            ->when($kabupatenId, fn($q) => $q->where('kabupaten_id', $kabupatenId))
            ->when($komoditasId, fn($q) => $q->where('komoditas_id', $komoditasId))
            ->groupBy($groupBy)
            ->get();
    }


    // ============================================================
    // Query SUM(jumlah_output) dari tabel realisasi
    // ============================================================
    private function sumRealisasi(
        string $tahun,
        array $groupBy,
        $provinsiId = null,
        $kabupatenId = null,
        $komoditasId = null,
        array $with = [],
        bool $onlyDiterima = true
    ) {
        return Realisasi::select(
            array_merge(
                $groupBy,
                [DB::raw('SUM(jumlah_output) as total_realisasi')]
            )
        )
            ->when($with, fn($q) => $q->with($with))
            ->where('tahun', $tahun)
            ->where('direktorat_id', '!=', 3)
            ->when($provinsiId, fn($q) => $q->where('provinsi_id', $provinsiId))
            ->when($kabupatenId, fn($q) => $q->where('kabupaten_id', $kabupatenId))
            ->when($komoditasId, fn($q) => $q->where('komoditas_id', $komoditasId))
            ->when(
                $onlyDiterima,
                fn($q) => $q->where('status', self::STATUS_DITERIMA)
            )
            ->groupBy($groupBy)
            ->get();
    }


    // ============================================================
    // Membangun rekap:
    // Komoditas -> Provinsi -> Kabupaten
    // ============================================================
    private function buildRekap(
        string $tahun,
        $provinsiId,
        $kabupatenId
    ): array {

        // ========================================================
        // Data realisasi utama per komoditas
        // ========================================================
        $realisasiTable = $this->sumRealisasi(
            $tahun,
            ['komoditas_id'],
            $provinsiId,
            $kabupatenId,
            null,
            ['komoditas']
        );


        // ========================================================
        // Data realisasi per provinsi
        // Catatan:
        // provinsiRows sengaja tidak difilter kabupatenId
        // mengikuti perilaku asli
        // ========================================================
        $provinsiRows = $this->sumRealisasi(
            $tahun,
            ['komoditas_id', 'provinsi_id'],
            $provinsiId,
            null,
            null,
            ['komoditas', 'provinsi']
        );


        // ========================================================
        // Data realisasi per kabupaten
        // ========================================================
        $kabupatenRows = $this->sumRealisasi(
            $tahun,
            ['komoditas_id', 'provinsi_id', 'kabupaten_id'],
            $provinsiId,
            $kabupatenId,
            null,
            ['provinsi', 'kabupaten']
        );


        // ========================================================
        // TARGET
        //
        // Tahun 2025:
        // target = realisasi
        //
        // Tahun selain 2025:
        // target = data tabel targets
        // ========================================================

        if ($tahun == 2025) {

            // Tidak perlu mengambil data dari tabel Target
            $targets = $realisasiTable->pluck(
                'total_realisasi',
                'komoditas_id'
            );

            $provinsiTargets = $provinsiRows->keyBy(
                fn($item) =>
                $item->komoditas_id . '-' . $item->provinsi_id
            );

            $kabupatenTargets = $kabupatenRows->keyBy(
                fn($item) =>
                $item->komoditas_id . '-' .
                    $item->provinsi_id . '-' .
                    $item->kabupaten_id
            );
        } else {

            // ====================================================
            // Tahun selain 2025 menggunakan tabel Target
            // ====================================================

            $targets = $this->sumTarget(
                $tahun,
                ['komoditas_id'],
                $provinsiId,
                $kabupatenId
            )->pluck(
                'total_target',
                'komoditas_id'
            );


            $provinsiTargets = $this->sumTarget(
                $tahun,
                ['komoditas_id', 'provinsi_id'],
                $provinsiId,
                $kabupatenId
            )->keyBy(
                fn($item) =>
                $item->komoditas_id . '-' . $item->provinsi_id
            );


            $kabupatenTargets = $this->sumTarget(
                $tahun,
                [
                    'komoditas_id',
                    'provinsi_id',
                    'kabupaten_id'
                ],
                $provinsiId,
                $kabupatenId
            )->keyBy(
                fn($item) =>
                $item->komoditas_id . '-' .
                    $item->provinsi_id . '-' .
                    $item->kabupaten_id
            );
        }


        // ========================================================
        // Bangun rows
        // ========================================================
        $rows = $realisasiTable->map(
            function ($item) use (
                $tahun,
                $targets,
                $provinsiRows,
                $provinsiTargets,
                $kabupatenRows,
                $kabupatenTargets
            ) {

                // =================================================
                // Target level KOMODITAS
                // =================================================
                if ($tahun == 2025) {

                    $target = $item->total_realisasi;
                } else {

                    $target = $targets[$item->komoditas_id] ?? 0;
                }


                // =================================================
                // Provinsi
                // =================================================
                $provinsi = $provinsiRows
                    ->where(
                        'komoditas_id',
                        $item->komoditas_id
                    )
                    ->map(
                        function ($p) use (
                            $tahun,
                            $provinsiTargets,
                            $kabupatenRows,
                            $kabupatenTargets
                        ) {

                            $key =
                                $p->komoditas_id . '-' .
                                $p->provinsi_id;


                            // =====================================
                            // Target provinsi
                            // =====================================
                            if ($tahun == 2025) {

                                $target = $p->total_realisasi;
                            } else {

                                $target =
                                    $provinsiTargets[$key]
                                    ->total_target
                                    ?? 0;
                            }


                            // =====================================
                            // Kabupaten
                            // =====================================
                            $kabupaten = $kabupatenRows
                                ->where(
                                    'komoditas_id',
                                    $p->komoditas_id
                                )
                                ->where(
                                    'provinsi_id',
                                    $p->provinsi_id
                                )
                                ->map(
                                    function ($k) use (
                                        $tahun,
                                        $kabupatenTargets
                                    ) {

                                        $key =
                                            $k->komoditas_id . '-' .
                                            $k->provinsi_id . '-' .
                                            $k->kabupaten_id;


                                        // =========================
                                        // Target kabupaten
                                        // =========================
                                        if ($tahun == 2025) {

                                            $target =
                                                $k->total_realisasi;
                                        } else {

                                            $target =
                                                $kabupatenTargets[$key]
                                                ->total_target
                                                ?? 0;
                                        }


                                        return [
                                            'kabupaten_id' => $k->kabupaten_id,
                                            'kabupaten'    => $k->kabupaten->nama,
                                            'target'       => $target,
                                            'realisasi'    => $k->total_realisasi,
                                            'progress'     => $this->calcProgress($k->total_realisasi, $target),
                                        ];
                                    }
                                )
                                ->values();


                            return [
                                'provinsi' =>
                                $p->provinsi->nama,

                                'target' =>
                                $target,

                                'realisasi' =>
                                $p->total_realisasi,

                                'progress' =>
                                $this->calcProgress(
                                    $p->total_realisasi,
                                    $target
                                ),

                                'kabupaten' =>
                                $kabupaten,
                            ];
                        }
                    )
                    ->values();


                // =================================================
                // Return data komoditas
                // =================================================
                return [
                    'komoditas_id' =>
                    $item->komoditas_id,

                    'komoditas' =>
                    $item->komoditas->nama,

                    'target' =>
                    $target,

                    'realisasi' =>
                    $item->total_realisasi,

                    'progress' =>
                    $this->calcProgress(
                        $item->total_realisasi,
                        $target
                    ),

                    'provinsi' =>
                    $provinsi,
                ];
            }
        );


        return [
            $rows,
            $realisasiTable,
            $targets
        ];
    }


    // ============================================================
    // Data untuk Summary Card Reguler
    // ============================================================
    private function buildSummary(
        string $tahun,
        $provinsiId,
        $kabupatenId
    ) {
        // ========================================================
        // 1. Ambil data target ABT sebagai sumber utama summary
        // ========================================================
        $summaryTargets = Target::select(
            'komoditas_id',
            DB::raw('SUM(target) as total_target')
        )
            ->where('tahun', $tahun)
            ->where('direktorat_id', '!=', 3)
            ->where('jenis_bantuan', 'Reguler')
            ->when($provinsiId, fn($q) => $q->where('provinsi_id', $provinsiId))
            ->when($kabupatenId, fn($q) => $q->where('kabupaten_id', $kabupatenId))
            ->whereHas(
                'komoditas',
                fn($q) =>
                $q->whereIn('nama', array_keys(self::ICON_MAP))
            )
            ->groupBy('komoditas_id')
            ->get()
            ->keyBy('komoditas_id');

        // ========================================================
        // 2. Ambil realisasi Reguler yang sudah diterima
        // ========================================================
        $summaryRealisasi = Realisasi::select(
            'komoditas_id',
            DB::raw('SUM(jumlah_output) as total_realisasi')
        )
            ->where('tahun', $tahun)
            ->where('jenis_bantuan', 'Reguler')
            ->where('direktorat_id', '!=', 3)
            ->when($provinsiId, fn($q) => $q->where('provinsi_id', $provinsiId))
            ->when($kabupatenId, fn($q) => $q->where('kabupaten_id', $kabupatenId))
            ->where('status', 'Bantuan Sudah Diterima')
            ->groupBy('komoditas_id')
            ->get()
            ->keyBy('komoditas_id');

        // ========================================================
        // 3. Gabungkan target dan realisasi
        // ========================================================
        // Tahun 2025 menggunakan realisasi sebagai sumber daftar komoditas.
        // Tahun lainnya menggunakan target.
        $summaryData = ($tahun == 2025)
            ? $summaryRealisasi
            : $summaryTargets;

        return $summaryData
            ->map(function ($item, $komoditasId) use (
                $summaryRealisasi,
                $tahun
            ) {
                $nama = $item->komoditas->nama;

                $realisasi = (float) (
                    $summaryRealisasi[$komoditasId]->total_realisasi ?? 0
                );

                // Tahun 2025: target = realisasi
                // Tahun lainnya: target = total target
                $target = ($tahun == 2025)
                    ? $realisasi
                    : (float) $item->total_target;

                $satuan = $nama === 'P2B' ? ' Kelompok' : ' Ha';
                return [
                    'name'      => $nama,
                    'icon'      => self::ICON_MAP[$nama] ?? 'default.svg',
                    'target'    => number_format($target, 2, ',', '.') . $satuan,
                    'realisasi' => number_format($realisasi, 2, ',', '.') . $satuan,
                    'progress'  => $this->calcProgress(
                        $realisasi,
                        $target,
                        roundUpToFull: false
                    ),
                ];
            })
            ->values();
    }

    // ============================================================
    // Data untuk Summary Card ABT
    // ============================================================

    private function buildSummaryABT(
        string $tahun,
        $provinsiId,
        $kabupatenId
    ) {
        // ========================================================
        // 1. Ambil data target ABT sebagai sumber utama summary
        // ========================================================
        $summaryTargets = Target::select(
            'komoditas_id',
            DB::raw('SUM(target) as total_target')
        )
            ->where('tahun', $tahun)
            ->where('jenis_bantuan', 'ABT')
            ->where('direktorat_id', '!=', 3)
            ->when($provinsiId, fn($q) => $q->where('provinsi_id', $provinsiId))
            ->when($kabupatenId, fn($q) => $q->where('kabupaten_id', $kabupatenId))
            ->whereHas(
                'komoditas',
                fn($q) =>
                $q->whereIn('nama', array_keys(self::ICON_MAP))
            )
            ->groupBy('komoditas_id')
            ->get()
            ->keyBy('komoditas_id');

        // ========================================================
        // 2. Ambil realisasi ABT yang sudah diterima
        // ========================================================
        $summaryRealisasi = Realisasi::select(
            'komoditas_id',
            DB::raw('SUM(jumlah_output) as total_realisasi')
        )
            ->where('tahun', $tahun)
            ->where('jenis_bantuan', 'ABT')
            ->where('direktorat_id', '!=', 3)
            ->when($provinsiId, fn($q) => $q->where('provinsi_id', $provinsiId))
            ->when($kabupatenId, fn($q) => $q->where('kabupaten_id', $kabupatenId))
            ->where('status', 'Bantuan Sudah Diterima')
            ->groupBy('komoditas_id')
            ->get()
            ->keyBy('komoditas_id');

        // ========================================================
        // 3. Gabungkan target dan realisasi
        // ========================================================
        // Tahun 2025 menggunakan realisasi sebagai sumber daftar komoditas.
        // Tahun lainnya menggunakan target.
        $summaryData = ($tahun == 2025)
            ? $summaryRealisasi
            : $summaryTargets;

        return $summaryData
            ->map(function ($item, $komoditasId) use (
                $summaryRealisasi,
                $tahun
            ) {
                $nama = $item->komoditas->nama;

                $realisasi = (float) (
                    $summaryRealisasi[$komoditasId]->total_realisasi ?? 0
                );

                // Tahun 2025: target = realisasi
                // Tahun lainnya: target = total target
                $target = ($tahun == 2025)
                    ? $realisasi
                    : (float) $item->total_target;

                $satuan = ($nama === 'P2B') ? 'Kelompok' : (($nama === 'Anggur') ? 'M2' : 'Ha');

                return [
                    'name'      => $nama,
                    'icon'      => self::ICON_MAP[$nama] ?? 'default.svg',
                    'target'    => number_format($target, 2, ',', '.') . $satuan,
                    'realisasi' => number_format($realisasi, 2, ',', '.') . $satuan,
                    'progress'  => $this->calcProgress(
                        $realisasi,
                        $target,
                        roundUpToFull: false
                    ),
                ];
            })
            ->values();
    }



    // ============================================================
    // Data progress per provinsi untuk peta Indonesia
    // ============================================================
    private function buildMapData(
        string $tahun,
        $provinsiId,
        $komoditasId
    ) {

        // ========================================================
        // Ambil data realisasi per provinsi
        // ========================================================
        $mapRealisasi = $this->sumRealisasi(
            $tahun,
            ['provinsi_id'],
            $provinsiId,
            null,
            $komoditasId,
            ['provinsi']
        );


        // ========================================================
        // Tahun 2025
        // target = realisasi
        // ========================================================
        if ($tahun == 2025) {

            return $mapRealisasi->map(
                function ($item) {

                    $target =
                        $item->total_realisasi;

                    return [
                        'name' =>
                        $item->provinsi->nama,

                        'value' =>
                        $this->calcProgress(
                            $item->total_realisasi,
                            $target
                        ),
                    ];
                }
            );
        }


        // ========================================================
        // Tahun selain 2025
        // target dari tabel Target
        // ========================================================
        $mapTargets = $this->sumTarget(
            $tahun,
            ['provinsi_id'],
            $provinsiId,
            null,
            $komoditasId
        )->pluck(
            'total_target',
            'provinsi_id'
        );


        return $mapRealisasi->map(
            function ($item) use ($mapTargets) {

                $target =
                    $mapTargets[$item->provinsi_id]
                    ?? 0;

                return [
                    'name' =>
                    $item->provinsi->nama,

                    'value' =>
                    $this->calcProgress(
                        $item->total_realisasi,
                        $target
                    ),
                ];
            }
        );
    }
}
