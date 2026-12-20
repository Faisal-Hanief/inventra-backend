<x-layouts.app judul="Jenis & satuan" subjudul="Pengelompokan barang dan satuan hitung stok">
    <section class="grid gap-6 xl:grid-cols-2">
        {{-- Jenis barang --}}
        <div class="space-y-4">
            <form method="POST" action="{{ $ubahJenis ? route('jenis.update', $ubahJenis) : route('jenis.store') }}" class="kartu space-y-4 p-6">
                @csrf
                @if ($ubahJenis) @method('PUT') @endif
                <div class="flex items-center justify-between">
                    <h2 class="font-bold">{{ $ubahJenis ? 'Ubah jenis barang' : 'Tambah jenis barang' }}</h2>
                    @if ($ubahJenis)<a href="{{ route('jenis.index') }}" class="text-sm font-semibold text-redup hover:text-teks">Batal</a>@endif
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2"><x-form.isian label="Nama jenis" name="nama" :nilai="$ubahJenis?->nama" wajib maxlength="100" placeholder="mis. Terpal" /></div>
                    <x-form.isian label="Awalan kode" name="kode_prefix" :nilai="$ubahJenis?->kode_prefix" wajib maxlength="10" placeholder="TRP" class="uppercase" />
                </div>
                <p class="text-xs text-redup">Awalan kode dipakai untuk kode barang & label QR, contoh TRP + 2x3 = <b>TRP-2X3</b>.</p>
                <button class="tombol-utama">Simpan jenis</button>
            </form>

            <div class="kartu overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                        <tr><th class="px-5 py-3 font-semibold">Jenis</th><th class="px-3 py-3 font-semibold">Awalan</th><th class="px-3 py-3 text-right font-semibold">Barang</th><th class="px-5 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @forelse ($jenis as $j)
                            <tr @class(['bg-blue-50/50' => $ubahJenis?->id === $j->id])>
                                <td class="px-5 py-3 font-semibold">{{ $j->nama }}</td>
                                <td class="px-3 py-3 font-mono text-xs">{{ $j->kode_prefix }}</td>
                                <td class="px-3 py-3 text-right">{{ $j->barang_count }}</td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('jenis.index', ['jenis' => $j->id]) }}" class="mr-3 text-sm font-semibold text-biru hover:underline">Ubah</a>
                                    @if ($j->barang_count === 0)<x-form.hapus :aksi="route('jenis.destroy', $j)" :pesan="'Hapus jenis ' . $j->nama . '?'" />@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-redup">Belum ada jenis barang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Satuan --}}
        <div class="space-y-4">
            <form method="POST" action="{{ $ubahSatuan ? route('satuan.update', $ubahSatuan) : route('satuan.store') }}" class="kartu space-y-4 p-6">
                @csrf
                @if ($ubahSatuan) @method('PUT') @endif
                <div class="flex items-center justify-between">
                    <h2 class="font-bold">{{ $ubahSatuan ? 'Ubah satuan' : 'Tambah satuan' }}</h2>
                    @if ($ubahSatuan)<a href="{{ route('jenis.index') }}" class="text-sm font-semibold text-redup hover:text-teks">Batal</a>@endif
                </div>
                <x-form.isian label="Nama satuan" name="nama" :nilai="$ubahSatuan?->nama" wajib maxlength="20" placeholder="mis. pcs, roll, bal" />
                <button class="tombol-utama">Simpan satuan</button>
            </form>

            <div class="kartu overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                        <tr><th class="px-5 py-3 font-semibold">Satuan</th><th class="px-3 py-3 text-right font-semibold">Barang</th><th class="px-5 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @forelse ($satuan as $s)
                            <tr @class(['bg-blue-50/50' => $ubahSatuan?->id === $s->id])>
                                <td class="px-5 py-3 font-semibold">{{ $s->nama }}</td>
                                <td class="px-3 py-3 text-right">{{ $s->barang_count }}</td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('jenis.index', ['satuan' => $s->id]) }}" class="mr-3 text-sm font-semibold text-biru hover:underline">Ubah</a>
                                    @if ($s->barang_count === 0)<x-form.hapus :aksi="route('satuan.destroy', $s)" :pesan="'Hapus satuan ' . $s->nama . '?'" />@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-10 text-center text-redup">Belum ada satuan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</x-layouts.app>
