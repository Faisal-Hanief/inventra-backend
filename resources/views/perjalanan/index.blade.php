@use('App\Support\Format', 'F')
@php
    $tab = ['semua' => 'Semua', 'persiapan' => 'Persiapan', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'];
    $warna = ['persiapan' => 'bg-slate-100 text-redup', 'berjalan' => 'bg-blue-50 text-biru', 'selesai' => 'bg-aman-bg text-aman'];
@endphp
<x-layouts.app judul="Perjalanan" subjudul="Pengiriman barang ke toko langganan per rute">
    <div class="flex flex-wrap gap-2">
        @foreach ($tab as $kunci => $label)
            <a href="{{ route('perjalanan.index', [...request()->only('rute', 'dari', 'sampai'), 'status' => $kunci === 'semua' ? null : $kunci]) }}"
                @class([
                    'rounded-full border px-4 py-1.5 text-sm font-semibold transition',
                    'border-transparent gradien text-white' => $status === $kunci,
                    'border-garis bg-white text-redup hover:text-teks' => $status !== $kunci,
                ])>{{ $label }} <span class="opacity-70">{{ $kunci === 'semua' ? $hitung->sum() : ($hitung[$kunci] ?? 0) }}</span></a>
        @endforeach
    </div>

    <form method="GET" class="kartu grid gap-3 p-4 sm:grid-cols-4 sm:items-end">
        <input type="hidden" name="status" value="{{ $status === 'semua' ? '' : $status }}">
        <label class="block">
            <span class="mb-1 block text-xs font-semibold text-redup">Rute</span>
            <select name="rute" class="isian">
                <option value="">Semua rute</option>
                @foreach ($rute as $r)
                    <option value="{{ $r->id }}" @selected(request('rute') == $r->id)>{{ $r->kode }}{{ $r->nama && $r->nama !== $r->kode ? ' · ' . $r->nama : '' }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="mb-1 block text-xs font-semibold text-redup">Dari tanggal</span>
            <input type="date" name="dari" value="{{ request('dari') }}" class="isian">
        </label>
        <label class="block">
            <span class="mb-1 block text-xs font-semibold text-redup">Sampai tanggal</span>
            <input type="date" name="sampai" value="{{ request('sampai') }}" class="isian">
        </label>
        <div class="flex items-center gap-3">
            <button class="tombol-utama flex-1">Terapkan</button>
            @if (request()->hasAny(['rute', 'dari', 'sampai']))
                <a href="{{ route('perjalanan.index', ['status' => request('status')]) }}" class="text-sm font-semibold text-redup hover:text-teks">Reset</a>
            @endif
        </div>
    </form>

    <section class="kartu overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Rute</th>
                        <th class="px-3 py-3 font-semibold">Tanggal</th>
                        <th class="px-3 py-3 text-right font-semibold">Muatan</th>
                        <th class="px-3 py-3 text-right font-semibold">Nota</th>
                        <th class="px-3 py-3 text-right font-semibold">Penjualan</th>
                        <th class="px-3 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @forelse ($data as $p)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <p class="font-semibold">{{ $p->rute?->nama ?: $p->rute?->kode }}</p>
                                @if ($p->rute?->nama && $p->rute->nama !== $p->rute->kode)<p class="text-xs text-redup">{{ $p->rute->kode }}</p>@endif
                            </td>
                            <td class="px-3 py-3 text-xs whitespace-nowrap">
                                <p>{{ F::tanggal($p->tanggal_berangkat ?? $p->tanggal_rencana) }}</p>
                                @if ($p->tanggal_kembali)<p class="text-redup">Kembali {{ F::tanggal($p->tanggal_kembali) }}</p>@endif
                            </td>
                            <td class="px-3 py-3 text-right">{{ $p->muatan_count }} barang</td>
                            <td class="px-3 py-3 text-right">{{ $p->penjualan_count }}</td>
                            <td class="px-3 py-3 text-right font-semibold whitespace-nowrap">{{ F::rupiah($p->penjualan_sum_total ?? 0) }}</td>
                            <td class="px-3 py-3"><span class="lencana {{ $warna[$p->status] ?? '' }}">{{ ucfirst($p->status) }}</span></td>
                            <td class="px-5 py-3 text-right"><a href="{{ route('perjalanan.show', $p) }}" class="font-semibold text-biru hover:underline">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-redup">Belum ada perjalanan yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($data->hasPages())
            <div class="border-t border-garis px-5 py-3">{{ $data->links() }}</div>
        @endif
    </section>
</x-layouts.app>
