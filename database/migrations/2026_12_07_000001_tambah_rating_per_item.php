<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rating per item: pelanggan menilai setiap produk/jasa servis di transaksinya
 * (bintang 1-5), dan nilai inilah yang dipakai KNN sebagai isi vektor rating.
 *
 * Transaksi yang sudah dirating sebelum fitur ini ada hanya punya satu nilai
 * per transaksi, jadi nilai itu disalin ke setiap itemnya - persis seperti cara
 * KNN memperlakukannya selama ini, sehingga hasil rekomendasi lama tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_transaksi', function (Blueprint $table) {
            $table->unsignedTinyInteger('rating')->nullable()->after('harga_saat_beli');
        });

        DB::table('detail_transaksi')
            ->join('rating_komen', 'rating_komen.transaksi_id', '=', 'detail_transaksi.transaksi_id')
            ->update(['detail_transaksi.rating' => DB::raw('rating_komen.rating')]);
    }

    public function down(): void
    {
        Schema::table('detail_transaksi', function (Blueprint $table) {
            $table->dropColumn('rating');
        });
    }
};
