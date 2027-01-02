<x-layouts.profil judul="Produk">
    <x-profil-kepala judul="Produk" isi="Jenis dan ukuran barang di Mega Buwana. Untuk harga, silakan hubungi kami." />
    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($produk as $item)
                <article class="kartu overflow-hidden">
                    <x-profil-foto :foto="$item['foto']" :judul="$item['nama']" class="h-48" />
                    <div class="p-5">
                        <h2 class="text-lg font-bold">{{ $item['nama'] }}</h2>
                        <ul class="mt-3 flex flex-wrap gap-2">
                            @foreach ($item['ukuran'] as $ukuran)
                                <li class="rounded-lg bg-slate-100 px-2.5 py-1 text-sm font-medium">{{ $ukuran }}</li>
                            @endforeach
                        </ul>
                    </div>
                </article>
            @empty
                <p class="text-slate-600">Daftar produk belum tersedia.</p>
            @endforelse
        </div>
        <div class="mt-10 flex flex-wrap items-center gap-4">
            <p>Mau tanya harga atau ukuran lain?</p>
            <a href="{{ route('profil.kontak') }}" class="tombol-utama px-6 py-3">Hubungi kami</a>
        </div>
    </section>
</x-layouts.profil>
