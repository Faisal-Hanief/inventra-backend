@props(['aksi', 'pesan'])
{{-- Tombol hapus kecil dengan konfirmasi browser --}}
<form method="POST" action="{{ $aksi }}" onsubmit="return confirm(@js($pesan))" class="inline">
    @csrf
    @method('DELETE')
    <button {{ $attributes->merge(['class' => 'text-sm font-semibold text-habis hover:underline']) }}>Hapus</button>
</form>
