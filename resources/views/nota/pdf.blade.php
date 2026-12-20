@use('App\Support\Format', 'F')
@php $tempo = $n->metode_bayar === 'tempo'; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota {{ $n->no_penjualan }}</title>
    <style>
        @page { margin: 12mm 11mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.5pt; color: #0f172a; }
        .kepala { width: 100%; border-bottom: 2px solid #1e3a8a; padding-bottom: 6px; }
        .kepala td { vertical-align: top; }
        .toko { font-size: 15pt; font-weight: bold; color: #1e3a8a; letter-spacing: 1px; }
        .sub { color: #64748b; font-size: 7.5pt; }
        .cap { display: inline-block; padding: 3px 9px; border-radius: 10px; font-weight: bold; font-size: 8pt; }
        .cash { background: #dcfce7; color: #15803d; }
        .tempo { background: #fee2e2; color: #b91c1c; }
        .info { width: 100%; margin: 10px 0; }
        .info td { padding: 1px 0; }
        .l { color: #64748b; width: 30%; }
        table.item { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.item th { text-align: left; font-size: 7.5pt; color: #64748b; border-bottom: 1px solid #cbd5e1; padding: 4px 3px; }
        table.item td { padding: 5px 3px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .k { text-align: right; white-space: nowrap; }
        .rinci { color: #64748b; font-size: 7pt; }
        .total td { font-weight: bold; font-size: 10.5pt; border-bottom: none; padding-top: 8px; }
        .kaki { margin-top: 14px; color: #64748b; font-size: 7pt; }
    </style>
</head>
<body>
    <table class="kepala">
        <tr>
            <td>
                <div class="toko">MEGA BUWANA</div>
                <div class="sub">Nota penjualan · salinan digital</div>
            </td>
            <td class="k"><span class="cap {{ $tempo ? 'tempo' : 'cash' }}">{{ $tempo ? 'TEMPO' : 'CASH' }}</span></td>
        </tr>
    </table>

    <table class="info">
        <tr><td class="l">No. nota</td><td><b>{{ $n->no_penjualan }}</b></td></tr>
        <tr><td class="l">Tanggal</td><td>{{ F::tanggal($n->tanggal, true) }}</td></tr>
        <tr><td class="l">Kepada</td><td><b>{{ $n->customer?->nama_toko ?? '-' }}</b>@if ($n->customer?->daerah)<br><span class="sub">{{ $n->customer->daerah }}</span>@endif</td></tr>
        <tr><td class="l">Rute</td><td>{{ $n->perjalanan?->rute?->nama ?: $n->perjalanan?->rute?->kode ?? '-' }}</td></tr>
    </table>

    <table class="item">
        <thead>
            <tr><th>Barang</th><th class="k">Jumlah</th><th class="k">Harga</th><th class="k">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach ($n->detail as $d)
                @php $perKg = ! empty($d->rincian_berat); @endphp
                <tr>
                    <td>
                        {{ $d->barang?->nama }}
                        @if ($perKg)
                            <div class="rinci">{{ collect($d->rincian_berat)->map(fn ($b) => F::angka($b))->join(' + ') }} = {{ F::angka($d->berat_kg) }} kg</div>
                        @endif
                    </td>
                    <td class="k">{{ F::angka($d->jumlah) }} {{ $d->barang?->satuan?->nama }}@if ($perKg)<div class="rinci">{{ F::angka($d->berat_kg) }} kg</div>@endif</td>
                    <td class="k">{{ F::rupiah($d->harga_satuan) }}{{ $perKg ? '/kg' : '' }}</td>
                    <td class="k">{{ F::rupiah($d->subtotal) }}</td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="3" class="k">Total</td><td class="k">{{ F::rupiah($n->total) }}</td></tr>
        </tbody>
    </table>

    @if ($n->catatan)
        <p style="margin-top:8px"><span class="sub">Catatan:</span> {{ $n->catatan }}</p>
    @endif

    <div class="kaki">
        Dicatat oleh {{ $n->pencatat?->name ?? '-' }} pada {{ $n->created_at?->locale('id')->translatedFormat('j F Y, H:i') }}.<br>
        Salinan digital dari INVENTRA. Nota tulis tangan tetap menjadi nota asli.
    </div>
</body>
</html>
