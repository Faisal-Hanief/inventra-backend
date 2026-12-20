<?php

namespace App\Http\Controllers\Web\Master;

use App\Http\Controllers\Controller;
use App\Models\JenisBarang;
use App\Models\Satuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Jenis barang (dengan awalan kode) dan satuan stok, diatur di satu halaman. */
class JenisSatuanController extends Controller
{
    public function index(Request $request): View
    {
        return view('master.jenis-satuan', [
            'jenis' => JenisBarang::withCount('barang')->orderBy('nama')->get(),
            'satuan' => Satuan::withCount('barang')->orderBy('nama')->get(),
            'ubahJenis' => $request->query('jenis') ? JenisBarang::find($request->query('jenis')) : null,
            'ubahSatuan' => $request->query('satuan') ? Satuan::find($request->query('satuan')) : null,
        ]);
    }

    public function simpanJenis(Request $request, ?JenisBarang $jenis = null): RedirectResponse
    {
        $request->merge(['kode_prefix' => Str::upper(trim((string) $request->input('kode_prefix')))]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:jenis_barang,nama' . ($jenis ? ',' . $jenis->id : '')],
            'kode_prefix' => ['required', 'alpha_num', 'max:10', 'unique:jenis_barang,kode_prefix' . ($jenis ? ',' . $jenis->id : '')],
        ], [], ['nama' => 'nama jenis', 'kode_prefix' => 'awalan kode']);

        // Awalan kode tidak diubah jika sudah ada barang, agar kode di label QR tetap sama.
        if ($jenis && $jenis->kode_prefix !== $data['kode_prefix'] && $jenis->barang()->exists()) {
            return back()->withInput()->withErrors(['kode_prefix' => 'Awalan kode tidak bisa diubah karena sudah dipakai barang (label QR yang tercetak akan berbeda).']);
        }

        $jenis ? $jenis->update($data) : JenisBarang::create($data);

        return redirect()->route('jenis.index')->with('sukses', 'Jenis barang disimpan.');
    }

    public function hapusJenis(JenisBarang $jenis): RedirectResponse
    {
        if ($jenis->barang()->exists()) {
            return back()->withErrors(['hapus' => "Jenis {$jenis->nama} masih dipakai barang, jadi tidak bisa dihapus."]);
        }
        $jenis->delete();

        return redirect()->route('jenis.index')->with('sukses', 'Jenis barang dihapus.');
    }

    public function simpanSatuan(Request $request, ?Satuan $satuan = null): RedirectResponse
    {
        $request->merge(['nama' => Str::lower(trim((string) $request->input('nama')))]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:20', 'unique:satuan,nama' . ($satuan ? ',' . $satuan->id : '')],
        ], [], ['nama' => 'nama satuan']);

        $satuan ? $satuan->update($data) : Satuan::create($data);

        return redirect()->route('jenis.index')->with('sukses', 'Satuan disimpan.');
    }

    public function hapusSatuan(Satuan $satuan): RedirectResponse
    {
        if ($satuan->barang()->exists()) {
            return back()->withErrors(['hapus' => "Satuan {$satuan->nama} masih dipakai barang, jadi tidak bisa dihapus."]);
        }
        $satuan->delete();

        return redirect()->route('jenis.index')->with('sukses', 'Satuan dihapus.');
    }
}
