<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Realisasi;

class RealisasiController extends Controller
{
    public function sync(Request $request)
    {
        $validated = $request->validate([
            'updated_since' => 'nullable|date',
        ]);

        $query = Realisasi::query()->where('status', 'Bantuan Sudah Diterima');

        if (!empty($validated['updated_since'])) {
            $query->where(
                'updated_at',
                '>=',
                $validated['updated_since']
            );
        }

        $realisasis = $query
            ->select([
                'id',
                'tahun',
                'kegiatan_id',
                'komoditas_id',
                'nama_kelompok',
                'provinsi_id',
                'kabupaten_id',
                'satuan_id',
                'jumlah_output',
                'anggaran',
                'jenis_bantuan',
                'status',
                'created_at',
                'updated_at',
            ])
            ->orderBy('updated_at')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data berhasil diambil',
            'total' => $realisasis->count(),
            'last_sync' => now()->toIso8601String(),
            'data' => $realisasis,
        ], 200);
    }
}
