@use('App\Support\Format', 'F')
@php $baru = ! $barang->exists; @endphp
<x-layouts.app :judul="$baru ? 'Tambah barang' : 'Ubah barang'" :subjudul="$baru ? 'Kode barang dibuat otomatis dari jenis dan ukuran' : $barang->kode_barang . ' · ' . $barang->nama">
    <form method="POST" action="{{ $baru ? route('barang.store') : route('barang.update', $barang) }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @unless ($baru) @method('PUT') @endunless

        <div class="kartu space-y-5 p-6 lg:col-span-2">
            @if ($errors->any())
                <div class="rounded-xl border border-habis/20 bg-habis-bg px-4 py-3 text-sm text-habis">
                    <p class="font-semibold">Periksa lagi isian berikut:</p>
                    <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <h2 class="font-bold">Identitas barang</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Jenis barang *</span>
                    <select name="jenis_barang_id" class="isian" required>
                        <option value="">Pilih jenis</option>
                        @foreach ($jenis as $j)
                            <option value="{{ $j->id }}" @selected(old('jenis_barang_id', $barang->jenis_barang_id) == $j->id)>{{ $j->nama }} ({{ $j->kode_prefix }})</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Ukuran *</span>
                    <input name="ukuran" value="{{ old('ukuran', $barang->ukuran) }}" class="isian" required maxlength="50" placeholder="mis. 2x3, 4 mm, 100 m">
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Merek</span>
                    <input name="merek" value="{{ old('merek', $barang->merek) }}" class="isian" maxlength="100" placeholder="Kosongkan jika tidak ada">
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Satuan stok *</span>
                    <select name="satuan_id" class="isian" required data-satuan-stok>
                        <option value="">Pilih satuan</option>
                        @foreach ($satuan as $s)
                            <option value="{{ $s->id }}" data-desimal="{{ $s->bolehDesimal() ? 1 : 0 }}" @selected(old('satuan_id', $barang->satuan_id) == $s->id)>{{ $s->nama }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <h2 class="pt-2 font-bold">Harga & stok</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Harga jual (patokan)</span>
                    <div class="relative">
                        <span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-sm text-redup">Rp</span>
                        <input type="number" name="harga_jual" min="0" step="1" value="{{ old('harga_jual', $barang->harga_jual !== null ? (float) $barang->harga_jual : '') }}" class="isian pl-11">
                    </div>
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Stok minimum *</span>
                    <input type="number" name="stok_minimum" min="0" step="0.01" data-angka-stok required value="{{ old('stok_minimum', (float) ($barang->stok_minimum ?? 0)) }}" class="isian">
                    <span class="mt-1 block text-xs text-redup">Jika stok sampai angka ini, barang ditandai menipis.</span>
                </label>
                @if ($baru)
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold">Stok awal</span>
                        <input type="number" name="stok_awal" min="0" step="0.01" data-angka-stok value="{{ old('stok_awal', 0) }}" class="isian">
                        <span class="mt-1 block text-xs text-redup">Dicatat di riwayat sebagai penyesuaian stok awal.</span>
                    </label>
                @endif
            </div>

            <label class="flex items-start gap-3 rounded-xl border border-garis bg-slate-50 p-4">
                <input type="checkbox" name="harga_per_kg" value="1" class="mt-0.5 size-4 accent-biru" @checked(old('harga_per_kg', $barang->harga_per_kg))>
                <span>
                    <span class="block text-sm font-semibold">Dijual per bal, harga per kg</span>
                    <span class="block text-xs text-redup">Untuk PE, tambang 3–8 mm, dan polibag. Stok dihitung dalam bal, tiap bal ditimbang saat dijual, harga jual di atas = harga per kg.</span>
                </span>
            </label>

            @unless ($baru)
                <label class="flex items-start gap-3 rounded-xl border border-garis p-4">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="mt-0.5 size-4 accent-biru" @checked(old('is_active', $barang->is_active))>
                    <span>
                        <span class="block text-sm font-semibold">Barang aktif</span>
                        <span class="block text-xs text-redup">Matikan jika barang tidak dijual lagi. Riwayatnya tetap tersimpan.</span>
                    </span>
                </label>
            @endunless
        </div>

        <aside class="space-y-4">
            <div class="kartu p-6">
                <h2 class="font-bold">Ringkasan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-redup">Kode barang</dt><dd class="font-mono font-semibold">{{ $barang->kode_barang ?? 'otomatis' }}</dd></div>
                    @unless ($baru)
                        <div class="flex justify-between gap-3"><dt class="text-redup">Stok sekarang</dt><dd class="font-semibold">{{ F::angka($barang->stok) }} {{ $barang->satuan?->nama }}</dd></div>
                    @endunless
                </dl>
                @unless ($baru)
                    <p class="mt-4 rounded-xl bg-blue-50 p-3 text-xs text-navy">Stok tidak diubah dari sini. Gunakan <b>penyesuaian stok</b> agar perubahan tercatat beserta alasannya.</p>
                @endunless
            </div>
            <div class="flex gap-2">
                <a href="{{ $baru ? route('barang.index') : route('barang.show', $barang) }}" class="tombol-garis flex-1">Batal</a>
                <button class="tombol-utama flex-1">Simpan</button>
            </div>
        </aside>
    </form>
</x-layouts.app>
