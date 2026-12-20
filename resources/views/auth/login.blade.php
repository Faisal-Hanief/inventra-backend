<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · INVENTRA</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-latar font-sans text-teks antialiased">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Panel kiri: identitas aplikasi --}}
        <section class="gradien relative hidden overflow-hidden p-12 text-white lg:flex lg:flex-col">
            <div class="absolute -right-24 -bottom-24 size-96 rounded-full bg-white/10"></div>
            <div class="absolute -right-10 top-1/3 size-40 rounded-full bg-white/5"></div>
            <div class="flex items-center gap-3">
                <div class="grid size-11 place-items-center rounded-xl bg-white"><x-logo class="size-7" /></div>
                <p class="text-xl font-extrabold tracking-wide">INVENTRA</p>
            </div>
            <div class="relative my-auto max-w-md">
                <h1 class="text-4xl leading-tight font-extrabold">Stok gudang Mega Buwana, rapi dalam satu tempat.</h1>
                <p class="mt-4 text-white/75">Pantau stok, barang masuk dari distributor, dan penjualan setiap perjalanan dari mana saja.</p>
                <ul class="mt-8 space-y-3 text-sm text-white/85">
                    @foreach (['Stok berkurang otomatis saat penjualan dicatat', 'Peringatan saat stok menipis atau habis', 'Laporan siap unduh dalam PDF dan Excel'] as $poin)
                        <li class="flex items-center gap-2"><span class="grid size-5 place-items-center rounded-full bg-white/20"><x-ikon nama="centang" class="size-3.5" /></span>{{ $poin }}</li>
                    @endforeach
                </ul>
            </div>
            <p class="relative text-xs text-white/50">© {{ date('Y') }} INVENTRA · Mega Buwana</p>
        </section>

        {{-- Panel kanan: formulir --}}
        <section class="flex items-center justify-center p-6">
            <div class="w-full max-w-sm">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <div class="grid size-11 place-items-center rounded-xl bg-white shadow-lembut"><x-logo class="size-7" /></div>
                    <p class="text-xl font-extrabold tracking-wide text-navy">INVENTRA</p>
                </div>

                <h2 class="text-2xl font-extrabold">Masuk</h2>
                <p class="mt-1 text-sm text-redup">Halaman ini khusus untuk pemilik.</p>

                <form method="POST" action="{{ url('/login') }}" class="mt-8 space-y-4">
                    @csrf
                    @if ($errors->any())
                        <div class="flex gap-2 rounded-xl border border-habis/20 bg-habis-bg px-4 py-3 text-sm text-habis">
                            <x-ikon nama="peringatan" class="mt-0.5 size-4" />
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold">Nama pengguna</span>
                        <div class="relative">
                            <x-ikon nama="orang" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                            <input name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                                class="isian pl-10" placeholder="mis. pemilik">
                        </div>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold">Kata sandi</span>
                        <div class="relative">
                            <x-ikon nama="kunci" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                            <input type="password" name="password" required autocomplete="current-password"
                                class="isian pl-10" placeholder="••••••••">
                        </div>
                    </label>

                    <label class="flex items-center gap-2 text-sm text-redup">
                        <input type="checkbox" name="ingat" value="1" class="size-4 rounded border-garis accent-biru">
                        Ingat saya di perangkat ini
                    </label>

                    <button class="tombol-utama w-full py-3">Masuk</button>
                </form>

                <p class="mt-8 text-center text-xs text-redup">Petugas gudang? Gunakan aplikasi INVENTRA di HP.</p>
            </div>
        </section>
    </div>
</body>
</html>
