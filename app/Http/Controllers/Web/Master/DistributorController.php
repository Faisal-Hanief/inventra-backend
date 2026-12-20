<?php

namespace App\Http\Controllers\Web\Master;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DistributorController extends Controller
{
    public function index(Request $request): View
    {
        $q = Distributor::withCount('barangMasuk')->withMax('barangMasuk', 'tanggal_terima');
        if ($s = trim((string) $request->query('cari'))) {
            $q->where(fn ($w) => $w->where('nama', 'like', "%{$s}%")->orWhere('kota', 'like', "%{$s}%"));
        }

        return view('master.distributor', [
            'data' => $q->orderByDesc('is_active')->orderBy('nama')->paginate(20)->withQueryString(),
            'ubah' => $request->query('ubah') ? Distributor::find($request->query('ubah')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = Distributor::create([...$this->validasi($request), 'is_active' => true, 'created_by' => $request->user()->id]);

        return redirect()->route('distributor.index')->with('sukses', "Distributor {$d->nama} ditambahkan.");
    }

    public function update(Request $request, Distributor $distributor): RedirectResponse
    {
        $distributor->update([...$this->validasi($request, $distributor), 'is_active' => $request->boolean('is_active')]);

        return redirect()->route('distributor.index')->with('sukses', 'Perubahan distributor disimpan.');
    }

    public function destroy(Distributor $distributor): RedirectResponse
    {
        if ($distributor->barangMasuk()->exists()) {
            return back()->withErrors(['hapus' => "{$distributor->nama} sudah punya riwayat barang masuk, jadi tidak bisa dihapus. Nonaktifkan saja."]);
        }
        $distributor->delete();

        return redirect()->route('distributor.index')->with('sukses', 'Distributor dihapus.');
    }

    private function validasi(Request $request, ?Distributor $d = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150', 'unique:distributor,nama' . ($d ? ',' . $d->id : '')],
            'kota' => ['nullable', 'string', 'max:100'],
            'no_telp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:255'],
        ], [], ['nama' => 'nama distributor', 'no_telp' => 'no. telepon']);
    }
}
