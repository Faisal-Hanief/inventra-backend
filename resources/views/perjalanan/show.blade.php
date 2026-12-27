@use('App\Support\Format', 'F')
@php
    $warna = ['persiapan' => 'bg-slate-100 text-redup', 'berjalan' => 'bg-blue-50 text-biru', 'selesai' => 'bg-aman-bg text-aman'];
    $total = $pj->penjualan->sum('total');
    $cash = $pj->penjualan->where('metode_bayar', 'cash')->sum('total');
    $namaRute = $pj->rute?->nama ?: $pj->rute?->kode;
    $adaSelisih = $muatan->contains(fn ($m) => $m->selisih !== null && $m->selisih != 0);
@endphp
@push('kepala') @vite('resources/js/peta.js') @endpush
<x-layouts.app :judul="'Perjalanan ' . $namaRute" :subjudul="F::tanggal($pj->tanggal_berangkat ?? $pj->tanggal_rencana, true)">
    <x-slot:aksi>
        <span class="lencana {{ $warna[$pj->status] ?? '' }} px-3 py-1 text-sm">{{ ucfirst($pj->status) }}</span>
        <a href="{{ route('perjalanan.index') }}" class="tombol-garis">Kembali</a>
    </x-slot:aksi>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="gradien rounded-2xl p-5 text-white shadow-lg shadow-biru/20">
            <p class="text-sm text-white/75">Total penjualan</p>
            <p class="mt-1 text-2xl font-extrabold">{{ F::rupiah($total) }}</p>
            <p class="mt-2 text-xs text-white/80">{{ $pj->penjualan->count() }} nota</p>
        </div>
        <div class="kartu p-5">
            <p class="text-sm text-redup">Cash / tempo</p>
            <p class="mt-1 text-lg font-bold">{{ F::rupiahSingkat($cash) }} <span class="text-redup">/</span> {{ F::rupiahSingkat($total - $cash) }}</p>
        </div>
        <div class="kartu p-5">
            <p class="text-sm text-redup">Toko dikunjungi</p>
            <p class="mt-1 text-lg font-bold">{{ $sudahDikunjungi->count() }} <span class="text-sm font-semibold text-redup">dari {{ $toko->count() }} toko di rute</span></p>
        </div>
        <div class="kartu p-5">
            <p class="text-sm text-redup">Waktu</p>
            <p class="mt-1 text-sm"><span class="text-redup">Berangkat</span> <b>{{ $pj->tanggal_berangkat?->locale('id')->translatedFormat('j M, H:i') ?? '-' }}</b></p>
            <p class="text-sm"><span class="text-redup">Kembali</span> <b>{{ $pj->tanggal_kembali?->locale('id')->translatedFormat('j M, H:i') ?? '-' }}</b></p>
        </div>
    </section>

    @if ($pj->keterangan_selisih)
        <div class="flex items-start gap-3 rounded-2xl border border-menipis/20 bg-menipis-bg px-5 py-4 text-sm text-menipis">
            <x-ikon nama="peringatan" class="mt-0.5" />
            <div><p class="font-semibold">Keterangan selisih dari petugas</p><p>{{ $pj->keterangan_selisih }}</p></div>
        </div>
    @endif

    <section class="kartu overflow-hidden">
        <div class="px-6 pt-6 pb-4">
            <h2 class="font-bold">Muatan</h2>
            <p class="text-sm text-redup">Dimuat = pesanan + cadangan. Selisih = dimuat − terjual − sisa kembali.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                    <tr><th class="px-6 py-3 font-semibold">Barang</th><th class="px-3 py-3 text-right font-semibold">Pesanan</th><th class="px-3 py-3 text-right font-semibold">Cadangan</th><th class="px-3 py-3 text-right font-semibold">Dimuat</th><th class="px-3 py-3 text-right font-semibold">Terjual</th><th class="px-3 py-3 text-right font-semibold">Sisa kembali</th><th class="px-6 py-3 text-right font-semibold">Selisih</th></tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @forelse ($muatan as $m)
                        <tr>
                            <td class="px-6 py-3"><p class="font-semibold">{{ $m->barang?->nama }}</p><p class="text-xs text-redup">{{ $m->barang?->satuan?->nama }}</p></td>
                            <td class="px-3 py-3 text-right">{{ F::angka($m->pesanan) }}</td>
                            <td class="px-3 py-3 text-right">{{ F::angka($m->cadangan) }}</td>
                            <td class="px-3 py-3 text-right font-semibold">{{ F::angka($m->muat) }}</td>
                            <td class="px-3 py-3 text-right">{{ F::angka($m->terjual) }}</td>
                            <td class="px-3 py-3 text-right">{{ $m->sisa === null ? '-' : F::angka($m->sisa) }}</td>
                            <td @class(['px-6 py-3 text-right font-semibold', 'text-menipis' => $m->selisih, 'text-redup' => ! $m->selisih])>{{ $m->selisih ? F::angka($m->selisih) : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-12 text-center text-redup">Belum ada muatan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Peta rute perjalanan --}}
    @php
        $dataPeta = $toko->values()->map(fn ($t, $i) => [
            'id' => $t->id, 'no' => $i + 1, 'nama' => $t->nama_toko, 'daerah' => $t->daerah,
            'lat' => $t->latitude, 'lng' => $t->longitude, 'sudah' => $sudahDikunjungi->contains($t->id),
        ]);
        $belumLokasi = $toko->whereNull('latitude')->count();
    @endphp
    <section class="kartu overflow-hidden">
        <div class="flex flex-wrap items-end justify-between gap-3 px-6 pt-6 pb-4">
            <div>
                <h2 class="font-bold">Peta rute</h2>
                <p class="text-sm text-redup">Urutan pin = urutan kunjungan. Garis putus-putus menghubungkan toko, bukan jalur jalan.</p>
            </div>
            <p class="flex gap-4 text-xs text-redup">
                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-[#16a34a]"></span>Sudah dikunjungi</span>
                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-[#94a3b8]"></span>Belum dikunjungi</span>
            </p>
        </div>
        <div id="peta-rute" class="z-0 h-80 w-full border-t border-garis" data-toko="{{ json_encode($dataPeta) }}"></div>
        @if ($belumLokasi)
            <p class="border-t border-garis px-6 py-3 text-xs text-redup">{{ $belumLokasi }} toko belum punya lokasi, jadi tidak tampil di peta. Tandai di menu Rute &amp; toko.</p>
        @endif
    </section>

    <section class="grid gap-6 xl:grid-cols-3">
        <div class="kartu p-6 xl:col-span-2">
            <h2 class="font-bold">Nota penjualan</h2>
            <div class="mt-4 space-y-3">
                @forelse ($pj->penjualan as $n)
                    <details class="group rounded-xl border border-garis">
                        <summary class="flex cursor-pointer list-none items-center gap-3 p-4">
                            <span @class(['size-2.5 shrink-0 rounded-full', 'bg-aman' => $n->metode_bayar === 'cash', 'bg-habis' => $n->metode_bayar === 'tempo'])></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold">{{ $n->customer?->nama_toko ?? 'Toko tidak tercatat' }}</p>
                                <p class="text-xs text-redup">{{ $n->no_penjualan }} · {{ $n->customer?->daerah ?? '-' }} · {{ ucfirst($n->metode_bayar) }}</p>
                            </div>
                            <p class="font-bold whitespace-nowrap">{{ F::rupiah($n->total) }}</p>
                            <x-ikon nama="kanan" class="size-4 text-redup transition group-open:rotate-90" />
                        </summary>
                        <div class="border-t border-garis px-4 py-3">
                            <table class="w-full text-sm">
                                @foreach ($n->detail as $d)
                                    <tr class="align-top">
                                        <td class="py-1.5">
                                            <p class="font-medium">{{ $d->barang?->nama }}</p>
                                            @if ($d->rincian_berat)
                                                <p class="text-xs text-redup">{{ collect($d->rincian_berat)->map(fn ($b) => F::angka($b))->join(' + ') }} = {{ F::angka($d->berat_kg) }} kg</p>
                                            @endif
                                        </td>
                                        <td class="py-1.5 text-right whitespace-nowrap text-redup">
                                            {{ F::angka($d->jumlah) }} {{ $d->barang?->satuan?->nama }} × {{ F::rupiah($d->harga_satuan) }}{{ $d->rincian_berat ? '/kg' : '' }}
                                        </td>
                                        <td class="w-32 py-1.5 text-right font-semibold whitespace-nowrap">{{ F::rupiah($d->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </table>
                            @if ($n->catatan)<p class="mt-2 text-xs text-redup">Catatan: {{ $n->catatan }}</p>@endif
                            <div class="mt-3 flex gap-2 border-t border-garis pt-3">
                                <a href="{{ route('penjualan.nota', $n) }}" target="_blank" class="tombol-garis py-1.5 text-xs">Lihat nota PDF</a>
                                <a href="{{ route('penjualan.nota', [$n, 'unduh' => 1]) }}" class="tombol-garis py-1.5 text-xs">Unduh</a>
                            </div>
                        </div>
                    </details>
                @empty
                    <p class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-redup">Belum ada nota penjualan.</p>
                @endforelse
            </div>
            <p class="mt-4 flex gap-4 text-xs text-redup"><span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-aman"></span>Cash (nota putih)</span><span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-habis"></span>Tempo (nota merah)</span></p>
        </div>

        <div class="kartu p-6">
            <h2 class="font-bold">Toko di rute ini</h2>
            <ol class="mt-4 space-y-2">
                @forelse ($toko as $t)
                    @php $sudah = $sudahDikunjungi->contains($t->id); @endphp
                    <li class="flex items-center gap-3 text-sm">
                        <span @class(['grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold', 'bg-aman text-white' => $sudah, 'bg-slate-100 text-redup' => ! $sudah])>
                            @if ($sudah)<x-ikon nama="centang" class="size-4" />@else{{ $loop->iteration }}@endif
                        </span>
                        <div class="min-w-0"><p class="truncate font-semibold">{{ $t->nama_toko }}</p><p class="text-xs text-redup">{{ $t->daerah ?? '-' }}</p></div>
                    </li>
                @empty
                    <li class="text-sm text-redup">Belum ada toko di rute ini.</li>
                @endforelse
            </ol>
        </div>
    </section>
</x-layouts.app>
