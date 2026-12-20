@use('App\Support\Format', 'F')
@php
    $namaFoto = ['surat_jalan' => 'Surat jalan', 'tanda_terima_ekspedisi' => 'Tanda terima ekspedisi', 'barang' => 'Barang', 'lainnya' => 'Lainnya'];
    $baris = fn ($label, $isi) => $isi ? [$label, $isi] : null;
@endphp
<x-layouts.app :judul="$bm->no_masuk ?? 'Barang masuk #' . $bm->id" :subjudul="F::tanggal($bm->tanggal_terima, true) . ' · ' . ($bm->distributor?->nama ?? 'Distributor belum dipilih')">
    <x-slot:aksi>
        <a href="{{ route('barang-masuk.index') }}" class="tombol-garis">Kembali</a>
    </x-slot:aksi>

    @if ($bm->ada_selisih)
        <div class="flex items-start gap-3 rounded-2xl border border-menipis/20 bg-menipis-bg px-5 py-4 text-sm text-menipis">
            <x-ikon nama="peringatan" class="mt-0.5" />
            <div><p class="font-semibold">Ada selisih antara surat jalan dan barang yang diterima.</p><p>Stok hanya bertambah sesuai jumlah yang benar-benar diterima. Hubungi distributor bila perlu.</p></div>
        </div>
    @endif

    <section class="grid gap-6 lg:grid-cols-3">
        <div class="kartu p-6">
            <h2 class="font-bold">Dokumen</h2>
            <dl class="mt-4 space-y-3 text-sm">
                @foreach (array_filter([
                    $baris('No. surat jalan', $bm->no_dokumen),
                    $baris('Distributor', $bm->distributor?->nama),
                    $baris('Asal pengiriman', $bm->asal_pengiriman),
                    $baris('Tanggal terima', F::tanggal($bm->tanggal_terima)),
                ]) as [$l, $v])
                    <div class="flex justify-between gap-4"><dt class="text-redup">{{ $l }}</dt><dd class="text-right font-semibold">{{ $v }}</dd></div>
                @endforeach
            </dl>
        </div>
        <div class="kartu p-6">
            <h2 class="font-bold">Pengantar & penerima</h2>
            <dl class="mt-4 space-y-3 text-sm">
                @foreach (array_filter([
                    $baris('Pengantar / sopir', $bm->nama_pengantar),
                    $baris('Penerima di gudang', $bm->nama_penerima),
                    $baris('Dicatat oleh akun', $bm->penerima?->name),
                    $baris('Ekspedisi', $bm->nama_ekspedisi),
                    $baris('No. tanda terima', $bm->no_tanda_terima),
                    $baris('No. kendaraan', $bm->no_kendaraan),
                ]) as [$l, $v])
                    <div class="flex justify-between gap-4"><dt class="text-redup">{{ $l }}</dt><dd class="text-right font-semibold">{{ $v }}</dd></div>
                @endforeach
            </dl>
        </div>
        <div class="kartu p-6">
            <h2 class="font-bold">Catatan</h2>
            <p class="mt-4 text-sm {{ $bm->catatan ? '' : 'text-redup' }}">{{ $bm->catatan ?: 'Tidak ada catatan.' }}</p>
            @if ($bm->ai_scan_id)
                <p class="mt-4 inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-biru">Diisi dengan bantuan Scan AI</p>
            @endif
        </div>
    </section>

    <section class="kartu overflow-hidden">
        <div class="px-6 pt-6 pb-4"><h2 class="font-bold">Barang diterima</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                    <tr><th class="px-6 py-3 font-semibold">Barang</th><th class="px-3 py-3 text-right font-semibold">Di surat jalan</th><th class="px-3 py-3 text-right font-semibold">Diterima</th><th class="px-3 py-3 text-right font-semibold">Selisih</th><th class="px-6 py-3 font-semibold">Info kemasan</th></tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @foreach ($bm->detail as $d)
                        @php $sat = $d->barang?->satuan?->nama; @endphp
                        <tr>
                            <td class="px-6 py-3"><a href="{{ route('barang.show', $d->barang_id) }}" class="font-semibold hover:text-biru">{{ $d->barang?->nama }}</a><p class="text-xs text-redup">{{ $d->barang?->kode_barang }}</p></td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">{{ F::angka($d->jumlah_dokumen) }} {{ $sat }}</td>
                            <td class="px-3 py-3 text-right font-semibold whitespace-nowrap">{{ F::angka($d->jumlah_diterima) }} {{ $sat }}</td>
                            <td @class(['px-3 py-3 text-right font-semibold whitespace-nowrap', 'text-menipis' => (float) $d->selisih != 0, 'text-redup' => (float) $d->selisih == 0])>{{ (float) $d->selisih == 0 ? '-' : F::angka($d->selisih) }}</td>
                            <td class="px-6 py-3 text-xs text-redup">
                                {{ collect([
                                    $d->jumlah_kemasan ? F::angka($d->jumlah_kemasan) . ' ' . ($d->satuan_kemasan ?? 'kemasan') : null,
                                    $d->berat_kg ? F::angka($d->berat_kg) . ' kg' : null,
                                ])->filter()->join(' · ') ?: '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="kartu p-6">
        <h2 class="font-bold">Foto dokumentasi</h2>
        @if ($bm->foto->isEmpty())
            <p class="mt-4 rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-redup">Tidak ada foto.</p>
        @else
            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($bm->foto as $f)
                    <a href="{{ Storage::url($f->path) }}" target="_blank" class="group block overflow-hidden rounded-xl border border-garis">
                        <img src="{{ Storage::url($f->path) }}" alt="{{ $namaFoto[$f->jenis] ?? $f->jenis }}" class="aspect-square w-full object-cover transition group-hover:scale-105" loading="lazy">
                        <p class="border-t border-garis px-3 py-2 text-xs font-semibold">{{ $namaFoto[$f->jenis] ?? $f->jenis }}</p>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.app>
