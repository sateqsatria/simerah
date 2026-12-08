<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonevController extends Controller
{
    /**
     * Status yang dihitung sebagai realisasi.
     */
    private const STATUS_REALISASI = 'Bantuan Sudah Diterima';

    public function index(Request $request)
    {
        // Validasi tahun lebih dulu, sebelum nilainya dipakai
        $request->validate([
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        // Tahun yang punya data target
        $tahunTarget = DB::table('targets')
            ->whereNotNull('tahun')
            ->pluck('tahun');

        // Daftar tahun dari tabel target dan realisasi (semua status)
        $tahunList = $tahunTarget
            ->merge(
                DB::table('realisasis')
                    ->whereNotNull('tahun')
                    ->pluck('tahun')
            )
            ->unique()
            ->sortDesc()
            ->values();

        // Tahun default: tahun terbaru yang punya target,
        // supaya kartu target tidak tampil kosong di tahun yang belum ada target
        $tahunDefault = $tahunTarget->max() ?? $tahunList->first() ?? now()->year;

        // Tahun yang dipilih
        $tahun = $request->input('tahun', $tahunDefault);

        /*
        |--------------------------------------------------------------------------
        | DATA DIREKTORAT
        |--------------------------------------------------------------------------
        */

        $dataDirektorat = $this->buatSection(
            tahun: $tahun,
            tabelReferensi: 'direktorats',
            kolomForeign: 'direktorat_id',
            kolomNama: 'nama'
        );

        /*
        |--------------------------------------------------------------------------
        | DATA KEGIATAN
        |--------------------------------------------------------------------------
        */

        $dataKegiatan = $this->buatSection(
            tahun: $tahun,
            tabelReferensi: 'kegiatans',
            kolomForeign: 'kegiatan_id',
            kolomNama: 'nama_rincian_output'
        );

        /*
        |--------------------------------------------------------------------------
        | DATA KOMODITAS
        |--------------------------------------------------------------------------
        */

        $dataKomoditas = $this->buatSection(
            tahun: $tahun,
            tabelReferensi: 'komoditas',
            kolomForeign: 'komoditas_id',
            kolomNama: 'nama'
        );

        $lastUpdatedData = DB::table('realisasis')->latest('updated_at')->first();

        return view('dashboard.monev', compact(
            'tahun',
            'tahunList',
            'dataDirektorat',
            'dataKegiatan',
            'dataKomoditas',
            'lastUpdatedData'
        ));
    }

    /**
     * Membuat data target dan realisasi untuk satu dimensi.
     */
    private function buatSection(
        $tahun,
        $tabelReferensi,
        $kolomForeign,
        $kolomNama
    ) {
        // Ambil agregasi target
        $dataTarget = $this->ambilAgregasi(
            tabel: 'targets',
            tahun: $tahun,
            tabelReferensi: $tabelReferensi,
            kolomForeign: $kolomForeign,
            kolomNama: $kolomNama,
            kolomJumlah: 'target',
            hanyaStatusRealisasi: false
        );

        // Ambil agregasi realisasi.
        // Hanya status "Bantuan Sudah Diterima" yang dijumlahkan,
        // tetapi baris berstatus lain tetap ikut terbaca (jumlahnya 0).
        $dataRealisasi = $this->ambilAgregasi(
            tabel: 'realisasis',
            tahun: $tahun,
            tabelReferensi: $tabelReferensi,
            kolomForeign: $kolomForeign,
            kolomNama: $kolomNama,
            kolomJumlah: 'jumlah_output',
            hanyaStatusRealisasi: true
        );

        /*
         * Gabungkan berdasarkan:
         * ID dimensi + ID satuan.
         *
         * Target menjadi dasar kartu. Realisasi hanya mengisi nilai
         * realisasi pada kartu yang sama, sehingga target tetap tampil
         * dengan nilai aslinya walaupun realisasi masih 0.
         */
        $gabungan = [];

        foreach ($dataTarget as $item) {
            $key = $item->dimensi_id . '-' . $item->satuan_id;

            $gabungan[$key] = (object) [
                'dimensi_id' => $item->dimensi_id,
                'nama_dimensi' => $item->nama_dimensi,
                'satuan_id' => $item->satuan_id,
                'nama_satuan' => $item->nama_satuan,
                'target' => (float) $item->jumlah,
                'realisasi' => 0,
            ];
        }

        foreach ($dataRealisasi as $item) {
            $key = $item->dimensi_id . '-' . $item->satuan_id;

            // Realisasi tanpa target tetap ditampilkan dengan target 0
            if (!isset($gabungan[$key])) {
                $gabungan[$key] = (object) [
                    'dimensi_id' => $item->dimensi_id,
                    'nama_dimensi' => $item->nama_dimensi,
                    'satuan_id' => $item->satuan_id,
                    'nama_satuan' => $item->nama_satuan,
                    'target' => 0,
                    'realisasi' => 0,
                ];
            }

            $gabungan[$key]->realisasi = (float) $item->jumlah;
        }

        /*
         * Kelompokkan berdasarkan dimensi.
         * Satu dimensi dapat memiliki beberapa satuan.
         */

        /*
 * Kelompokkan berdasarkan dimensi.
 * Satu dimensi dapat memiliki beberapa satuan.
 */
        return collect($gabungan)
            ->groupBy('dimensi_id')
            ->map(function ($details) use ($tahun) {
                $pertama = $details->first();

                return (object) [
                    'id' => $pertama->dimensi_id,
                    'nama' => $pertama->nama_dimensi,

                    'detail' => $details
                        ->map(function ($item) use ($tahun) {

                            // Khusus tahun 2025, target = realisasi
                            if ((int) $tahun === 2025) {
                                $item->target = $item->realisasi;
                            }

                            $persentase = $item->target > 0
                                ? ($item->realisasi / $item->target) * 100
                                : 0;

                            return (object) [
                                'satuan_id' => $item->satuan_id,
                                'nama_satuan' => $item->nama_satuan,
                                'target' => $item->target,
                                'realisasi' => $item->realisasi,
                                'selisih' => $item->target - $item->realisasi,
                                'persentase' => $persentase,
                            ];
                        })
                        ->values(),
                ];
            })
            ->sortBy('nama')
            ->values();
    }

    /**
     * Mengambil agregasi target atau realisasi.
     *
     * Jika $hanyaStatusRealisasi = true, hanya baris berstatus
     * "Bantuan Sudah Diterima" yang dijumlahkan. Baris berstatus lain
     * tidak dibuang, sehingga dimensinya tetap muncul dengan jumlah 0.
     */
    private function ambilAgregasi(
        $tabel,
        $tahun,
        $tabelReferensi,
        $kolomForeign,
        $kolomNama,
        $kolomJumlah,
        $hanyaStatusRealisasi = false
    ) {
        $query = DB::table($tabel . ' as x')
            // leftJoin agar baris target tidak hilang bila data referensinya kosong
            ->leftJoin(
                $tabelReferensi . ' as d',
                'd.id',
                '=',
                'x.' . $kolomForeign
            )
            // leftJoin agar baris tanpa satuan tidak hilang
            ->leftJoin(
                'satuans as s',
                's.id',
                '=',
                'x.satuan_id'
            )
            ->where('x.tahun', $tahun)
            ->whereNotNull('x.' . $kolomForeign)
            ->select([
                'x.' . $kolomForeign . ' as dimensi_id',
                'x.satuan_id',
            ])
            ->selectRaw(
                'COALESCE(d.' . $kolomNama . ", 'Tanpa Nama') as nama_dimensi"
            )
            ->selectRaw("COALESCE(s.nama, 'Tanpa Satuan') as nama_satuan");

        if ($hanyaStatusRealisasi) {
            $query->selectRaw(
                'COALESCE(SUM(CASE WHEN x.status = ? THEN x.' . $kolomJumlah . ' ELSE 0 END), 0) as jumlah',
                [self::STATUS_REALISASI]
            );
        } else {
            $query->selectRaw('COALESCE(SUM(x.' . $kolomJumlah . '), 0) as jumlah');
        }

        return $query
            ->groupBy(
                'x.' . $kolomForeign,
                'd.' . $kolomNama,
                'x.satuan_id',
                's.nama'
            )
            ->get();
    }
}
