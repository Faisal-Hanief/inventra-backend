@php
    $langganan = ['tidak_pesan' => 'Tidak pesan dulu', 'pesan_dulu' => 'Pesan dulu'];
    $tokoForm = $ubahToko;
    $koordinatLama = $tokoForm && $tokoForm->latitude !== null ? $tokoForm->latitude . ', ' . $tokoForm->longitude : null;
@endphp
<x-layouts.app judul="Rute & toko" subjudul="Rute pengiriman dan urutan kunjungan toko langganan">
    @push('kepala') @vite('resources/js/peta.js') @endpush
    <section class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-4">
            {{-- Daftar rute --}}
            <div class="kartu p-4">
                <h2 class="px-2 pb-3 font-bold">Rute</h2>
                <div class="space-y-2">
                    @forelse ($rute as $r)
                        <a href="{{ route('rute.index', ['rute' => $r->id]) }}"
                            @class([
                                'flex items-center gap-3 rounded-xl border p-3 transition',
                                'border-biru bg-blue-50' => $pilih?->id === $r->id,
                                'border-garis hover:border-biru/40' => $pilih?->id !== $r->id,
                            ])>
                            <span class="gradien grid size-10 shrink-0 place-items-center rounded-xl font-extrabold text-white">{{ $r->kode }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold">{{ $r->nama }}</p>
                                <p class="text-xs text-redup">{{ $r->toko_count }} toko · {{ $r->perjalanan_count }} perjalanan</p>
                            </div>
                        </a>
                    @empty
                        <p class="rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-redup">Belum ada rute.</p>
                    @endforelse
                </div>
            </div>

            {{-- Form rute --}}
            <form method="POST" action="{{ $ubahRute ? route('rute.update', $ubahRute) : route('rute.store') }}" class="kartu space-y-4 p-6">
                @csrf
                @if ($ubahRute) @method('PUT') @endif
                <div class="flex items-center justify-between">
                    <h2 class="font-bold">{{ $ubahRute ? 'Ubah rute ' . $ubahRute->kode : 'Tambah rute' }}</h2>
                    @if ($ubahRute)<a href="{{ route('rute.index', ['rute' => $ubahRute->id]) }}" class="text-sm font-semibold text-redup hover:text-teks">Batal</a>@endif
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <x-form.isian label="Kode" name="kode" :nilai="$ubahRute?->kode" wajib maxlength="5" placeholder="A" class="uppercase" />
                    <div class="col-span-2"><x-form.isian label="Nama rute" name="nama" :nilai="$ubahRute?->nama" wajib maxlength="100" placeholder="mis. Mesuji – Tulang Bawang" /></div>
                </div>
                <x-form.isian label="Keterangan" name="keterangan" :nilai="$ubahRute?->keterangan" maxlength="255" />
                <button class="tombol-utama w-full">Simpan rute</button>
            </form>
        </div>

        <div class="space-y-4 xl:col-span-2">
            @if ($pilih)
                <div class="kartu overflow-hidden">
                    <div class="flex flex-wrap items-center gap-3 px-6 pt-6 pb-4">
                        <div>
                            <h2 class="font-bold">Toko di rute {{ $pilih->kode }} · {{ $pilih->nama }}</h2>
                            <p class="text-sm text-redup">Urutan = urutan kunjungan di aplikasi dan peta rute</p>
                        </div>
                        <div class="ml-auto flex items-center gap-3">
                            <a href="{{ route('rute.index', ['rute' => $pilih->id, 'ubah_rute' => $pilih->id]) }}" class="text-sm font-semibold text-biru hover:underline">Ubah rute</a>
                            @if ($pilih->toko_count === 0 && $pilih->perjalanan_count === 0)
                                <x-form.hapus :aksi="route('rute.destroy', $pilih)" :pesan="'Hapus rute ' . $pilih->kode . '?'" />
                            @endif
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-left text-xs text-redup uppercase">
                                <tr><th class="w-24 px-5 py-3 font-semibold">Urutan</th><th class="px-3 py-3 font-semibold">Toko</th><th class="px-3 py-3 font-semibold">Langganan</th><th class="px-3 py-3 font-semibold">Lokasi</th><th class="px-5 py-3"></th></tr>
                            </thead>
                            <tbody class="divide-y divide-garis">
                                @forelse ($toko as $t)
                                    <tr @class(['bg-blue-50/50' => $ubahToko?->id === $t->id, 'opacity-60' => ! $t->is_active])>
                                        <td class="px-5 py-3">
                                            <div class="flex items-center gap-1">
                                                <span class="w-6 font-bold">{{ $loop->iteration }}</span>
                                                @foreach (['naik' => 'M12 19V5m-6 6 6-6 6 6', 'turun' => 'M12 5v14m6-6-6 6-6-6'] as $arah => $d)
                                                    <form method="POST" action="{{ route('toko.geser', $t) }}">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="arah" value="{{ $arah }}">
                                                        <button class="rounded p-1 text-redup hover:bg-slate-100 hover:text-teks disabled:opacity-30" title="{{ ucfirst($arah) }}" aria-label="Geser {{ $arah }}"
                                                            @disabled(($arah === 'naik' && $loop->parent->first) || ($arah === 'turun' && $loop->parent->last))>
                                                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $d }}" /></svg>
                                                        </button>
                                                    </form>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="px-3 py-3">
                                            <p class="font-semibold">{{ $t->nama_toko }} @unless ($t->is_active)<span class="text-xs font-normal text-redup">(nonaktif)</span>@endunless</p>
                                            <p class="text-xs text-redup">{{ collect([$t->daerah, $t->no_telp])->filter()->join(' · ') ?: '-' }}</p>
                                        </td>
                                        <td class="px-3 py-3 text-xs">{{ $langganan[$t->jenis_langganan] ?? '-' }}</td>
                                        <td class="px-3 py-3 text-xs">
                                            @if ($t->latitude !== null)
                                                <a href="https://www.google.com/maps?q={{ $t->latitude }},{{ $t->longitude }}" target="_blank" rel="noopener" class="font-semibold text-biru hover:underline">Lihat peta</a>
                                            @else
                                                <span class="lencana bg-menipis-bg text-menipis">Belum ditandai</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-right whitespace-nowrap">
                                            <a href="{{ route('rute.index', ['rute' => $pilih->id, 'ubah_toko' => $t->id]) }}#form-toko" class="mr-3 text-sm font-semibold text-biru hover:underline">Ubah</a>
                                            {{-- Semua toko bisa dinonaktifkan; hapus hanya untuk toko yang belum punya nota (riwayat tetap utuh) --}}
                                            <form method="POST" action="{{ route('toko.aktif', $t) }}" class="mr-3 inline"
                                                onsubmit="return confirm(@js(($t->is_active ? 'Nonaktifkan' : 'Aktifkan lagi') . ' toko ' . $t->nama_toko . '?'))">
                                                @csrf @method('PATCH')
                                                <button class="text-sm font-semibold {{ $t->is_active ? 'text-redup hover:text-teks' : 'text-aman' }} hover:underline">{{ $t->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            </form>
                                            @if ($t->penjualan_count === 0)
                                                <x-form.hapus :aksi="route('toko.destroy', $t)" :pesan="'Hapus toko ' . $t->nama_toko . '? Toko ini belum punya nota.'" />
                                            @else
                                                <span class="cursor-help text-sm font-semibold text-slate-300" title="Tidak bisa dihapus: sudah ada {{ $t->penjualan_count }} nota penjualan">Hapus</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-5 py-10 text-center text-redup">Belum ada toko di rute ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Peta rute --}}
                @php
                    $dataPeta = $toko->values()->map(fn ($t, $i) => [
                        'id' => $t->id, 'no' => $i + 1, 'nama' => $t->nama_toko, 'daerah' => $t->daerah,
                        'lat' => $t->latitude, 'lng' => $t->longitude,
                    ]);
                    $belum = $toko->whereNull('latitude')->count();
                @endphp
                <div class="kartu overflow-hidden">
                    <div class="flex flex-wrap items-center gap-2 px-6 pt-6 pb-4">
                        <div>
                            <h2 class="font-bold">Peta rute {{ $pilih->kode }}</h2>
                            <p class="text-sm text-redup">{{ $toko->count() - $belum }} dari {{ $toko->count() }} toko sudah punya lokasi</p>
                        </div>
                    </div>
                    <div id="peta-rute" class="z-0 h-96 w-full border-y border-garis" data-toko="{{ json_encode($dataPeta) }}"></div>
                    <form method="POST" id="form-lokasi" data-aksi="{{ route('toko.lokasi', '__ID__') }}" class="space-y-3 p-5">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="latitude"><input type="hidden" name="longitude">
                        <div class="grid gap-3 lg:grid-cols-[1fr_1fr_auto]">
                            <select class="isian" data-pilih-toko @disabled($toko->isEmpty())>
                                <option value="">Tandai lokasi untuk toko…</option>
                                @foreach ($toko as $t)
                                    <option value="{{ $t->id }}">{{ $loop->iteration }}. {{ $t->nama_toko }}{{ $t->latitude === null ? ' (belum ditandai)' : '' }}</option>
                                @endforeach
                            </select>
                            <div class="flex gap-2">
                                <input class="isian" placeholder="Cari daerah, mis. Simpang Pematang" data-cari-daerah>
                                <button type="button" class="tombol-garis" data-tombol-cari>Cari</button>
                            </div>
                            <button type="button" class="tombol-garis" data-lokasi-saya>Lokasi saya</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <p class="flex-1 text-sm text-redup" data-info-lokasi>Pilih toko, cari daerahnya, lalu klik peta tepat di lokasi toko.</p>
                            <button class="tombol-utama" data-simpan-lokasi disabled>Simpan lokasi</button>
                        </div>
                    </form>
                </div>

                {{-- Form toko --}}
                <form method="POST" id="form-toko" action="{{ $tokoForm ? route('toko.update', $tokoForm) : route('toko.store') }}" class="kartu space-y-4 p-6">
                    @csrf
                    @if ($tokoForm) @method('PUT') @endif
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold">{{ $tokoForm ? 'Ubah toko ' . $tokoForm->nama_toko : 'Tambah toko ke rute ' . $pilih->kode }}</h2>
                        @if ($tokoForm)<a href="{{ route('rute.index', ['rute' => $pilih->id]) }}" class="text-sm font-semibold text-redup hover:text-teks">Batal</a>@endif
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-form.isian label="Nama toko" name="nama_toko" :nilai="$tokoForm?->nama_toko" wajib maxlength="150" />
                        <x-form.isian label="Daerah" name="daerah" :nilai="$tokoForm?->daerah" maxlength="100" placeholder="Nama daerah yang ditulis di bawah nama toko" />
                        <x-form.isian label="No. telepon" name="no_telp" :nilai="$tokoForm?->no_telp" maxlength="30" />
                        <x-form.isian label="Alamat" name="alamat" :nilai="$tokoForm?->alamat" maxlength="255" />
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-semibold">Rute *</span>
                            <select name="rute_id" class="isian">
                                @foreach ($rute as $r)
                                    <option value="{{ $r->id }}" @selected(old('rute_id', $tokoForm?->rute_id ?? $pilih->id) == $r->id)>{{ $r->kode }} · {{ $r->nama }}</option>
                                @endforeach
                            </select>
                            <span class="mt-1 block text-xs text-redup">Jika dipindah rute, toko ditaruh di urutan paling akhir.</span>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-semibold">Jenis langganan *</span>
                            <select name="jenis_langganan" class="isian">
                                @foreach ($langganan as $k => $l)
                                    <option value="{{ $k }}" @selected(old('jenis_langganan', $tokoForm?->jenis_langganan ?? 'tidak_pesan') === $k)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="sm:col-span-2">
                            <x-form.isian label="Koordinat lokasi" name="koordinat" :nilai="$koordinatLama" maxlength="300" placeholder="-5.3971, 105.2668  atau tempel tautan Google Maps"
                                bantuan="Kosongkan jika belum tahu. Lokasi juga bisa ditandai dari peta rute di aplikasi mobile." />
                        </div>
                    </div>
                    @if ($tokoForm)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="size-4 accent-biru" @checked(old('is_active', $tokoForm->is_active))>
                            Toko aktif (masih dikunjungi)
                        </label>
                    @endif
                    <button class="tombol-utama">Simpan toko</button>
                </form>
            @else
                <div class="kartu px-6 py-16 text-center text-redup">Tambahkan rute terlebih dahulu.</div>
            @endif
        </div>
    </section>
</x-layouts.app>
