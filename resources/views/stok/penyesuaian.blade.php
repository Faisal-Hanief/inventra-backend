@use('App\Support\Format', 'F')
<x-layouts.app judul="Penyesuaian stok" subjudul="Samakan stok di sistem dengan hasil hitung fisik di gudang">
    <section class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('penyesuaian.store') }}" class="kartu space-y-4 p-6" id="form-penyesuaian">
            @csrf
            <h2 class="font-bold">Penyesuaian baru</h2>

            @if ($errors->any())
                <div class="rounded-xl border border-habis/20 bg-habis-bg px-4 py-3 text-sm text-habis">{{ $errors->first() }}</div>
            @endif

            <label class="block">
                <span class="mb-1.5 block text-sm font-semibold">Barang *</span>
                <select name="barang_id" class="isian" required data-pilih-barang>
                    <option value="">Pilih barang</option>
                    @foreach ($barang as $b)
                        <option value="{{ $b->id }}" data-stok="{{ (float) $b->stok }}" data-satuan="{{ $b->satuan?->nama }}" data-desimal="{{ $b->satuan?->bolehDesimal() ? 1 : 0 }}"
                            @selected(old('barang_id', $pilih) == $b->id)>{{ $b->nama }}{{ $b->merek ? ' · ' . $b->merek : '' }} ({{ $b->kode_barang }})</option>
                    @endforeach
                </select>
            </label>

            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-xs text-redup">Stok di sistem</p>
                    <p class="mt-0.5 text-lg font-bold" data-stok-sistem>-</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-xs text-redup">Selisih</p>
                    <p class="mt-0.5 text-lg font-bold" data-selisih>-</p>
                </div>
            </div>

            <label class="block">
                <span class="mb-1.5 block text-sm font-semibold">Stok fisik (hasil hitung) *</span>
                <input type="number" name="stok_fisik" min="0" step="0.01" required value="{{ old('stok_fisik') }}" class="isian" data-stok-fisik>
            </label>

            <label class="block">
                <span class="mb-1.5 block text-sm font-semibold">Alasan *</span>
                <textarea name="alasan" rows="3" required minlength="5" maxlength="255" class="isian" placeholder="mis. Hasil stok opname akhir bulan, 1 rusak terkena air">{{ old('alasan') }}</textarea>
            </label>

            <button class="tombol-utama w-full">Simpan penyesuaian</button>
            <p class="text-xs text-redup">Perubahan tercatat di riwayat mutasi beserta alasan dan nama Anda.</p>
        </form>

        <div class="kartu overflow-hidden lg:col-span-2">
            <div class="px-6 pt-6 pb-4">
                <h2 class="font-bold">Penyesuaian sebelumnya</h2>
                <p class="text-sm text-redup">{{ $data->total() }} penyesuaian</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                        <tr><th class="px-6 py-3 font-semibold">Waktu</th><th class="px-3 py-3 font-semibold">Barang</th><th class="px-3 py-3 text-right font-semibold">Sistem → fisik</th><th class="px-3 py-3 text-right font-semibold">Selisih</th><th class="px-6 py-3 font-semibold">Alasan</th></tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @forelse ($data as $p)
                            @php $s = (float) $p->selisih; @endphp
                            <tr class="align-top">
                                <td class="px-6 py-3 whitespace-nowrap text-redup">{{ $p->created_at?->locale('id')->translatedFormat('j M Y, H:i') }}<p class="text-xs">{{ $p->pelaku?->name }}</p></td>
                                <td class="px-3 py-3"><a href="{{ route('barang.show', $p->barang_id) }}" class="font-semibold hover:text-biru">{{ $p->barang?->nama }}</a></td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">{{ F::angka($p->stok_sistem) }} → <b>{{ F::angka($p->stok_fisik) }}</b></td>
                                <td @class(['px-3 py-3 text-right font-semibold whitespace-nowrap', 'text-aman' => $s > 0, 'text-habis' => $s < 0, 'text-redup' => $s == 0])>{{ $s > 0 ? '+' : '' }}{{ $s == 0 ? '0' : F::angka($s) }}</td>
                                <td class="px-6 py-3">{{ $p->alasan }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-redup">Belum ada penyesuaian stok.</td></tr>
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
