<x-layouts.profil judul="Galeri">
    <x-profil-kepala judul="Galeri" isi="Toko, gudang, dan barang kami." />
    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($galeri as $item)
                <figure class="kartu overflow-hidden">
                    <x-profil-foto :foto="$item['foto']" :judul="$item['judul']" class="h-60" />
                    <figcaption class="p-4 text-sm font-semibold">{{ $item['judul'] }}</figcaption>
                </figure>
            @endforeach
        </div>
    </section>
</x-layouts.profil>
