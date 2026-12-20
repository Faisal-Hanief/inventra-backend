@use('App\Support\Format', 'F')
@php
    $sel = fn ($nilai, $tipe) => $nilai === null || $nilai === '' ? '-' : match ($tipe) {
        'rupiah' => F::rupiah($nilai),
        'angka' => F::angka($nilai),
        default => $nilai,
    };
    $param = ['jenis' => $lap['jenis'], 'dari' => $dari, 'sampai' => $sampai];
    $cepat = [
        'Bulan ini' => [now()->startOfMonth(), now()],
        'Bulan lalu' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
        '3 bulan' => [now()->subMonthsNoOverflow(2)->startOfMonth(), now()],
        'Tahun ini' => [now()->startOfYear(), now()],
    ];
@endphp
<x-layouts.app judul="Laporan" subjudul="Lihat di layar, lalu unduh sebagai PDF atau Excel">
    <x-slot:aksi>
        <a href="{{ route('laporan.pdf', $param) }}" target="_blank" class="tombol-garis">Unduh PDF</a>
        <a href="{{ route('laporan.excel', $param) }}" class="tombol-utama">Unduh Excel</a>
    </x-slot:aksi>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($jenisList as $k => $label)
            <a href="{{ route('laporan.index', ['jenis' => $k, 'dari' => $dari, 'sampai' => $sampai]) }}"
                @class([
                    'rounded-2xl border p-4 transition',
                    'border-transparent gradien text-white shadow-lg shadow-biru/20' => $lap['jenis'] === $k,
                    'border-garis bg-white hover:border-biru/40' => $lap['jenis'] !== $k,
                ])>
                <p class="font-bold">{{ ucfirst(\Illuminate\Support\Str::after($label, 'Laporan ')) }}</p>
                <p @class(['text-xs', 'text-white/75' => $lap['jenis'] === $k, 'text-redup' => $lap['jenis'] !== $k])>
                    {{ ['stok' => 'Posisi stok saat ini', 'penjualan' => 'Nota & omzet per barang', 'barang-masuk' => 'Penerimaan dari distributor', 'mutasi' => 'Stok awal, masuk, keluar, akhir'][$k] }}
                </p>
            </a>
        @endforeach
    </div>

    @if ($lap['jenis'] !== 'stok')
        <form method="GET" class="kartu flex flex-wrap items-end gap-3 p-4">
            <input type="hidden" name="jenis" value="{{ $lap['jenis'] }}">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-redup">Dari</span>
                <input type="date" name="dari" value="{{ $dari }}" class="isian">
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-redup">Sampai</span>
                <input type="date" name="sampai" value="{{ $sampai }}" class="isian">
            </label>
            <button class="tombol-utama">Tampilkan</button>
            <div class="flex flex-wrap gap-2 lg:ml-auto">
                @foreach ($cepat as $label => [$a, $b])
                    <a href="{{ route('laporan.index', ['jenis' => $lap['jenis'], 'dari' => $a->toDateString(), 'sampai' => $b->toDateString()]) }}"
                        @class(['rounded-full border px-3 py-1.5 text-xs font-semibold', 'border-biru bg-blue-50 text-biru' => $dari === $a->toDateString() && $sampai === $b->toDateString(), 'border-garis text-redup hover:text-teks' => ! ($dari === $a->toDateString() && $sampai === $b->toDateString())])>{{ $label }}</a>
                @endforeach
            </div>
        </form>
    @endif

    <section class="kartu p-6">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-lg font-bold">{{ $lap['judul'] }}</h2>
            <p class="text-sm text-redup">{{ $lap['periode'] }}</p>
        </div>
        <dl class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($lap['ringkasan'] as $label => $nilai)
                <div class="rounded-xl bg-slate-50 p-4"><dt class="text-xs text-redup">{{ $label }}</dt><dd class="mt-1 text-xl font-extrabold">{{ $nilai }}</dd></div>
            @endforeach
        </dl>
    </section>

    @foreach ($lap['tabel'] as $tabel)
        <section class="kartu overflow-hidden">
            <div class="flex items-baseline justify-between px-6 pt-6 pb-4">
                <h2 class="font-bold">{{ $tabel['judul'] }}</h2>
                <p class="text-sm text-redup">{{ count($tabel['baris']) }} baris</p>
            </div>
            <div class="max-h-[32rem] overflow-auto">
                <table class="w-full text-sm">
                    <thead class="sticky top-0 bg-slate-50 text-left text-xs text-redup uppercase">
                        <tr>
                            @foreach ($tabel['kolom'] as [$label, $tipe])
                                <th @class(['px-4 py-3 font-semibold whitespace-nowrap first:pl-6 last:pr-6', 'text-right' => $tipe !== 'teks'])>{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @forelse ($tabel['baris'] as $r)
                            <tr class="hover:bg-slate-50/60">
                                @foreach ($tabel['kolom'] as $k => [, $tipe])
                                    <td @class(['px-4 py-2.5 first:pl-6 last:pr-6', 'text-right whitespace-nowrap' => $tipe !== 'teks'])>{{ $sel($r[$k] ?? null, $tipe) }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($tabel['kolom']) }}" class="px-6 py-12 text-center text-redup">Tidak ada data pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach

    @if (! empty($lap['catatan']))
        <p class="text-xs text-redup">Catatan: {{ $lap['catatan'] }}</p>
    @endif
</x-layouts.app>
