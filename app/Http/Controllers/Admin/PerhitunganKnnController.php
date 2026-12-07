<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Models\Servis;
use App\Services\RekomendasiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin\PerhitunganKnnController - menampilkan langkah perhitungan KNN untuk
 * satu item (produk atau jasa servis): vektor rating per item tiap transaksi,
 * jarak Euclidean, similarity, K tetangga, skor, dan hasil rekomendasinya.
 * Semua angka diambil dari RekomendasiService yang sama dengan rekomendasi
 * yang dilihat pelanggan, jadi halaman ini bukan simulasi terpisah.
 */
class PerhitunganKnnController extends Controller
{
    public function index(Request $request, RekomendasiService $rekomendasi): View
    {
        $pilihan = Produk::orderBy('nama')->get()->mapWithKeys(fn (Produk $p) => ['p:'.$p->id => $p->nama])
            ->merge(Servis::orderBy('nama')->get()->mapWithKeys(fn (Servis $s) => ['s:'.$s->id => $s->nama.' (jasa servis)']));

        $kunci = $request->string('item')->toString();
        if (! $pilihan->has($kunci)) {
            $kunci = (string) $pilihan->keys()->first();
        }

        return view('admin.knn.index', [
            'pilihan' => $pilihan,
            'kunci' => $kunci,
            'r' => $kunci !== '' ? $rekomendasi->rincianPerhitungan($kunci) : null,
        ]);
    }
}
