@use('App\Support\Format', 'F')
@php
    $maks = max(1, collect($grafik)->max('total'));
    $persen = $omzet['perubahan_persen'];
    $namaPeriode = $periode === 'tahunan' ? 'tahun ini' : 'bulan ini';
    $warnaStatus = [
        'habis' => 'bg-habis-bg text-habis',
        'menipis' => 'bg-menipis-bg text-menipis',
        'aman' => 'bg-aman-bg text-aman',
    ];
@endphp
<x-layouts.app judul="Dashboard" :subjudul="'Halo, ' . auth()->user()->name . ' · ' . F::tanggal(now(), true)">
    <x-slot:aksi>
        <div class="flex rounded-xl border border-garis bg-white p-1 text-sm font-semibold">
            @foreach (['bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'] as $kunci => $label)
                <a href="{{ route('dashboard', ['periode' => $kunci]) }}"
                    @class(['rounded-lg px-3 py-1.5 transition', 'gradien text-white' => $periode === $kunci, 'text-redup hover:text-teks' => $periode !== $kunci])>{{ $label }}</a>
            @endforeach
        </div>
    </x-slot:aksi>

    {{-- Kartu ringkasan --}}
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="gradien relative overflow-hidden rounded-2xl p-5 text-white shadow-lg shadow-biru/20">
            <div class="absolute -right-8 -bottom-10 size-32 rounded-full bg-white/10"></div>
            <p class="text-sm text-white/75">Omzet {{ $namaPeriode }}</p>
            <p class="mt-2 text-3xl font-extrabold">{{ F::rupiahSingkat($omzet['total']) }}</p>
            <p class="mt-3 flex items-center gap-1 text-xs text-white/85">
                @if ($persen === null)
                    Belum ada data periode lalu
                @else
                    <x-ikon :nama="$persen >= 0 ? 'naik' : 'turun'" class="size-4" />
                    {{ $persen >= 0 ? '+' : '' }}{{ F::angka($persen) }}% dari {{ $periode === 'tahunan' ? 'tahun' : 'bulan' }} lalu
                @endif
            </p>
        </div>

        <div class="kartu p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm text-redup">Cara bayar {{ $namaPeriode }}</p>
                <span class="grid size-9 place-items-center rounded-xl bg-blue-50 text-biru"><x-ikon nama="uang" /></span>
            </div>
            @php $totalBayar = max(1, $omzet['cash'] + $omzet['tempo']); @endphp
            <div class="mt-3 flex h-2.5 overflow-hidden rounded-full bg-slate-100">
                <div class="bg-aman" style="width: {{ $omzet['cash'] / $totalBayar * 100 }}%"></div>
                <div class="bg-menipis" style="width: {{ $omzet['tempo'] / $totalBayar * 100 }}%"></div>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
                <div><p class="flex items-center gap-1.5 text-xs text-redup"><span class="size-2 rounded-full bg-aman"></span>Cash</p><p class="font-bold">{{ F::rupiahSingkat($omzet['cash']) }}</p></div>
                <div><p class="flex items-center gap-1.5 text-xs text-redup"><span class="size-2 rounded-full bg-menipis"></span>Tempo</p><p class="font-bold">{{ F::rupiahSingkat($omzet['tempo']) }}</p></div>
            </div>
        </div>

        <div class="kartu p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm text-redup">Stok perlu perhatian</p>
                <span class="grid size-9 place-items-center rounded-xl bg-menipis-bg text-menipis"><x-ikon nama="peringatan" /></span>
            </div>
            <p class="mt-2 text-3xl font-extrabold">{{ $stokHabis + $stokMenipis }}<span class="text-base font-semibold text-redup"> / {{ $jumlahBarang }} barang</span></p>
            <div class="mt-3 flex gap-2">
                <span class="lencana bg-habis-bg text-habis">{{ $stokHabis }} habis</span>
                <span class="lencana bg-menipis-bg text-menipis">{{ $stokMenipis }} menipis</span>
            </div>
        </div>

        <div class="kartu p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm text-redup">Perjalanan aktif</p>
                <span class="grid size-9 place-items-center rounded-xl bg-sky-50 text-langit"><x-ikon nama="truk" /></span>
            </div>
            <p class="mt-2 text-3xl font-extrabold">{{ $perjalanan->count() }}</p>
            <p class="mt-3 text-xs text-redup">
                {{ $perjalanan->where('status', 'berjalan')->count() }} berjalan · {{ $perjalanan->where('status', 'persiapan')->count() }} persiapan
            </p>
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-3">
        {{-- Grafik omzet --}}
        <div class="kartu p-6 xl:col-span-2">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-bold">Grafik omzet</h2>
                    <p class="text-sm text-redup">{{ $periode === 'tahunan' ? '3 tahun terakhir' : '6 bulan terakhir' }}</p>
                </div>
            </div>
            <div class="mt-6 flex h-56 items-end gap-3 sm:gap-5">
                @foreach ($grafik as $i => $g)
                    @php $akhir = $loop->last; $tinggi = $g['total'] / $maks * 100; @endphp
                    <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2">
                        <span @class(['text-xs font-semibold', 'text-biru' => $akhir, 'text-redup opacity-0 transition group-hover:opacity-100' => ! $akhir])>
                            {{ F::rupiahSingkat($g['total']) }}
                        </span>
                        <div @class(['w-full max-w-14 rounded-t-lg transition', 'gradien' => $akhir, 'bg-blue-100 group-hover:bg-blue-200' => ! $akhir])
                            style="height: {{ max($tinggi, $g['total'] > 0 ? 3 : 1) }}%"></div>
                        <span @class(['text-xs', 'font-bold text-teks' => $akhir, 'text-redup' => ! $akhir])>{{ F::labelGrafik($g['label']) }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Barang terlaris --}}
        <div class="kartu p-6">
            <h2 class="font-bold">Barang terlaris</h2>
            <p class="text-sm text-redup">Berdasarkan omzet {{ $namaPeriode }}</p>
            <ol class="mt-5 space-y-4">
                @forelse ($terlaris as $t)
                    <li class="flex items-center gap-3">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-blue-50 text-sm font-bold text-biru">{{ $loop->iteration }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $t['nama'] }}</p>
                            <p class="text-xs text-redup">{{ F::angka($t['jumlah']) }} {{ $t['satuan'] }}</p>
                        </div>
                        <p class="text-sm font-bold">{{ F::rupiahSingkat($t['omzet']) }}</p>
                    </li>
                @empty
                    <li class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-redup">Belum ada penjualan {{ $namaPeriode }}.</li>
                @endforelse
            </ol>
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-3">
        {{-- Stok perlu perhatian --}}
        <div class="kartu overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between px-6 pt-6 pb-4">
                <div>
                    <h2 class="font-bold">Stok perlu perhatian</h2>
                    <p class="text-sm text-redup">Habis atau sudah di bawah stok minimum</p>
                </div>
                @if (Route::has('barang.index'))
                    <a href="{{ route('barang.index', ['status' => 'perlu']) }}" class="flex items-center text-sm font-semibold text-biru hover:underline">Lihat semua<x-ikon nama="kanan" class="size-4" /></a>
                @endif
            </div>
            @if ($stokPerlu->isEmpty())
                <div class="mx-6 mb-6 flex items-center gap-2 rounded-xl bg-aman-bg px-4 py-4 text-sm font-medium text-aman">
                    <x-ikon nama="centang" />Semua stok aman.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                            <tr><th class="px-6 py-3 font-semibold">Barang</th><th class="px-3 py-3 font-semibold">Stok</th><th class="px-3 py-3 font-semibold">Minimum</th><th class="px-6 py-3 font-semibold">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($stokPerlu as $b)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-6 py-3"><p class="font-semibold">{{ $b->nama }}</p><p class="text-xs text-redup">{{ $b->kode_barang }}</p></td>
                                    <td class="px-3 py-3 font-semibold">{{ F::angka($b->stok) }} {{ $b->satuan?->nama }}</td>
                                    <td class="px-3 py-3 text-redup">{{ F::angka($b->stok_minimum) }}</td>
                                    <td class="px-6 py-3"><span class="lencana {{ $warnaStatus[$b->status_stok] }}">{{ ucfirst($b->status_stok) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Perjalanan aktif --}}
        <div class="kartu p-6">
            <h2 class="font-bold">Perjalanan aktif</h2>
            <p class="text-sm text-redup">Persiapan dan sedang berjalan</p>
            <ul class="mt-5 space-y-3">
                @forelse ($perjalanan as $p)
                    <li class="flex items-center gap-3 rounded-xl border border-garis p-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-sky-50 text-langit"><x-ikon nama="truk" /></span>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('perjalanan.show', $p) }}" class="block truncate text-sm font-semibold hover:text-biru">{{ $p->rute?->nama ?: $p->rute?->kode }}</a>
                            <p class="text-xs text-redup">{{ F::tanggal($p->tanggal_berangkat ?? $p->tanggal_rencana) }} · {{ $p->muatan_count }} barang · {{ $p->penjualan_count }} nota</p>
                        </div>
                        <span @class(['lencana', 'bg-blue-50 text-biru' => $p->status === 'berjalan', 'bg-slate-100 text-redup' => $p->status !== 'berjalan'])>{{ ucfirst($p->status) }}</span>
                    </li>
                @empty
                    <li class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-redup">Tidak ada perjalanan aktif.</li>
                @endforelse
            </ul>
        </div>
    </section>

    {{-- Barang masuk terakhir --}}
    <section class="kartu overflow-hidden">
        <div class="px-6 pt-6 pb-4">
            <h2 class="font-bold">Barang masuk terakhir</h2>
            <p class="text-sm text-redup">5 penerimaan terbaru dari distributor</p>
        </div>
        @if ($barangMasuk->isEmpty())
            <p class="mx-6 mb-6 rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-redup">Belum ada barang masuk.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                        <tr><th class="px-6 py-3 font-semibold">No. masuk</th><th class="px-3 py-3 font-semibold">Tanggal</th><th class="px-3 py-3 font-semibold">Distributor</th><th class="px-3 py-3 font-semibold">Jenis barang</th><th class="px-6 py-3 font-semibold">Pemeriksaan</th></tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($barangMasuk as $m)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-3 font-semibold"><a href="{{ route('barang-masuk.show', $m) }}" class="hover:text-biru">{{ $m->no_masuk }}</a></td>
                                <td class="px-3 py-3 text-redup">{{ F::tanggal($m->tanggal_terima) }}</td>
                                <td class="px-3 py-3">{{ $m->distributor?->nama ?? '-' }}</td>
                                <td class="px-3 py-3">{{ $m->detail_count }}</td>
                                <td class="px-6 py-3">
                                    @if ($m->ada_selisih)
                                        <span class="lencana bg-menipis-bg text-menipis">Ada selisih</span>
                                    @else
                                        <span class="lencana bg-aman-bg text-aman">Sesuai</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.app>
