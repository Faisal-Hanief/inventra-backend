@use('App\Support\Format', 'F')
@php
    $warna = ['habis' => 'bg-habis-bg text-habis', 'menipis' => 'bg-menipis-bg text-menipis', 'aman' => 'bg-aman-bg text-aman'];
    $jenisMutasi = [
        'masuk' => ['Barang masuk', 'bg-aman-bg text-aman'],
        'muat' => ['Dimuat ke mobil', 'bg-blue-50 text-biru'],
        'batal_muat' => ['Batal muat', 'bg-slate-100 text-redup'],
        'sisa_kembali' => ['Sisa kembali', 'bg-sky-50 text-langit'],
        'penyesuaian' => ['Penyesuaian', 'bg-menipis-bg text-menipis'],
    ];
    $satuan = $barang->satuan?->nama;
@endphp
<x-layouts.app :judul="$barang->nama" :subjudul="$barang->kode_barang . ($barang->merek ? ' · ' . $barang->merek : '')">
    <x-slot:aksi>
        <a href="{{ route('barang.label', ['id' => [$barang->id]]) }}" target="_blank" class="tombol-garis">Cetak label</a>
        <a href="{{ route('penyesuaian.index', ['barang' => $barang->id]) }}" class="tombol-garis">Sesuaikan stok</a>
        <a href="{{ route('mutasi.index', ['barang' => $barang->id]) }}" class="tombol-garis">Semua riwayat</a>
        <a href="{{ route('barang.edit', $barang) }}" class="tombol-utama">Ubah</a>
    </x-slot:aksi>

    <section class="grid gap-6 lg:grid-cols-3">
        <div class="gradien relative overflow-hidden rounded-2xl p-6 text-white shadow-lg shadow-biru/20">
            <div class="absolute -right-10 -bottom-12 size-40 rounded-full bg-white/10"></div>
            <p class="text-sm text-white/75">Stok sekarang</p>
            <p class="mt-1 text-4xl font-extrabold">{{ F::angka($barang->stok) }} <span class="text-lg font-semibold text-white/80">{{ $satuan }}</span></p>
            <div class="mt-4 flex flex-wrap gap-2">
                @if ($barang->is_active)
                    <span class="lencana {{ $warna[$barang->status_stok] }}">{{ ucfirst($barang->status_stok) }}</span>
                @else
                    <span class="lencana bg-white/20 text-white">Nonaktif</span>
                @endif
                <span class="lencana bg-white/15 text-white">Minimum {{ F::angka($barang->stok_minimum) }} {{ $satuan }}</span>
            </div>
        </div>

        <div class="kartu p-6 lg:col-span-2">
            <dl class="grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                <div><dt class="text-redup">Jenis</dt><dd class="font-semibold">{{ $barang->jenisBarang?->nama }}</dd></div>
                <div><dt class="text-redup">Ukuran</dt><dd class="font-semibold">{{ $barang->ukuran }}</dd></div>
                <div><dt class="text-redup">Merek</dt><dd class="font-semibold">{{ $barang->merek ?: '-' }}</dd></div>
                <div><dt class="text-redup">Satuan stok</dt><dd class="font-semibold">{{ $satuan }}</dd></div>
                <div>
                    <dt class="text-redup">{{ $barang->harga_per_kg ? 'Harga jual per kg (patokan)' : 'Harga jual (patokan)' }}</dt>
                    <dd class="font-semibold">{{ $barang->harga_jual ? F::rupiah($barang->harga_jual) : '-' }}</dd>
                </div>
                <div><dt class="text-redup">Cara jual</dt><dd class="font-semibold">{{ $barang->harga_per_kg ? 'Per bal, ditimbang' : 'Per ' . $satuan }}</dd></div>
            </dl>
        </div>
    </section>

    <section class="kartu overflow-hidden">
        <div class="px-6 pt-6 pb-4">
            <h2 class="font-bold">Riwayat stok</h2>
            <p class="text-sm text-redup">50 perubahan terakhir</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                    <tr><th class="px-6 py-3 font-semibold">Waktu</th><th class="px-3 py-3 font-semibold">Jenis</th><th class="px-3 py-3 text-right font-semibold">Perubahan</th><th class="px-3 py-3 text-right font-semibold">Stok</th><th class="px-3 py-3 font-semibold">Keterangan</th><th class="px-6 py-3 font-semibold">Oleh</th></tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @forelse ($riwayat as $m)
                        @php [$label, $kelas] = $jenisMutasi[$m->jenis] ?? [$m->jenis, 'bg-slate-100 text-redup']; $ubah = (float) $m->stok_sesudah - (float) $m->stok_sebelum; @endphp
                        <tr>
                            <td class="px-6 py-3 whitespace-nowrap text-redup">{{ $m->created_at?->locale('id')->translatedFormat('j M Y, H:i') }}</td>
                            <td class="px-3 py-3"><span class="lencana {{ $kelas }}">{{ $label }}</span></td>
                            <td @class(['px-3 py-3 text-right font-semibold whitespace-nowrap', 'text-aman' => $ubah > 0, 'text-habis' => $ubah < 0])>{{ $ubah > 0 ? '+' : '' }}{{ F::angka($ubah) }}</td>
                            <td class="px-3 py-3 text-right whitespace-nowrap text-redup">{{ F::angka($m->stok_sebelum) }} → <b class="text-teks">{{ F::angka($m->stok_sesudah) }}</b></td>
                            <td class="px-3 py-3">{{ $m->keterangan ?: '-' }}</td>
                            <td class="px-6 py-3 text-redup">{{ $m->user?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-redup">Belum ada perubahan stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
