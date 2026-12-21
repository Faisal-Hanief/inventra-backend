@use('App\Support\Format', 'F')
@php
    $status = request('status', 'semua');
    $chip = [
        'semua' => ['Semua', $hitung['semua']],
        'aman' => ['Aman', $hitung['aman']],
        'menipis' => ['Menipis', $hitung['menipis']],
        'habis' => ['Habis', $hitung['habis']],
        'nonaktif' => ['Nonaktif', $hitung['nonaktif']],
    ];
    $warna = ['habis' => 'bg-habis-bg text-habis', 'menipis' => 'bg-menipis-bg text-menipis', 'aman' => 'bg-aman-bg text-aman'];
@endphp
<x-layouts.app judul="Data barang" subjudul="Daftar barang, stok, dan label QR">
    <x-slot:aksi>
        <a href="{{ route('barang.create') }}" class="tombol-utama"><span class="text-lg leading-none">+</span> Tambah barang</a>
    </x-slot:aksi>

    {{-- Filter --}}
    <form method="GET" class="kartu flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
        <input type="hidden" name="status" value="{{ $status === 'semua' ? '' : $status }}">
        <input name="cari" value="{{ request('cari') }}" placeholder="Ketik untuk mencari kode, ukuran, merek, jenis…" class="isian lg:max-w-sm"
            autocomplete="off" data-cari-langsung="{{ route('barang.data') }}">
        <select name="jenis" class="isian lg:max-w-56" onchange="this.form.submit()">
            <option value="">Semua jenis</option>
            @foreach ($jenis as $j)
                <option value="{{ $j->id }}" @selected(request('jenis') == $j->id)>{{ $j->nama }}</option>
            @endforeach
        </select>
        <button class="tombol-garis">Cari</button>
        @if (request()->hasAny(['cari', 'jenis', 'status']))
            <a href="{{ route('barang.index') }}" class="text-sm font-semibold text-redup hover:text-teks">Hapus filter</a>
        @endif
    </form>

    <div class="flex flex-wrap gap-2">
        @foreach ($chip as $kunci => [$label, $n])
            <a href="{{ route('barang.index', [...request()->only('cari', 'jenis'), 'status' => $kunci === 'semua' ? null : $kunci]) }}"
                @class([
                    'rounded-full border px-4 py-1.5 text-sm font-semibold transition',
                    'border-transparent gradien text-white' => $status === $kunci,
                    'border-garis bg-white text-redup hover:text-teks' => $status !== $kunci,
                ])>{{ $label }} <span class="opacity-70">{{ $n }}</span></a>
        @endforeach
    </div>

    {{-- Tabel --}}
    <form method="GET" action="{{ route('barang.label') }}" target="_blank" class="kartu overflow-hidden" id="form-label">
        <div class="flex flex-wrap items-center gap-3 border-b border-garis px-5 py-3">
            <p class="text-sm text-redup" data-info-cari>{{ $barang->total() }} barang</p>
            <div class="ml-auto flex items-center gap-2">
                <span class="hidden text-sm text-redup" data-jumlah-pilih></span>
                <button class="tombol-garis py-2" data-tombol-label disabled>Cetak label terpilih</button>
                <a href="{{ route('barang.label') }}" target="_blank" class="tombol-garis py-2">Cetak semua label</a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                    <tr>
                        <th class="w-10 py-3 pl-5"><input type="checkbox" class="size-4 accent-biru" data-pilih-semua aria-label="Pilih semua"></th>
                        <th class="px-3 py-3 font-semibold">Barang</th>
                        <th class="px-3 py-3 font-semibold">Kode</th>
                        <th class="px-3 py-3 text-right font-semibold">Stok</th>
                        <th class="px-3 py-3 text-right font-semibold">Minimum</th>
                        <th class="px-3 py-3 text-right font-semibold">Harga jual</th>
                        <th class="px-3 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis" data-baris-barang>
                    @forelse ($barang as $b)
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-3 pl-5"><input type="checkbox" name="id[]" value="{{ $b->id }}" class="size-4 accent-biru" data-pilih aria-label="Pilih {{ $b->nama }}"></td>
                            <td class="px-3 py-3">
                                <a href="{{ route('barang.show', $b) }}" class="font-semibold hover:text-biru">{{ $b->nama }}</a>
                                <p class="text-xs text-redup">{{ $b->merek ?: 'Tanpa merek' }}</p>
                            </td>
                            <td class="px-3 py-3 font-mono text-xs">{{ $b->kode_barang }}</td>
                            <td class="px-3 py-3 text-right font-semibold whitespace-nowrap">{{ F::angka($b->stok) }} {{ $b->satuan?->nama }}</td>
                            <td class="px-3 py-3 text-right text-redup">{{ F::angka($b->stok_minimum) }}</td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                {{ $b->harga_jual ? F::rupiah($b->harga_jual) : '-' }}
                                @if ($b->harga_per_kg)<span class="text-xs text-redup">/kg</span>@endif
                            </td>
                            <td class="px-3 py-3">
                                @if (! $b->is_active)
                                    <span class="lencana bg-slate-100 text-redup">Nonaktif</span>
                                @else
                                    <span class="lencana {{ $warna[$b->status_stok] }}">{{ ucfirst($b->status_stok) }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('barang.edit', $b) }}" class="text-sm font-semibold text-biru hover:underline">Ubah</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-12 text-center text-redup">Tidak ada barang yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($barang->hasPages())
            <div class="border-t border-garis px-5 py-3" data-paginasi>{{ $barang->links() }}</div>
        @endif
    </form>
</x-layouts.app>
