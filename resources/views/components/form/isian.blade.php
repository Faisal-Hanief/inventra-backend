@props(['label', 'name', 'nilai' => null, 'tipe' => 'text', 'wajib' => false, 'bantuan' => null])
{{-- Isian form standar: label, input, pesan error, teks bantuan --}}
<label class="block">
    <span class="mb-1.5 block text-sm font-semibold">{{ $label }}{{ $wajib ? ' *' : '' }}</span>
    <input type="{{ $tipe }}" name="{{ $name }}" value="{{ $tipe === 'password' ? '' : old($name, $nilai) }}" @required($wajib)
        {{ $attributes->merge(['class' => 'isian' . ($errors->has($name) ? ' border-habis' : '')]) }}>
    @error($name)<span class="mt-1 block text-xs text-habis">{{ $message }}</span>@enderror
    @if ($bantuan)<span class="mt-1 block text-xs text-redup">{{ $bantuan }}</span>@endif
</label>
