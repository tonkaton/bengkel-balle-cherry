<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi form rating & komentar yang diisi pelanggan setelah checkout.
 *
 * Catatan keamanan: siapa yang BOLEH mengisi rating untuk transaksi mana
 * sama sekali TIDAK diputuskan di sini. Itu tanggung jawab route model
 * binding pada kolom rating_token di routes/web.php (lihat komentar di
 * sana) - kalau token di URL tidak cocok dengan transaksi manapun, request
 * ini bahkan tidak akan pernah sampai ke controller. Form Request ini
 * murni soal bentuk datanya: setiap item wajib diberi rating 1-5, komentar boleh kosong.
 */
class RatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Rating diberikan per item (produk / jasa servis) di transaksi ini:
        // rating_item[{id detail_transaksi}] = 1-5. Setiap item wajib dinilai,
        // karena nilai inilah yang menjadi isi vektor rating pada KNN.
        $idDetail = $this->route('transaksi')->detailTransaksi()->pluck('id');

        return [
            'rating_item' => ['required', 'array', 'size:'.$idDetail->count()],
            'rating_item.*' => ['required', 'integer', 'min:1', 'max:5'],
            'komen' => ['nullable', 'string', 'max:1000'],
        ] + $idDetail->mapWithKeys(fn ($id) => ["rating_item.{$id}" => ['required', 'integer', 'min:1', 'max:5']])->all();
    }

    public function messages(): array
    {
        return [
            'rating_item.required' => 'Beri bintang untuk setiap item.',
            'rating_item.size' => 'Beri bintang untuk setiap item.',
            'rating_item.*.required' => 'Beri bintang untuk setiap item.',
        ];
    }
}
