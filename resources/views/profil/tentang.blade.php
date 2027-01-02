@php
    $langkah = [
        ['Pesan barang', 'Hubungi kami dan sebutkan jenis, ukuran, serta jumlah barangnya.'],
        ['Barang dimuat', 'Pesanan disiapkan di gudang, lalu dimuat ke mobil box bersama barang lain.'],
        ['Diantar ke toko', 'Barang diturunkan di toko Anda dan dicek bersama notanya.'],
    ];
@endphp
<x-layouts.profil judul="Tentang">
    <x-profil-kepala judul="Tentang Mega Buwana" isi="Toko grosir di Telukbetung Timur, Bandar Lampung." />
    <section class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:gap-14">
        <div class="leading-relaxed">
            <h2 class="text-2xl font-extrabold sm:text-3xl">Profil toko</h2>
            <p class="mt-4 text-slate-600">{{ config('profil.nama') }} adalah toko grosir milik {{ config('profil.pemilik') }}. Kami menjual terpal, waring, tambang, paranet, karpet, dan perlengkapan lain untuk toko pertanian, nelayan, dan bangunan.</p>
            @if (config('profil.sejarah'))
                <p class="mt-4 text-slate-600">{{ config('profil.sejarah') }}</p>
            @endif
        </div>
        <x-profil-foto :foto="$fotoToko" judul="Tampak depan toko Mega Buwana" class="aspect-[4/3] rounded-2xl" />
    </section>
    <section class="border-t border-garis bg-white">
        <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
            <h2 class="text-2xl font-extrabold sm:text-3xl">Cara belanja</h2>
            <ol class="mt-8 grid gap-4 md:grid-cols-3">
                @foreach ($langkah as [$judul, $isi])
                    <li class="rounded-2xl border border-garis p-6">
                        <span class="grid size-9 place-items-center rounded-full bg-navy text-sm font-extrabold text-white">{{ $loop->iteration }}</span>
                        <h3 class="mt-4 font-bold">{{ $judul }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $isi }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
</x-layouts.profil>
