@use('App\Support\Format', 'F')
@php
    $sel = fn ($nilai, $tipe) => $nilai === null || $nilai === '' ? '-' : match ($tipe) {
        'rupiah' => F::rupiah($nilai),
        'angka' => F::angka($nilai),
        default => $nilai,
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $lap['judul'] }}</title>
    <style>
        @page { margin: 18mm 14mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #0f172a; }
        .kop { border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 14px; }
        .kop h1 { margin: 0; font-size: 15pt; color: #1e3a8a; }
        .kop p { margin: 2px 0 0; color: #64748b; }
        .ringkasan { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 14px; }
        .ringkasan td { background: #f1f5f9; padding: 8px 10px; border-radius: 6px; }
        .ringkasan .l { color: #64748b; font-size: 8pt; }
        .ringkasan .n { font-weight: bold; font-size: 11pt; }
        h2 { font-size: 11pt; margin: 16px 0 6px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #1e3a8a; color: #fff; text-align: left; padding: 5px 6px; font-size: 8pt; }
        table.data td { padding: 4px 6px; border-bottom: 1px solid #e2e8f0; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .k { text-align: right; white-space: nowrap; }
        .kaki { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5pt; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>{{ $lap['judul'] }}</h1>
        <p>Mega Buwana · {{ $lap['periode'] }}</p>
    </div>

    <table class="ringkasan">
        <tr>
            @foreach ($lap['ringkasan'] as $label => $nilai)
                <td><div class="l">{{ $label }}</div><div class="n">{{ $nilai }}</div></td>
            @endforeach
        </tr>
    </table>

    @foreach ($lap['tabel'] as $tabel)
        <h2>{{ $tabel['judul'] }}</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>No</th>
                    @foreach ($tabel['kolom'] as [$label, $tipe])
                        <th class="{{ $tipe !== 'teks' ? 'k' : '' }}">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($tabel['baris'] as $r)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        @foreach ($tabel['kolom'] as $k => [, $tipe])
                            <td class="{{ $tipe !== 'teks' ? 'k' : '' }}">{{ $sel($r[$k] ?? null, $tipe) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($tabel['kolom']) + 1 }}" style="text-align:center;color:#64748b;padding:14px">Tidak ada data pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    @if (! empty($lap['catatan']))
        <p style="color:#64748b;font-size:8pt;margin-top:10px">Catatan: {{ $lap['catatan'] }}</p>
    @endif

    <div class="kaki">Dibuat dari INVENTRA pada {{ $lap['dibuat'] }}</div>
</body>
</html>
