@props(['judul', 'isi'])
<section class="gradien text-white">
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
        <h1 class="text-3xl font-extrabold sm:text-4xl">{{ $judul }}</h1>
        <p class="mt-3 max-w-xl">{{ $isi }}</p>
    </div>
</section>
