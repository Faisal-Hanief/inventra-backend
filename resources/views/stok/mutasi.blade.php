@use('App\Support\Format', 'F')
@use('App\Http\Controllers\Web\StokController')
@php
    $warna = [
        'masuk' => 'bg-aman-bg text-aman', 'muat' => 'bg-blue-50 text-biru', 'batal_muat' => 'bg-slate-100 text-redup',
        'sisa_kembali' => 'bg-sky-50 text-langit', 'penyesuaian' => 'bg-menipis-bg text-menipis',
    ];
@endphp
<x-layouts.app judul="Riwayat mutasi" subjudul="Semua perubahan stok, dari yang terbaru">
    <form method="GET" class="kartu grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
        <label class="block lg:col-span-2">
            <span class="mb-1 block text-xs font-semibold text-redup">Barang</span>
            <select name="barang" class="isian">
                <option value="">Semua barang</option>
                @foreach ($barang as $b)
                    <option value="{{ $b->id }}" @selected(request('barang') == $b->id)>{{ $b->nama }}{{ $b->merek ? ' · ' . $b->merek : '' }} ({{ $b->kode_barang }})</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="mb-1 block text-xs font-semibold text-redup">Jenis barang</span>
            <select name="jenis_barang" class="isian">
                <option value="">Semua</option>
                @foreach ($jenisBarang as $j)
                    <option value="{{ $j->id }}" @selected(request('jenis_barang') == $j->id)>{{ $j->nama }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="mb-1 block text-xs font-semibold text-redup">Jenis perubahan</span>
            <select name="jenis" class="isian">
                <option value="">Semua</option>
                @foreach ($jenisMutasi as $k => $l)
                    <option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $l }}</option>
                @endforeach
            </select>
        </label>
        <div class="grid grid-cols-2 gap-2 sm:col-span-2 lg:col-span-2">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-redup">Dari</span>
                <input type="date" name="dari" value="{{ request('dari') }}" class="isian">
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-redup">Sampai</span>
                <input type="date" name="sampai" value="{{ request('sampai') }}" class="isian">
            </label>
        </div>
        <div class="flex items-center gap-3 lg:col-span-6">
            <button class="tombol-utama">Terapkan</button>
            @if (request()->hasAny(['barang', 'jenis_barang', 'jenis', 'dari', 'sampai']))
                <a href="{{ route('mutasi.index') }}" class="text-sm font-semibold text-redup hover:text-teks">Reset</a>
            @endif
            <p class="ml-auto text-sm text-redup">{{ $data->total() }} perubahan</p>
        </div>
    </form>

    <section class="kartu overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-3 py-3 font-semibold">Barang</th>
                        <th class="px-3 py-3 font-semibold">Jenis</th>
                        <th class="px-3 py-3 text-right font-semibold">Perubahan</th>
                        <th class="px-3 py-3 text-right font-semibold">Stok</th>
                        <th class="px-3 py-3 font-semibold">Keterangan</th>
                        <th class="px-5 py-3 font-semibold">Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @forelse ($data as $m)
                        @php $ubah = (float) $m->stok_sesudah - (float) $m->stok_sebelum; $ref = StokController::tautanReferensi($m); @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3 whitespace-nowrap text-redup">{{ $m->created_at?->locale('id')->translatedFormat('j M Y, H:i') }}</td>
                            <td class="px-3 py-3">
                                <a href="{{ route('barang.show', $m->barang_id) }}" class="font-semibold hover:text-biru">{{ $m->barang?->nama }}</a>
                                <p class="text-xs text-redup">{{ $m->barang?->kode_barang }}</p>
                            </td>
                            <td class="px-3 py-3"><span class="lencana {{ $warna[$m->jenis] ?? 'bg-slate-100 text-redup' }}">{{ $jenisMutasi[$m->jenis] ?? $m->jenis }}</span></td>
                            <td @class(['px-3 py-3 text-right font-semibold whitespace-nowrap', 'text-aman' => $ubah > 0, 'text-habis' => $ubah < 0])>{{ $ubah > 0 ? '+' : '' }}{{ F::angka($ubah) }} {{ $m->barang?->satuan?->nama }}</td>
                            <td class="px-3 py-3 text-right whitespace-nowrap text-redup">{{ F::angka($m->stok_sebelum) }} → <b class="text-teks">{{ F::angka($m->stok_sesudah) }}</b></td>
                            <td class="px-3 py-3">
                                {{ $m->keterangan ?: '-' }}
                                @if ($ref)<a href="{{ $ref[0] }}" class="mt-0.5 block text-xs font-semibold text-biru hover:underline">{{ $ref[1] }} →</a>@endif
                            </td>
                            <td class="px-5 py-3 text-redup">{{ $m->user?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-redup">Tidak ada perubahan stok yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($data->hasPages())
            <div class="border-t border-garis px-5 py-3">{{ $data->links() }}</div>
        @endif
    </section>
</x-layouts.app>
