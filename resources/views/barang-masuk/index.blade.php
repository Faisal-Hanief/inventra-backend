@use('App\Support\Format', 'F')
<x-layouts.app judul="Barang masuk" subjudul="Penerimaan barang dari distributor (dicatat petugas lewat aplikasi)">
    <form method="GET" class="kartu grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
        <label class="block lg:col-span-2">
            <span class="mb-1 block text-xs font-semibold text-redup">Cari</span>
            <input name="cari" value="{{ request('cari') }}" class="isian" placeholder="No. masuk, surat jalan, tanda terima…">
        </label>
        <label class="block">
            <span class="mb-1 block text-xs font-semibold text-redup">Distributor</span>
            <select name="distributor" class="isian">
                <option value="">Semua</option>
                @foreach ($distributor as $d)
                    <option value="{{ $d->id }}" @selected(request('distributor') == $d->id)>{{ $d->nama }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="mb-1 block text-xs font-semibold text-redup">Dari tanggal</span>
            <input type="date" name="dari" value="{{ request('dari') }}" class="isian">
        </label>
        <label class="block">
            <span class="mb-1 block text-xs font-semibold text-redup">Sampai tanggal</span>
            <input type="date" name="sampai" value="{{ request('sampai') }}" class="isian">
        </label>
        <div class="flex items-center gap-3">
            <button class="tombol-utama flex-1">Terapkan</button>
            @if (request()->hasAny(['cari', 'distributor', 'dari', 'sampai', 'selisih']))
                <a href="{{ route('barang-masuk.index') }}" class="text-sm font-semibold text-redup hover:text-teks">Reset</a>
            @endif
        </div>
        <label class="flex items-center gap-2 text-sm text-redup lg:col-span-6">
            <input type="checkbox" name="selisih" value="1" class="size-4 accent-biru" @checked(request()->boolean('selisih')) onchange="this.form.submit()">
            Hanya yang ada selisih (jumlah diterima berbeda dengan surat jalan)
        </label>
    </form>

    <section class="kartu overflow-hidden">
        <div class="border-b border-garis px-5 py-3 text-sm text-redup">{{ $data->total() }} penerimaan</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                    <tr>
                        <th class="px-5 py-3 font-semibold">No. masuk</th>
                        <th class="px-3 py-3 font-semibold">Tanggal</th>
                        <th class="px-3 py-3 font-semibold">Distributor</th>
                        <th class="px-3 py-3 font-semibold">Dokumen</th>
                        <th class="px-3 py-3 text-right font-semibold">Barang</th>
                        <th class="px-3 py-3 font-semibold">Pemeriksaan</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @forelse ($data as $m)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3 font-semibold whitespace-nowrap">{{ $m->no_masuk ?? '#' . $m->id }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-redup">{{ F::tanggal($m->tanggal_terima) }}</td>
                            <td class="px-3 py-3">{{ $m->distributor?->nama ?? '-' }}</td>
                            <td class="px-3 py-3 text-xs">
                                @if ($m->no_dokumen)<p>SJ {{ $m->no_dokumen }}</p>@endif
                                @if ($m->no_tanda_terima)<p class="text-redup">TT {{ $m->no_tanda_terima }}{{ $m->nama_ekspedisi ? ' · ' . $m->nama_ekspedisi : '' }}</p>@endif
                                @if (! $m->no_dokumen && ! $m->no_tanda_terima)<span class="text-redup">-</span>@endif
                            </td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">{{ $m->detail_count }} jenis</td>
                            <td class="px-3 py-3">
                                @if ($m->ada_selisih)
                                    <span class="lencana bg-menipis-bg text-menipis">Ada selisih</span>
                                @else
                                    <span class="lencana bg-aman-bg text-aman">Sesuai</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right"><a href="{{ route('barang-masuk.show', $m) }}" class="font-semibold text-biru hover:underline">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-redup">Belum ada barang masuk yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($data->hasPages())
            <div class="border-t border-garis px-5 py-3">{{ $data->links() }}</div>
        @endif
    </section>
</x-layouts.app>
