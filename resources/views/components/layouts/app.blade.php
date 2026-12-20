@props(['judul' => 'Dashboard', 'subjudul' => null])
@php
    // Menu samping. Halaman yang belum dibuat otomatis tampil redup ("segera").
    $menu = [
        ['judul' => null, 'isi' => [
            ['Dashboard', 'dashboard', 'dashboard'],
        ]],
        ['judul' => 'Stok', 'isi' => [
            ['Data barang', 'barang.index', 'box'],
            ['Barang masuk', 'barang-masuk.index', 'masuk'],
            ['Perjalanan', 'perjalanan.index', 'truk'],
            ['Riwayat mutasi', 'mutasi.index', 'riwayat'],
            ['Penyesuaian stok', 'penyesuaian.index', 'atur'],
        ]],
        ['judul' => 'Laporan', 'isi' => [
            ['Laporan', 'laporan.index', 'laporan'],
        ]],
        ['judul' => 'Master data', 'isi' => [
            ['Distributor', 'distributor.index', 'gedung'],
            ['Rute & toko', 'rute.index', 'peta'],
            ['Jenis & satuan', 'jenis.index', 'tag'],
            ['Pengguna', 'pengguna.index', 'pengguna'],
        ]],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }} · INVENTRA</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M12 2 17 4.6 12 7.2 7 4.6Z' fill='%230ea5e9'/%3E%3Cpath d='M7 4.6 12 7.2 12 8.6 7 6Z' fill='%231e3a8a'/%3E%3Cpath d='M17 4.6 12 7.2 12 8.6 17 6Z' fill='%232563eb'/%3E%3Crect x='9.5' y='10.5' width='5' height='11.5' rx='2.5' fill='%231e3a8a'/%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('kepala')
</head>
<body class="min-h-screen bg-latar font-sans text-teks antialiased">

    {{-- Lapisan gelap saat menu dibuka di layar kecil --}}
    <div id="latar-menu" class="fixed inset-0 z-30 hidden bg-slate-900/40 lg:hidden" data-tutup-menu></div>

    <aside id="menu-samping"
        class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-navy text-white transition-transform lg:translate-x-0"
        style="background-image: linear-gradient(180deg, #172554, #1e3a8a 55%, #1d4ed8);">
        <div class="flex items-center gap-3 px-6 pt-6 pb-5">
            <div class="grid size-10 place-items-center rounded-xl bg-white"><x-logo class="size-6" /></div>
            <div>
                <p class="text-lg font-extrabold tracking-wide">INVENTRA</p>
                <p class="text-xs text-white/60">Mega Buwana</p>
            </div>
            <button class="ml-auto rounded-lg p-1 text-white/70 hover:bg-white/10 lg:hidden" data-tutup-menu aria-label="Tutup menu">
                <x-ikon nama="tutup" />
            </button>
        </div>

        <nav class="flex-1 space-y-5 overflow-y-auto px-3 pb-6">
            @foreach ($menu as $grup)
                <div>
                    @if ($grup['judul'])
                        <p class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-wider text-white/45">{{ $grup['judul'] }}</p>
                    @endif
                    @foreach ($grup['isi'] as [$label, $rute, $ikon])
                        @php
                            $ada = Route::has($rute);
                            $aktif = $ada && request()->routeIs(str_contains($rute, '.') ? \Illuminate\Support\Str::beforeLast($rute, '.') . '.*' : $rute);
                        @endphp
                        @if ($ada)
                            <a href="{{ route($rute) }}"
                                @class([
                                    'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                                    'bg-white text-navy shadow-sm' => $aktif,
                                    'text-white/80 hover:bg-white/10 hover:text-white' => ! $aktif,
                                ])>
                                <x-ikon :nama="$ikon" />{{ $label }}
                            </a>
                        @else
                            <span class="flex cursor-not-allowed items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-white/35">
                                <x-ikon :nama="$ikon" />{{ $label }}
                                <span class="ml-auto rounded-full bg-white/10 px-2 py-0.5 text-[10px]">segera</span>
                            </span>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-4">
            <div class="flex items-center gap-3">
                <div class="grid size-9 place-items-center rounded-full bg-white/15 text-sm font-bold">
                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-white/55">Pemilik</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg p-2 text-white/70 hover:bg-white/10 hover:text-white" title="Keluar" aria-label="Keluar">
                        <x-ikon nama="keluar" />
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-garis bg-white/85 px-4 py-3 backdrop-blur sm:px-8">
            <button class="rounded-lg p-2 text-redup hover:bg-slate-100 lg:hidden" data-buka-menu aria-label="Buka menu">
                <x-ikon nama="menu" />
            </button>
            <div class="min-w-0">
                <h1 class="truncate text-lg font-bold sm:text-xl">{{ $judul }}</h1>
                @if ($subjudul)
                    <p class="truncate text-xs text-redup sm:text-sm">{{ $subjudul }}</p>
                @endif
            </div>
            <div class="ml-auto flex items-center gap-2">
                {{ $aksi ?? '' }}
                @php
                    $gayaNotif = [
                        'habis' => ['bg-habis-bg text-habis', 'peringatan'],
                        'menipis' => ['bg-menipis-bg text-menipis', 'peringatan'],
                        'selisih' => ['bg-menipis-bg text-menipis', 'masuk'],
                        'perjalanan' => ['bg-blue-50 text-biru', 'truk'],
                    ];
                @endphp
                <details class="relative" data-lonceng>
                    <summary class="relative grid size-10 cursor-pointer list-none place-items-center rounded-xl border border-garis bg-white text-redup hover:text-teks" aria-label="Notifikasi">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        @if (count($notifikasi ?? []))
                            <span class="absolute -top-1.5 -right-1.5 grid min-w-5 place-items-center rounded-full bg-habis px-1 text-[11px] leading-5 font-bold text-white">{{ count($notifikasi) > 99 ? '99+' : count($notifikasi) }}</span>
                        @endif
                    </summary>
                    <div class="absolute right-0 z-30 mt-2 w-[22rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-garis bg-white shadow-xl">
                        <div class="flex items-center justify-between border-b border-garis px-4 py-3">
                            <p class="font-bold">Notifikasi</p>
                            <p class="text-xs text-redup">{{ count($notifikasi ?? []) }} perlu perhatian</p>
                        </div>
                        <div class="max-h-96 divide-y divide-garis overflow-y-auto">
                            @forelse ($notifikasi ?? [] as $n)
                                @php [$kelas, $ikon] = $gayaNotif[$n['jenis']] ?? ['bg-slate-100 text-redup', 'peringatan']; @endphp
                                <a href="{{ $n['url'] }}" class="flex gap-3 px-4 py-3 hover:bg-slate-50">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xl {{ $kelas }}"><x-ikon :nama="$ikon" class="size-4" /></span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold">{{ $n['judul'] }}</span>
                                        <span class="block text-xs text-redup">{{ $n['isi'] }}</span>
                                    </span>
                                </a>
                            @empty
                                <div class="flex flex-col items-center gap-2 px-4 py-10 text-center text-sm text-redup">
                                    <span class="grid size-10 place-items-center rounded-full bg-aman-bg text-aman"><x-ikon nama="centang" /></span>
                                    Semua aman. Tidak ada yang perlu diperhatikan.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </details>
            </div>
        </header>

        <main class="mx-auto max-w-7xl space-y-6 p-4 sm:p-8">
            @if (session('sukses'))
                <div class="flex items-center gap-2 rounded-xl border border-aman/20 bg-aman-bg px-4 py-3 text-sm font-medium text-aman">
                    <x-ikon nama="centang" />{{ session('sukses') }}
                </div>
            @endif
            @error('hapus')
                <div class="flex items-center gap-2 rounded-xl border border-habis/20 bg-habis-bg px-4 py-3 text-sm font-medium text-habis">
                    <x-ikon nama="peringatan" />{{ $message }}
                </div>
            @enderror
            {{ $slot }}
        </main>
    </div>
</body>
</html>
