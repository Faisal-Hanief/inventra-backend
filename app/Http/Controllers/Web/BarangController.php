<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\JenisBarang;
use App\Models\Satuan;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function index(Request $request): View
    {
        $q = Barang::with(['jenisBarang', 'satuan'])
            ->where('is_active', $request->query('status') !== 'nonaktif');

        if ($s = trim((string) $request->query('cari'))) {
            $q->where(function ($w) use ($s) {
                $w->where('kode_barang', 'like', "%{$s}%")
                    ->orWhere('ukuran', 'like', "%{$s}%")
                    ->orWhere('merek', 'like', "%{$s}%")
                    ->orWhereHas('jenisBarang', fn ($j) => $j->where('nama', 'like', "%{$s}%"));
            });
        }
        if ($jenis = $request->query('jenis')) {
            $q->where('jenis_barang_id', $jenis);
        }
        match ($request->query('status')) {
            'habis' => $q->where('stok', '<=', 0),
            'menipis' => $q->where('stok', '>', 0)->whereColumn('stok', '<=', 'stok_minimum'),
            'aman' => $q->whereColumn('stok', '>', 'stok_minimum'),
            'perlu' => $q->whereColumn('stok', '<=', 'stok_minimum'),
            default => null,
        };

        $aktif = Barang::where('is_active', true);

        return view('barang.index', [
            'barang' => $q->orderBy('jenis_barang_id')->orderBy('kode_barang')->paginate(25)->withQueryString(),
            'jenis' => JenisBarang::orderBy('nama')->get(),
            'hitung' => [
                'semua' => (clone $aktif)->count(),
                'aman' => (clone $aktif)->whereColumn('stok', '>', 'stok_minimum')->count(),
                'menipis' => (clone $aktif)->where('stok', '>', 0)->whereColumn('stok', '<=', 'stok_minimum')->count(),
                'habis' => (clone $aktif)->where('stok', '<=', 0)->count(),
                'nonaktif' => Barang::where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('barang.form', ['barang' => new Barang(['is_active' => true]), ...$this->pilihan()]);
    }

    public function store(Request $request, StokService $stok): RedirectResponse
    {
        $data = $this->validasi($request);
        $stokAwal = (float) $request->input('stok_awal', 0);

        $barang = DB::transaction(function () use ($data, $stokAwal, $stok) {
            $barang = Barang::create([...$data, 'stok' => 0, 'is_active' => true]);
            // Stok awal dicatat lewat penyesuaian agar tetap ada di riwayat mutasi.
            if ($stokAwal > 0) {
                $stok->sesuaikan($barang->id, $stokAwal, 'Stok awal saat barang ditambahkan');
            }
            return $barang;
        });

        return redirect()->route('barang.show', $barang)->with('sukses', "Barang {$barang->kode_barang} ditambahkan.");
    }

    public function show(Barang $barang): View
    {
        return view('barang.show', [
            'barang' => $barang->load(['jenisBarang', 'satuan']),
            'riwayat' => $barang->mutasi()->with('user:id,name')->limit(50)->get(),
        ]);
    }

    public function edit(Barang $barang): View
    {
        return view('barang.form', ['barang' => $barang, ...$this->pilihan()]);
    }

    public function update(Request $request, Barang $barang): RedirectResponse
    {
        $data = $this->validasi($request, $barang);
        $barang->update([...$data, 'is_active' => $request->boolean('is_active')]);

        return redirect()->route('barang.show', $barang)->with('sukses', 'Perubahan barang disimpan.');
    }

    /** Halaman cetak label QR. ?id[]=1&id[]=2 ; tanpa id = semua barang aktif. */
    public function label(Request $request): View
    {
        $ids = array_filter((array) $request->query('id'));
        $barang = Barang::with('jenisBarang')
            ->when($ids, fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q->where('is_active', true))
            ->orderBy('jenis_barang_id')->orderBy('kode_barang')->get();

        return view('barang.label', ['barang' => $barang]);
    }

    private function pilihan(): array
    {
        return ['jenis' => JenisBarang::orderBy('nama')->get(), 'satuan' => Satuan::orderBy('nama')->get()];
    }

    private function validasi(Request $request, ?Barang $barang = null): array
    {
        $data = $request->validate([
            'jenis_barang_id' => ['required', 'exists:jenis_barang,id'],
            'ukuran' => ['required', 'string', 'max:50'],
            'merek' => ['nullable', 'string', 'max:100'],
            'satuan_id' => ['required', 'exists:satuan,id'],
            'harga_jual' => ['nullable', 'numeric', 'min:0'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
            'stok_awal' => [$barang ? 'prohibited' : 'nullable', 'numeric', 'min:0'],
        ], [
            'stok_awal.prohibited' => 'Stok tidak diubah dari sini. Gunakan penyesuaian stok.',
        ], [
            'jenis_barang_id' => 'jenis barang', 'satuan_id' => 'satuan', 'harga_jual' => 'harga jual',
            'stok_minimum' => 'stok minimum', 'stok_awal' => 'stok awal',
        ]);

        // Kombinasi jenis + ukuran + merek harus unik (sesuai aturan tabel).
        $kembar = Barang::where('jenis_barang_id', $data['jenis_barang_id'])
            ->where('ukuran', $data['ukuran'])
            ->where(fn ($q) => filled($data['merek'] ?? null) ? $q->where('merek', $data['merek']) : $q->whereNull('merek'))
            ->when($barang, fn ($q) => $q->whereKeyNot($barang->id))
            ->exists();
        if ($kembar) {
            throw ValidationException::withMessages(['ukuran' => 'Barang dengan jenis, ukuran, dan merek ini sudah ada.']);
        }

        unset($data['stok_awal']);
        $data['merek'] = filled($data['merek'] ?? null) ? $data['merek'] : null;
        $data['harga_per_kg'] = $request->boolean('harga_per_kg');

        return $data;
    }
}
