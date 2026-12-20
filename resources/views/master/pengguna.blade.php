@php $peran = ['pemilik' => 'Pemilik', 'petugas_gudang' => 'Petugas gudang']; @endphp
<x-layouts.app judul="Pengguna" subjudul="Akun yang bisa masuk ke INVENTRA">
    <section class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ $ubah ? route('pengguna.update', $ubah) : route('pengguna.store') }}" class="kartu h-fit space-y-4 p-6">
            @csrf
            @if ($ubah) @method('PUT') @endif
            <div class="flex items-center justify-between">
                <h2 class="font-bold">{{ $ubah ? 'Ubah akun' : 'Tambah akun' }}</h2>
                @if ($ubah)<a href="{{ route('pengguna.index') }}" class="text-sm font-semibold text-redup hover:text-teks">Batal</a>@endif
            </div>
            <x-form.isian label="Nama" name="name" :nilai="$ubah?->name" wajib maxlength="100" />
            <x-form.isian label="Nama pengguna (untuk masuk)" name="username" :nilai="$ubah?->username" wajib maxlength="50" autocomplete="off" bantuan="Huruf, angka, - atau _ tanpa spasi." />
            <label class="block">
                <span class="mb-1.5 block text-sm font-semibold">Peran *</span>
                <select name="role" class="isian">
                    @foreach ($peran as $k => $l)
                        <option value="{{ $k }}" @selected(old('role', $ubah?->role ?? 'petugas_gudang') === $k)>{{ $l }}</option>
                    @endforeach
                </select>
                @error('role')<span class="mt-1 block text-xs text-habis">{{ $message }}</span>@enderror
                <span class="mt-1 block text-xs text-redup">Petugas gudang hanya bisa memakai aplikasi mobile (tanpa penjualan & laporan).</span>
            </label>
            <x-form.isian :label="$ubah ? 'Kata sandi baru' : 'Kata sandi'" name="password" tipe="password" :wajib="! $ubah" autocomplete="new-password" :bantuan="$ubah ? 'Kosongkan jika tidak diganti. Minimal 8 karakter.' : 'Minimal 8 karakter.'" />
            <x-form.isian label="Ulangi kata sandi" name="password_confirmation" tipe="password" :wajib="! $ubah" autocomplete="new-password" />
            @if ($ubah)
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="size-4 accent-biru" @checked(old('is_active', $ubah->is_active))>
                    Akun aktif
                </label>
                <p class="rounded-xl bg-blue-50 p-3 text-xs text-navy">Jika akun dinonaktifkan atau kata sandi diganti, pengguna otomatis keluar dari aplikasi mobile.</p>
            @endif
            <button class="tombol-utama w-full">Simpan</button>
        </form>

        <div class="kartu overflow-hidden lg:col-span-2">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                    <tr><th class="px-5 py-3 font-semibold">Nama</th><th class="px-3 py-3 font-semibold">Peran</th><th class="px-3 py-3 font-semibold">Terakhir masuk</th><th class="px-3 py-3 font-semibold">Status</th><th class="px-5 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @foreach ($data as $u)
                        <tr @class(['bg-blue-50/50' => $ubah?->id === $u->id])>
                            <td class="px-5 py-3">
                                <p class="font-semibold">{{ $u->name }} @if ($u->is(auth()->user()))<span class="text-xs font-normal text-redup">(Anda)</span>@endif</p>
                                <p class="font-mono text-xs text-redup">{{ $u->username }}</p>
                            </td>
                            <td class="px-3 py-3"><span @class(['lencana', 'bg-blue-50 text-biru' => $u->role === 'pemilik', 'bg-slate-100 text-teks' => $u->role !== 'pemilik'])>{{ $peran[$u->role] ?? $u->role }}</span></td>
                            <td class="px-3 py-3 text-redup">{{ $u->last_login_at?->locale('id')->diffForHumans() ?? 'Belum pernah' }}</td>
                            <td class="px-3 py-3"><span @class(['lencana', 'bg-aman-bg text-aman' => $u->is_active, 'bg-slate-100 text-redup' => ! $u->is_active])>{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="px-5 py-3 text-right"><a href="{{ route('pengguna.index', ['ubah' => $u->id]) }}" class="text-sm font-semibold text-biru hover:underline">Ubah</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
