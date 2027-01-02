@props(['judul', 'deskripsi' => 'Mega Buwana, toko grosir terpal, waring, tambang, dan perlengkapan lainnya di Bandar Lampung.'])
@php
    $menu = ['beranda' => 'Beranda', 'produk' => 'Produk', 'tentang' => 'Tentang', 'galeri' => 'Galeri', 'kontak' => 'Kontak'];
    $logo = 'images/mega-buwana/'.config('profil.logo');
    $adaLogo = config('profil.logo') && is_file(public_path($logo));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $deskripsi }}">
    <title>{{ $judul }} · {{ config('profil.nama') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen flex-col bg-latar font-sans text-teks antialiased">
    <header class="sticky top-0 z-20 border-b border-garis bg-white">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3 sm:px-6">
            <a href="{{ route('profil.beranda') }}" class="flex items-center gap-3 text-lg font-extrabold text-navy">
                @if ($adaLogo)
                    <img src="{{ asset($logo) }}" alt="" class="h-9 w-auto">
                @else
                    <span class="grid size-9 place-items-center rounded-xl bg-white shadow-lembut"><x-logo class="size-6" /></span>
                @endif
                {{ config('profil.nama') }}
            </a>
            <nav aria-label="Menu utama" class="ml-auto hidden items-center gap-1 text-sm font-semibold md:flex">
                @foreach ($menu as $rute => $label)
                    <a href="{{ route('profil.'.$rute) }}" @if (request()->routeIs('profil.'.$rute)) aria-current="page" @endif
                        class="rounded-lg px-3 py-2 {{ request()->routeIs('profil.'.$rute) ? 'bg-blue-50 text-navy' : 'text-slate-600 hover:text-teks' }}">{{ $label }}</a>
                @endforeach
            </nav>
            <details class="relative ml-auto md:hidden">
                <summary aria-label="Buka menu" class="grid size-11 cursor-pointer list-none place-items-center rounded-xl border border-garis"><x-ikon nama="menu" /></summary>
                <nav aria-label="Menu utama" class="kartu absolute right-0 mt-2 grid w-52 p-2 text-sm font-semibold">
                    @foreach ($menu as $rute => $label)
                        <a href="{{ route('profil.'.$rute) }}" class="rounded-lg px-3 py-3 {{ request()->routeIs('profil.'.$rute) ? 'bg-blue-50 text-navy' : 'text-slate-600' }}">{{ $label }}</a>
                    @endforeach
                </nav>
            </details>
        </div>
    </header>

    <main class="flex-1">{{ $slot }}</main>

    <footer class="bg-navy text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap justify-between gap-6 px-4 py-10 text-sm sm:px-6">
            <div class="max-w-sm">
                <p class="text-base font-extrabold">{{ config('profil.nama') }}</p>
                <p class="mt-2 text-blue-100">{{ config('profil.alamat') }}</p>
            </div>
            <div class="grid content-start gap-1">
                <a href="{{ route('profil.kontak') }}" class="py-2 font-semibold hover:underline">Kontak dan lokasi</a>
                <a href="{{ route('login') }}" class="inline-flex items-center gap-2 py-2 text-blue-100 hover:underline"><x-logo putih class="size-5" /> Masuk pengelola (INVENTRA)</a>
            </div>
        </div>
    </footer>
</body>
</html>
