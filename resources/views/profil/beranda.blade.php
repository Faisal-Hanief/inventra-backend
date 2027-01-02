<x-layouts.profil judul="Beranda">
    <section class="gradien relative overflow-hidden text-white">
        <div class="absolute -right-24 -bottom-32 size-96 rounded-full bg-white/10"></div>
        <div class="relative mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-28">
            <h1 class="max-w-3xl text-4xl leading-tight font-extrabold sm:text-6xl">Grosir terpal, waring, dan tambang di Lampung</h1>
            <p class="mt-5 max-w-xl text-lg">Kami memasok toko pertanian, perlengkapan nelayan, dan bahan bangunan. Barang diantar langsung ke toko Anda.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('profil.kontak') }}" class="tombol bg-white px-6 py-3 text-navy shadow-lg hover:bg-blue-50">Hubungi kami</a>
                <a href="{{ route('profil.produk') }}" class="tombol border border-white/60 px-6 py-3 text-white hover:bg-white/10">Lihat produk</a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-2xl font-extrabold sm:text-3xl">Barang yang kami jual</h2>
            <a href="{{ route('profil.produk') }}" class="inline-flex items-center gap-1 py-2 text-sm font-semibold text-biru hover:underline">Semua produk <x-ikon nama="kanan" class="size-4" /></a>
        </div>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($produk as $item)
                <article class="kartu overflow-hidden">
                    <x-profil-foto :foto="$item['foto']" :judul="$item['nama']" class="h-48" />
                    <div class="p-5">
                        <h3 class="text-lg font-bold">{{ $item['nama'] }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $item['ukuran']->join(', ') }}</p>
                    </div>
                </article>
            @empty
                <p class="text-slate-600">Daftar produk belum tersedia.</p>
            @endforelse
        </div>
    </section>

    <section class="border-t border-garis bg-white">
        <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:gap-14">
            <x-profil-foto :foto="$fotoMobil" judul="Mobil box Mega Buwana" class="aspect-[4/3] rounded-2xl" />
            <div>
                <h2 class="text-2xl font-extrabold sm:text-3xl">Kami yang datang ke toko Anda</h2>
                <p class="mt-4 leading-relaxed text-slate-600">Mobil box kami berkeliling membawa barang ke toko langganan di Lampung. Anda bisa memesan lebih dulu, atau memilih dari barang yang kami bawa.</p>
                <a href="{{ route('profil.tentang') }}" class="tombol-garis mt-6 px-6 py-3">Tentang {{ config('profil.nama') }}</a>
            </div>
        </div>
    </section>
</x-layouts.profil>
