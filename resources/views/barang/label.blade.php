<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label QR barang · INVENTRA</title>
    @vite(['resources/css/app.css', 'resources/js/label.js'])
    <style>
        @page { size: A4; margin: 10mm; }
        .label { width: 63mm; height: 34mm; break-inside: avoid; }
        @media print { .tanpa-cetak { display: none !important; } body { background: #fff; } }
    </style>
</head>
<body class="bg-latar font-sans text-teks">
    <div class="tanpa-cetak sticky top-0 z-10 flex items-center gap-3 border-b border-garis bg-white px-6 py-3">
        <x-logo class="size-6" />
        <p class="font-bold">Label QR · {{ $barang->count() }} barang</p>
        <p class="hidden text-sm text-redup sm:block">Ukuran label 63 × 34 mm (3 kolom per lembar A4)</p>
        <button onclick="window.print()" class="tombol-utama ml-auto">Cetak</button>
    </div>

    <main class="mx-auto flex max-w-[200mm] flex-wrap gap-[3mm] p-6 print:p-0">
        @foreach ($barang as $b)
            <div class="label flex items-center gap-[3mm] rounded-lg border border-slate-300 bg-white p-[2.5mm]">
                <div class="size-[28mm] shrink-0" data-qr="{{ $b->kode_barang }}"></div>
                <div class="min-w-0">
                    <p class="text-[7pt] font-semibold tracking-wider text-slate-500 uppercase">Mega Buwana</p>
                    <p class="mt-0.5 text-[11pt] leading-tight font-extrabold">{{ $b->nama }}</p>
                    @if ($b->merek)<p class="text-[8pt] text-slate-600">{{ $b->merek }}</p>@endif
                    <p class="mt-1 font-mono text-[9pt] font-bold">{{ $b->kode_barang }}</p>
                </div>
            </div>
        @endforeach
    </main>
</body>
</html>
