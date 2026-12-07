{{--
    Form rating & komentar. Diakses lewat URL bertoken (rating_token), bukan
    ID transaksi biasa - lihat catatan keamanan lengkap di RatingController
    soal kenapa ini penting (perbaikan temuan F11 pada laporan audit).

    Setiap item (sparepart / jasa servis) dinilai sendiri-sendiri. Nilai per
    item inilah yang dipakai KNN sebagai isi vektor rating transaksi.
--}}
<x-storefront-layout title="Beri Rating">
    @php($awal = collect(old('rating_item', []))->map(fn ($v) => (int) $v))
    <div class="mx-auto max-w-lg">
        <div class="kartu p-5 sm:p-6">
            <h1 class="text-lg font-semibold text-slate-900">Bagaimana pengalaman belanja Anda?</h1>
            <p class="mt-1 text-sm text-slate-500">Transaksi {{ $transaksi->kode_transaksi }} &middot; beri bintang untuk setiap item.</p>

            <form method="POST" action="{{ route('rating.store', $transaksi->rating_token) }}" class="mt-5"
                x-data="{ rating: {{ Js::from($transaksi->detailTransaksi->mapWithKeys(fn ($d) => [$d->id => $awal[$d->id] ?? 0])) }}, hover: {} }">
                @csrf

                <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                    @foreach ($transaksi->detailTransaksi as $detail)
                        @php($model = $detail->servis ?? $detail->produk)
                        <li class="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-center gap-3">
                                <img src="{{ $model?->gambar_url ?? asset('images/produk-default.svg') }}" alt="" class="h-10 w-10 shrink-0 rounded-md object-contain">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium leading-tight text-slate-900">{{ $detail->nama_item }}</p>
                                    <p class="text-xs text-slate-500">{{ $detail->servis_id ? 'Jasa servis' : 'Sparepart' }} &middot; {{ $detail->jumlah }} &times;</p>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-0.5" role="radiogroup" aria-label="Rating {{ $detail->nama_item }}">
                                @for ($i = 1; $i <= 5; $i++)
                                    <button type="button" class="p-0.5" aria-label="{{ $i }} bintang"
                                        @click="rating[{{ $detail->id }}] = {{ $i }}" @mouseenter="hover[{{ $detail->id }}] = {{ $i }}" @mouseleave="hover[{{ $detail->id }}] = 0">
                                        <x-icon.star solid class="h-7 w-7 text-slate-200 transition"
                                            x-bind:style="(hover[{{ $detail->id }}] || rating[{{ $detail->id }}]) >= {{ $i }} ? 'color: #fbbf24' : ''" />
                                    </button>
                                @endfor
                                <input type="hidden" name="rating_item[{{ $detail->id }}]" x-bind:value="rating[{{ $detail->id }}] || ''">
                            </div>
                        </li>
                    @endforeach
                </ul>
                <x-input-error :messages="array_merge($errors->get('rating_item'), $errors->get('rating_item.*') ? ['Beri bintang untuk setiap item.'] : [])" class="mt-2" />

                <div class="mt-5">
                    <x-input-label for="komen" value="Komentar (opsional)" />
                    <textarea id="komen" name="komen" rows="3"
                        class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                        placeholder="Ceritakan pengalaman belanja Anda...">{{ old('komen') }}</textarea>
                    <x-input-error :messages="$errors->get('komen')" class="mt-2" />
                </div>

                <x-primary-button type="submit" class="mt-5 w-full justify-center" x-bind:disabled="Object.values(rating).some(r => ! r)">
                    Kirim Rating
                </x-primary-button>
            </form>
        </div>
    </div>
</x-storefront-layout>
