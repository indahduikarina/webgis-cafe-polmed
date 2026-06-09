<?php

namespace App\Http\Controllers;

use App\Models\Cafe;
use Illuminate\Support\Facades\DB;

class CafeController extends Controller
{
    public function index()
    {
        return view('cafe');
    }

    public function getCafe()
{
    $cafes = DB::select("
        SELECT
            id,
            nama_kafe,
            kategori,
            rating,
            wifi,
            harga,
            parkir,
            jam_buka,
            jam_tutup,
            foto,
            kamar_mandi,
            alamat,
            jarak,
            latitude,
            longitude,
            ST_X(geom) as lng,
            ST_Y(geom) as lat
        FROM cafe
    ");

    return response()->json($cafes);
}
}