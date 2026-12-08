<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Target;

class TargetController extends Controller
{
    public function sync(Request $request)
    {
        $validated = $request->validate([
            'updated_since' => 'nullable|date',
        ]);

        $query = Target::query();

        if (!empty($validated['updated_since'])) {
            $query->where(
                'updated_at',
                '>=',
                $validated['updated_since']
            );
        }

        $target = $query
            ->select([
                'id',
                'direktorat_id',
                'tahun',
                'kegiatan_id',
                'komoditas_id',
                'provinsi_id',
                'kabupaten_id',
                'satuan_id',
                'target',
                'jenis_bantuan',
                'created_at',
                'updated_at',
            ])
            ->orderBy('updated_at')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data berhasil diambil',
            'total' => $target->count(),
            'last_sync' => now()->toIso8601String(),
            'data' => $target,
        ], 200);
    }
}
