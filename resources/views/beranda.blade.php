@php
    $fitur = [
        ['box', 'Stok selalu tercatat', 'Setiap barang masuk, dimuat ke mobil, sisa kembali, dan penyesuaian tercatat di riwayat mutasi.'],
        ['truk', 'Perjalanan per rute', 'Atur muatan, catat penjualan per toko, lalu cocokkan sisa barang saat mobil kembali.'],
        ['peringatan', 'Peringatan stok', 'Barang yang menipis atau habis langsung muncul di lonceng notifikasi web dan aplikasi.'],
        ['laporan', 'Laporan PDF & Excel', 'Laporan stok, penjualan, barang masuk, dan pergerakan stok siap diunduh.'],
        ['peta', 'Peta rute toko', 'Lokasi toko langganan ditandai di peta OpenStreetMap sesuai urutan kunjungan.'],
        ['masuk', 'Scan AI dokumen', 'Foto surat jalan atau nota, isian form terisi otomatis dengan Gemini AI, lalu diperiksa pengguna.'],
    ];
    $alur = [
        ['Barang masuk', 'Petugas gudang mencatat kiriman distributor dari HP, lengkap dengan foto surat jalan.'],
        ['Muat ke mobil', 'Pemilik menyiapkan perjalanan per rute; stok berkurang saat barang dimuat.'],
        ['Catat penjualan', 'Nota cash atau tempo dicatat per toko, termasuk barang per bal yang ditimbang per kg.'],
        ['Sisa & laporan', 'Sisa barang kembali ke gudang, selisih dicatat, laporan langsung terbentuk.'],
    ];
    $tim = [
        ['Muhammad Faisal Hanief', '24312201'],
        ['Muhammad Arkaan Andrean', '24312242'],
        ['Muhammad Tarikat', '24312205'],
        ['Revaliano Daffa Irawan', '23312131'],
        ['Aji Bagus Dewantara', '21312085'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="INVENTRA: aplikasi manajemen barang dan stok gudang untuk Mega Buwana (web pemilik dan aplikasi mobile).">
    <title>INVENTRA · Manajemen stok Mega Buwana</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-latar font-sans text-teks antialiased">
    <header class="sticky top-0 z-20 border-b border-garis bg-white/85 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3 sm:px-6">
            <div class="grid size-9 place-items-center rounded-xl bg-white shadow-lembut"><x-logo class="size-6" /></div>
            <span class="text-lg font-extrabold tracking-wide text-navy">INVENTRA</span>
            <nav class="ml-auto flex items-center gap-2 text-sm font-semibold">
                <a href="#fitur" class="hidden rounded-lg px-3 py-2 text-redup hover:text-teks sm:block">Fitur</a>
                <a href="#alur" class="hidden rounded-lg px-3 py-2 text-redup hover:text-teks sm:block">Alur kerja</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="tombol-utama py-2">Buka dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="tombol-utama py-2">Masuk</a>
                @endauth
            </nav>
        </div>
    </header>

    <section class="gradien relative overflow-hidden text-white">
        <div class="absolute -right-24 -bottom-32 size-96 rounded-full bg-white/10"></div>
        <div class="absolute top-10 right-1/3 size-24 rounded-full bg-white/5"></div>
        <div class="relative mx-auto grid max-w-6xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:py-24">
            <div>
                <p class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">Mitra: Mega Buwana, Lampung</p>
                <h1 class="mt-4 text-3xl leading-tight font-extrabold sm:text-5xl">Stok gudang, perjalanan, dan penjualan dalam satu aplikasi.</h1>
                <p class="mt-4 max-w-xl text-white/80">INVENTRA membantu toko grosir terpal, tambang, PE, dan perlengkapan lainnya mencatat stok secara rapi, dari gudang sampai ke toko langganan di setiap rute.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('login') }}" class="tombol bg-white py-3 text-navy shadow-lg hover:bg-blue-50">Masuk sebagai pemilik</a>
                    <a href="#fitur" class="tombol border border-white/40 py-3 text-white hover:bg-white/10">Lihat fitur</a>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4 self-center">
                @foreach ([['Web pemilik', 'Dashboard, laporan, master data'], ['Aplikasi mobile', 'Flutter untuk pemilik & petugas'], ['REST API', 'Laravel + Sanctum'], ['Satu database', 'Stok selalu sama di web & HP']] as [$a, $b])
                    <div class="rounded-2xl bg-white/10 p-5 backdrop-blur">
                        <p class="font-bold">{{ $a }}</p>
                        <p class="mt-1 text-sm text-white/75">{{ $b }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="fitur" class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
        <h2 class="text-2xl font-extrabold sm:text-3xl">Fitur utama</h2>
        <p class="mt-2 text-redup">Dibuat berdasarkan cara kerja gudang Mega Buwana.</p>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($fitur as [$ikon, $judul, $isi])
                <div class="kartu p-6">
                    <span class="grid size-11 place-items-center rounded-xl bg-blue-50 text-biru"><x-ikon :nama="$ikon" /></span>
                    <h3 class="mt-4 font-bold">{{ $judul }}</h3>
                    <p class="mt-1 text-sm text-redup">{{ $isi }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section id="alur" class="border-y border-garis bg-white">
        <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
            <h2 class="text-2xl font-extrabold sm:text-3xl">Alur kerja</h2>
            <ol class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($alur as [$judul, $isi])
                    <li class="rounded-2xl border border-garis p-5">
                        <span class="gradien grid size-9 place-items-center rounded-full text-sm font-extrabold text-white">{{ $loop->iteration }}</span>
                        <h3 class="mt-3 font-bold">{{ $judul }}</h3>
                        <p class="mt-1 text-sm text-redup">{{ $isi }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
        <h2 class="text-2xl font-extrabold sm:text-3xl">Tim pengembang</h2>
        <p class="mt-2 text-redup">Proyek Pemrograman Web 2 & Pemrograman Mobile 2 · Informatika, Universitas Teknokrat Indonesia</p>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($tim as [$nama, $npm])
                <div class="kartu flex items-center gap-3 p-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-blue-50 font-bold text-biru">{{ \Illuminate\Support\Str::of($nama)->explode(' ')->filter()->map(fn ($k) => $k[0])->take(2)->join('') }}</span>
                    <div class="min-w-0"><p class="truncate text-sm font-bold">{{ $nama }}</p><p class="text-xs text-redup">NPM {{ $npm }}</p></div>
                </div>
            @endforeach
        </div>
    </section>

    <footer class="border-t border-garis bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-2 px-4 py-6 text-sm text-redup sm:px-6">
            <x-logo class="size-5" /> INVENTRA © {{ date('Y') }}
            <span class="ml-auto">Data barang & toko: Mega Buwana · Transaksi contoh: data simulasi</span>
        </div>
    </footer>
</body>
</html>
