<?php

namespace App\Http\Controllers\Web\Master;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Rute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Rute pengiriman dan toko langganan di setiap rute (urutan = urutan kunjungan). */
class RuteController extends Controller
{
    public function index(Request $request): View
    {
        $rute = Rute::withCount(['customer as toko_count', 'perjalanan'])->orderBy('kode')->get();
        $pilih = $rute->firstWhere('id', (int) $request->query('rute')) ?? $rute->first();

        return view('master.rute', [
            'rute' => $rute,
            'pilih' => $pilih,
            'toko' => $pilih ? Customer::withCount('penjualan')->where('rute_id', $pilih->id)->orderBy('urutan')->orderBy('id')->get() : collect(),
            'ubahRute' => $request->query('ubah_rute') ? Rute::find($request->query('ubah_rute')) : null,
            'ubahToko' => $request->query('ubah_toko') ? Customer::find($request->query('ubah_toko')) : null,
        ]);
    }

    public function simpanRute(Request $request, ?Rute $rute = null): RedirectResponse
    {
        $request->merge(['kode' => Str::upper(trim((string) $request->input('kode')))]);
        $data = $request->validate([
            'kode' => ['required', 'alpha_num', 'max:5', Rule::unique('rute', 'kode')->ignore($rute?->id)],
            'nama' => ['required', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [], ['kode' => 'kode rute', 'nama' => 'nama rute']);

        $rute ? $rute->update($data) : $rute = Rute::create($data);

        return redirect()->route('rute.index', ['rute' => $rute->id])->with('sukses', "Rute {$rute->kode} disimpan.");
    }

    public function hapusRute(Rute $rute): RedirectResponse
    {
        if ($rute->customer()->exists() || $rute->perjalanan()->exists()) {
            return back()->withErrors(['hapus' => "Rute {$rute->kode} masih punya toko atau riwayat perjalanan, jadi tidak bisa dihapus."]);
        }
        $rute->delete();

        return redirect()->route('rute.index')->with('sukses', 'Rute dihapus.');
    }

    public function simpanToko(Request $request, ?Customer $toko = null): RedirectResponse
    {
        $data = $request->validate([
            'rute_id' => ['required', 'exists:rute,id'],
            'nama_toko' => ['required', 'string', 'max:150'],
            'daerah' => ['nullable', 'string', 'max:100'],
            'no_telp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'jenis_langganan' => ['required', Rule::in(['pesan_dulu', 'tidak_pesan'])],
            'koordinat' => ['nullable', 'string', 'max:300'],
        ], [], ['nama_toko' => 'nama toko', 'no_telp' => 'no. telepon', 'jenis_langganan' => 'jenis langganan']);

        // Koordinat boleh ditempel dari Google Maps: "-5.39, 105.26" atau tautan berisi @-5.39,105.26
        $lokasi = ['latitude' => null, 'longitude' => null];
        if (filled($data['koordinat'] ?? null)) {
            if (! preg_match('/(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)/', $data['koordinat'], $m)
                || abs((float) $m[1]) > 90 || abs((float) $m[2]) > 180) {
                return back()->withInput()->withErrors(['koordinat' => 'Koordinat tidak terbaca. Contoh yang benar: -5.3971, 105.2668']);
            }
            $lokasi = ['latitude' => (float) $m[1], 'longitude' => (float) $m[2]];
        }
        unset($data['koordinat']);

        if ($toko) {
            $pindahRute = (int) $toko->rute_id !== (int) $data['rute_id'];
            $toko->update([
                ...$data, ...$lokasi,
                'is_active' => $request->boolean('is_active'),
                // Pindah rute: taruh di urutan paling akhir rute baru.
                'urutan' => $pindahRute ? $this->urutanAkhir($data['rute_id']) : $toko->urutan,
            ]);
        } else {
            $toko = Customer::create([...$data, ...$lokasi, 'is_active' => true, 'urutan' => $this->urutanAkhir($data['rute_id'])]);
        }

        return redirect()->route('rute.index', ['rute' => $toko->rute_id])->with('sukses', "Toko {$toko->nama_toko} disimpan.");
    }

    /** Naik/turunkan urutan kunjungan toko. */
    public function geserToko(Request $request, Customer $toko): RedirectResponse
    {
        $arah = $request->input('arah') === 'naik' ? -1 : 1;

        DB::transaction(function () use ($toko, $arah) {
            $daftar = Customer::where('rute_id', $toko->rute_id)->orderBy('urutan')->orderBy('id')->lockForUpdate()->get()->values();
            $i = $daftar->search(fn ($c) => $c->id === $toko->id);
            $j = $i + $arah;
            if ($j < 0 || $j >= $daftar->count()) {
                return;
            }
            $susunan = $daftar->all();
            [$susunan[$i], $susunan[$j]] = [$susunan[$j], $susunan[$i]];
            // Tulis ulang urutan 1..n agar rapi
            foreach ($susunan as $n => $c) {
                if ($c->urutan !== $n + 1) {
                    $c->update(['urutan' => $n + 1]);
                }
            }
        });

        return redirect()->route('rute.index', ['rute' => $toko->rute_id]);
    }

    /** Nonaktifkan / aktifkan lagi toko (untuk toko yang sudah punya nota). */
    public function aktifToko(Customer $toko): RedirectResponse
    {
        $toko->update(['is_active' => ! $toko->is_active]);

        return redirect()->route('rute.index', ['rute' => $toko->rute_id])
            ->with('sukses', "Toko {$toko->nama_toko} " . ($toko->is_active ? 'diaktifkan lagi.' : 'dinonaktifkan. Riwayat notanya tetap tersimpan.'));
    }

    public function hapusToko(Customer $toko): RedirectResponse
    {
        if ($toko->penjualan()->exists()) {
            return back()->withErrors(['hapus' => "{$toko->nama_toko} sudah punya riwayat penjualan, jadi tidak bisa dihapus. Nonaktifkan saja."]);
        }
        $rute = $toko->rute_id;
        $toko->delete();

        return redirect()->route('rute.index', ['rute' => $rute])->with('sukses', 'Toko dihapus.');
    }

    /** Simpan lokasi toko dari peta web. */
    public function lokasiToko(Request $request, Customer $toko): RedirectResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $toko->update($data);

        return redirect()->route('rute.index', ['rute' => $toko->rute_id])->with('sukses', "Lokasi {$toko->nama_toko} disimpan.");
    }

    private function urutanAkhir(int|string $ruteId): int
    {
        return (int) Customer::where('rute_id', $ruteId)->max('urutan') + 1;
    }
}
