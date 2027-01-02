@php
    $wa = config('profil.whatsapp');
    // 6281272382838 -> 0812-7238-2838
    $waTampil = $wa ? implode('-', str_split('0'.substr($wa, 2), 4)) : null;
@endphp
<x-layouts.profil judul="Kontak">
    <x-profil-kepala judul="Kontak" isi="Tanya barang, harga, atau pesan untuk toko Anda." />
    <section class="mx-auto grid max-w-6xl gap-6 px-4 py-14 sm:px-6 lg:grid-cols-2">
        <div class="kartu p-6 sm:p-8">
            <dl class="divide-y divide-garis">
                <div class="pb-5">
                    <dt class="font-bold">Alamat</dt>
                    <dd class="mt-1 text-slate-600">{{ config('profil.alamat') }}</dd>
                </div>
                <div class="py-5">
                    <dt class="font-bold">WhatsApp</dt>
                    <dd class="mt-1 text-slate-600">{{ $waTampil ?? 'Belum tersedia' }}</dd>
                </div>
            </dl>
            <div class="mt-3 flex flex-wrap gap-3">
                @if ($wa)
                    <a href="https://wa.me/{{ $wa }}?text={{ urlencode('Halo Mega Buwana, saya ingin bertanya tentang barang.') }}" target="_blank" rel="noopener" class="tombol-utama px-6 py-3">Chat WhatsApp</a>
                @endif
                <a href="{{ config('profil.maps') }}" target="_blank" rel="noopener" class="tombol-garis px-6 py-3"><x-ikon nama="peta" class="size-4" /> Buka di Google Maps</a>
            </div>
        </div>
        <iframe title="Peta lokasi Mega Buwana" src="https://www.google.com/maps?q={{ config('profil.koordinat') }}&z=17&output=embed" loading="lazy" class="kartu min-h-80 w-full"></iframe>
    </section>
</x-layouts.profil>
