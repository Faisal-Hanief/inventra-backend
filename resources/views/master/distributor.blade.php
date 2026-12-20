@use('App\Support\Format', 'F')
<x-layouts.app judul="Distributor" subjudul="Pemasok barang untuk Mega Buwana">
    <section class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ $ubah ? route('distributor.update', $ubah) : route('distributor.store') }}" class="kartu h-fit space-y-4 p-6">
            @csrf
            @if ($ubah) @method('PUT') @endif
            <div class="flex items-center justify-between">
                <h2 class="font-bold">{{ $ubah ? 'Ubah distributor' : 'Tambah distributor' }}</h2>
                @if ($ubah)<a href="{{ route('distributor.index') }}" class="text-sm font-semibold text-redup hover:text-teks">Batal</a>@endif
            </div>
            <x-form.isian label="Nama distributor" name="nama" :nilai="$ubah?->nama" wajib maxlength="150" placeholder="mis. CV Mega Anugerah Plastik" />
            <x-form.isian label="Kota" name="kota" :nilai="$ubah?->kota" maxlength="100" placeholder="mis. Jakarta" />
            <x-form.isian label="No. telepon" name="no_telp" :nilai="$ubah?->no_telp" maxlength="30" />
            <x-form.isian label="Alamat" name="alamat" :nilai="$ubah?->alamat" maxlength="255" />
            @if ($ubah)
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="size-4 accent-biru" @checked(old('is_active', $ubah->is_active))>
                    Aktif (muncul di pilihan aplikasi)
                </label>
            @endif
            <button class="tombol-utama w-full">Simpan</button>
            <p class="text-xs text-redup">Distributor juga bisa ditambahkan dari aplikasi mobile saat mencatat barang masuk.</p>
        </form>

        <div class="kartu overflow-hidden lg:col-span-2">
            <form method="GET" class="flex items-center gap-3 border-b border-garis px-5 py-3">
                <input name="cari" value="{{ request('cari') }}" class="isian max-w-xs py-2" placeholder="Cari nama atau kota…">
                <button class="tombol-garis py-2">Cari</button>
                <p class="ml-auto text-sm text-redup">{{ $data->total() }} distributor</p>
            </form>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                        <tr><th class="px-5 py-3 font-semibold">Distributor</th><th class="px-3 py-3 font-semibold">Kontak</th><th class="px-3 py-3 text-right font-semibold">Barang masuk</th><th class="px-3 py-3 font-semibold">Status</th><th class="px-5 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @forelse ($data as $d)
                            <tr @class(['bg-blue-50/50' => $ubah?->id === $d->id])>
                                <td class="px-5 py-3"><p class="font-semibold">{{ $d->nama }}</p><p class="text-xs text-redup">{{ $d->kota ?: '-' }}</p></td>
                                <td class="px-3 py-3 text-xs"><p>{{ $d->no_telp ?: '-' }}</p><p class="text-redup">{{ $d->alamat }}</p></td>
                                <td class="px-3 py-3 text-right">
                                    <p>{{ $d->barang_masuk_count }}×</p>
                                    @if ($d->barang_masuk_max_tanggal_terima)<p class="text-xs text-redup">terakhir {{ F::tanggal($d->barang_masuk_max_tanggal_terima) }}</p>@endif
                                </td>
                                <td class="px-3 py-3">
                                    <span @class(['lencana', 'bg-aman-bg text-aman' => $d->is_active, 'bg-slate-100 text-redup' => ! $d->is_active])>{{ $d->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('distributor.index', [...request()->only('cari', 'page'), 'ubah' => $d->id]) }}" class="mr-3 text-sm font-semibold text-biru hover:underline">Ubah</a>
                                    @if ($d->barang_masuk_count === 0)
                                        <x-form.hapus :aksi="route('distributor.destroy', $d)" :pesan="'Hapus distributor ' . $d->nama . '?'" />
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-12 text-center text-redup">Belum ada distributor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($data->hasPages())
                <div class="border-t border-garis px-5 py-3">{{ $data->links() }}</div>
            @endif
        </div>
    </section>
</x-layouts.app>
