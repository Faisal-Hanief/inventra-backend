@props(['putih' => false])
{{-- Logo INVENTRA: kotak barang dilihat dari atas + batang "I" (sama dengan versi mobile) --}}
<svg viewBox="0 0 24 24" {{ $attributes->merge(['class' => 'size-6']) }} aria-hidden="true">
    <path d="M12 2 17 4.6 12 7.2 7 4.6Z" fill="{{ $putih ? '#fff' : '#0ea5e9' }}" />
    <path d="M7 4.6 12 7.2 12 8.6 7 6Z" fill="{{ $putih ? '#fff' : '#1e3a8a' }}" @if($putih) fill-opacity=".55" @endif />
    <path d="M17 4.6 12 7.2 12 8.6 17 6Z" fill="{{ $putih ? '#fff' : '#2563eb' }}" @if($putih) fill-opacity=".8" @endif />
    <rect x="9.5" y="10.5" width="5" height="11.5" rx="2.5" fill="{{ $putih ? '#fff' : '#1e3a8a' }}" />
</svg>
