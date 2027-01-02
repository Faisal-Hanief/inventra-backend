@props(['foto' => null, 'judul'])
@php
    $ilustrasi = $foto && str_contains($foto, '/ilustrasi/');
@endphp
@if ($foto)
    <div {{ $attributes->merge(['class' => 'relative w-full overflow-hidden']) }}>
        <img src="{{ $foto }}" alt="{{ $ilustrasi ? 'Ilustrasi '.$judul : $judul }}" loading="lazy" class="size-full object-cover">
        @if ($ilustrasi)
            <span class="absolute right-3 bottom-3 rounded-full bg-white px-2.5 py-0.5 text-xs font-medium text-slate-600">Ilustrasi</span>
        @endif
    </div>
@else
    <div {{ $attributes->merge(['class' => 'grid w-full place-items-center bg-blue-50 text-biru']) }}><x-ikon nama="box" class="size-10" /></div>
@endif
