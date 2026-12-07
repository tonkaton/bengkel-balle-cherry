{{--
    Langkah perhitungan K-Nearest Neighbor untuk satu item, memakai data rating
    per item yang tersimpan. Semua angka berasal dari RekomendasiService::rincianPerhitungan().
--}}
<x-admin-layout title="Perhitungan KNN">
    @php
        $angka = fn ($x, $d = 3) => number_format((float) $x, $d, ',', '.');
        $nama = fn (string $k) => $r['namaItem'][$k] ?? $k;
        $kode = fn (int $id) => $r['kodeTransaksi'][$id] ?? ('#'.$id);
        $kandidat = $r['kandidat'] ?? [];
        uasort($kandidat, fn ($a, $b) => $b['similarity'] <=> $a['similarity']);
        $urutTetangga = array_flip(array_keys($r['tetangga'] ?? []));
    @endphp

    <div class="space-y-6">
        {{-- Pilih item --}}
        <div class="kartu p-5">
            <form method="GET" action="{{ route('admin.knn.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <x-input-label for="item" value="Item target (produk atau jasa servis)" />
                    <select id="item" name="item" onchange="this.form.submit()"
                        class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        @foreach ($pilihan as $k => $label)
                            <option value="{{ $k }}" @selected($k === $kunci)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <x-primary-button type="submit" class="justify-center">Hitung</x-primary-button>
            </form>
            <p class="mt-3 text-xs leading-relaxed text-slate-500">
                Setiap transaksi berating adalah satu vektor rating per item (bintang 1-5 yang diberikan pelanggan untuk tiap item).
                Jarak Euclidean dihitung hanya pada item yang dimiliki kedua transaksi:
                <span class="font-medium text-slate-700">d = &radic;&Sigma;(r<sub>a,i</sub> &minus; r<sub>b,i</sub>)&sup2;</span>,
                similarity <span class="font-medium text-slate-700">= 1 / (1 + d)</span>, lalu diambil K = {{ $r['k'] ?? 3 }} transaksi tetangga terdekat.
            </p>
        </div>

        @if ($r)
            {{-- Ringkasan --}}
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ([
                    ['Transaksi berating', count($r['vektor'])],
                    ['Memuat item target', count($r['pemilik'])],
                    ['Kandidat tetangga', count($r['kandidat'])],
                    ['Metode hasil', $r['hasil']->first()['metode'] ?? '-'],
                ] as [$label, $nilai])
                    <div class="kartu p-4">
                        <p class="text-xs text-slate-500">{{ $label }}</p>
                        <p class="mt-1 text-xl font-semibold text-slate-900">
                            @if ($nilai === 'knn') K-Nearest Neighbor @elseif ($nilai === 'co_purchase') Co-purchase @else {{ $nilai }} @endif
                        </p>
                    </div>
                @endforeach
            </div>

            @if ($r['alasan'])
                <div class="kartu border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    KNN tidak dijalankan untuk {{ $nama($kunci) }}: {{ $r['alasan'] }}
                    {{ $r['hasil']->isNotEmpty() ? 'Rekomendasi di bawah memakai metode cadangan co-purchase (frekuensi dibeli bersama).' : 'Belum ada rekomendasi untuk item ini.' }}
                </div>
            @endif

            {{-- Langkah 1 --}}
            <section class="kartu overflow-hidden">
                <h2 class="border-b border-slate-200 px-5 py-3 text-sm font-semibold text-slate-900">Langkah 1 &middot; Transaksi berating yang memuat {{ $nama($kunci) }}</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr><th class="px-4 py-2">Transaksi</th><th class="px-4 py-2">Vektor rating per item</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($r['pemilik'] as $id)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-2 font-medium text-slate-900">{{ $kode($id) }}</td>
                                    <td class="px-4 py-2">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($r['vektor'][$id] as $k => $nilai)
                                                <span class="badge {{ $k === $kunci ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $nama($k) }}: {{ $nilai }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="px-4 py-6 text-center text-slate-400">Belum ada transaksi berating yang memuat item ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($kandidat)
                {{-- Langkah 2 --}}
                <section class="kartu overflow-hidden">
                    <h2 class="border-b border-slate-200 px-5 py-3 text-sm font-semibold text-slate-900">Langkah 2 &middot; Jarak Euclidean dan similarity transaksi lain (urut dari paling mirip)</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-2">Transaksi</th>
                                    <th class="px-4 py-2">Vektor rating</th>
                                    <th class="px-4 py-2">Pembanding terdekat</th>
                                    <th class="px-4 py-2">Perhitungan d</th>
                                    <th class="px-4 py-2 text-right">d</th>
                                    <th class="px-4 py-2 text-right">Similarity</th>
                                    <th class="px-4 py-2">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($kandidat as $id => $c)
                                    @php
                                        $va = $r['vektor'][$c['pembanding']];
                                        $vb = $r['vektor'][$id];
                                        $suku = collect(array_intersect_key($va, $vb))->map(fn ($nilai, $k) => '('.$nilai.' &minus; '.$vb[$k].')&sup2;')->implode(' + ');
                                        $tetangga = isset($urutTetangga[$id]);
                                    @endphp
                                    <tr class="{{ $tetangga ? 'bg-brand-50/60' : '' }}">
                                        <td class="whitespace-nowrap px-4 py-2 font-medium text-slate-900">{{ $kode($id) }}</td>
                                        <td class="min-w-[16rem] px-4 py-2 text-slate-700">
                                            {{ collect($vb)->map(fn ($nilai, $k) => $nama($k).': '.$nilai)->implode(', ') }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-2 text-slate-600">{{ $kode($c['pembanding']) }}</td>
                                        <td class="whitespace-nowrap px-4 py-2 text-slate-600">&radic;({!! $suku !!})</td>
                                        <td class="px-4 py-2 text-right tabular-nums">{{ $angka($c['jarak']) }}</td>
                                        <td class="px-4 py-2 text-right font-medium tabular-nums">{{ $angka($c['similarity']) }}</td>
                                        <td class="whitespace-nowrap px-4 py-2">
                                            @if ($tetangga)
                                                <span class="badge bg-brand-600 text-white">Tetangga #{{ $urutTetangga[$id] + 1 }}</span>
                                            @else
                                                <span class="text-xs text-slate-400">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
                        Transaksi tanpa item yang sama dengan transaksi pemilik tidak dibandingkan. Bila similarity sama, urutan mengikuti urutan transaksi.
                    </p>
                </section>
            @endif

            @if ($r['skorMentah'])
                {{-- Langkah 3 --}}
                <section class="kartu overflow-hidden">
                    <h2 class="border-b border-slate-200 px-5 py-3 text-sm font-semibold text-slate-900">Langkah 3 &middot; Skor item dari {{ count($r['tetangga']) }} tetangga terdekat</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr><th class="px-4 py-2">Item</th><th class="px-4 py-2">Jumlah similarity tetangga</th><th class="px-4 py-2 text-right">Skor mentah</th><th class="px-4 py-2 text-right">Skor (%)</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($r['skorMentah'] as $k => $skor)
                                    <tr>
                                        <td class="px-4 py-2 font-medium text-slate-900">{{ $nama($k) }}</td>
                                        <td class="px-4 py-2 text-slate-600">
                                            {{ collect($r['tetangga'])->filter(fn ($s, $id) => array_key_exists($k, $r['vektor'][$id]))->map(fn ($s) => $angka($s))->implode(' + ') }}
                                        </td>
                                        <td class="px-4 py-2 text-right tabular-nums">{{ $angka($skor) }}</td>
                                        <td class="px-4 py-2 text-right font-medium tabular-nums">{{ $angka($skor / $r['totalSkor'] * 100, 2) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-slate-50 text-sm">
                                <tr><td class="px-4 py-2 font-semibold" colspan="2">Total</td><td class="px-4 py-2 text-right font-semibold tabular-nums">{{ $angka($r['totalSkor']) }}</td><td class="px-4 py-2 text-right font-semibold">100%</td></tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            @endif

            {{-- Langkah 4 --}}
            <section class="kartu p-5">
                <h2 class="text-sm font-semibold text-slate-900">Langkah 4 &middot; Hasil rekomendasi untuk {{ $nama($kunci) }} (3 skor tertinggi)</h2>
                @if ($r['hasil']->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">Belum ada rekomendasi. Sistem tidak mengisi kekosongan ini dengan skor karangan.</p>
                @else
                    <ol class="mt-3 grid gap-3 sm:grid-cols-3">
                        @foreach ($r['hasil'] as $i => $h)
                            <li class="rounded-lg border border-slate-200 p-3">
                                <p class="text-xs text-slate-500">Peringkat {{ $i + 1 }}</p>
                                <p class="font-medium text-slate-900">{{ $h['item']->nama }} @if ($h['jenis'] === 'servis')<span class="badge bg-amber-50 text-amber-700">Servis</span>@endif</p>
                                <p class="mt-1 text-sm"><span class="font-semibold text-brand-700">{{ $angka($h['skor'], 2) }}%</span>
                                    <span class="text-slate-500">&middot; {{ $h['metode'] === 'knn' ? 'K-Nearest Neighbor' : 'Co-purchase' }}</span></p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @endif
    </div>
</x-admin-layout>
