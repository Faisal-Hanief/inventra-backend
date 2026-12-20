<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\JenisBarang;
use App\Models\MutasiStok;
use App\Models\PenyesuaianStok;
use App\Models\Perjalanan;
use App\Services\StokService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StokController extends Controller
{
    public const JENIS_MUTASI = [
        'masuk' => 'Barang masuk',
        'muat' => 'Dimuat ke mobil',
        'batal_muat' => 'Batal muat',
        'sisa_kembali' => 'Sisa kembali',
        'penyesuaian' => 'Penyesuaian',
    ];

    /** Semua perubahan stok dari semua barang. */
    public function mutasi(Request $request): View
    {
        $q = MutasiStok::with(['barang.jenisBarang', 'barang.satuan', 'user:id,name', 'referensi']);

        if ($b = $request->query('barang')) {
            $q->where('barang_id', $b);
        }
        if ($j = $request->query('jenis_barang')) {
            $q->whereHas('barang', fn ($w) => $w->where('jenis_barang_id', $j));
        }
        if (array_key_exists($request->query('jenis'), self::JENIS_MUTASI)) {
            $q->where('jenis', $request->query('jenis'));
        }
        if ($dari = $request->query('dari')) {
            $q->whereDate('created_at', '>=', $dari);
        }
        if ($sampai = $request->query('sampai')) {
            $q->whereDate('created_at', '<=', $sampai);
        }

        return view('stok.mutasi', [
            'data' => $q->latest('id')->paginate(30)->withQueryString(),
            'barang' => Barang::with('jenisBarang')->orderBy('jenis_barang_id')->orderBy('kode_barang')->get(),
            'jenisBarang' => JenisBarang::orderBy('nama')->get(),
            'jenisMutasi' => self::JENIS_MUTASI,
        ]);
    }

    /** Daftar penyesuaian + form penyesuaian baru. */
    public function penyesuaian(Request $request): View
    {
        return view('stok.penyesuaian', [
            'data' => PenyesuaianStok::with(['barang.jenisBarang', 'barang.satuan', 'pelaku:id,name'])
                ->latest('id')->paginate(20)->withQueryString(),
            'barang' => Barang::with(['jenisBarang', 'satuan'])->where('is_active', true)
                ->orderBy('jenis_barang_id')->orderBy('kode_barang')->get(),
            'pilih' => $request->query('barang'),
        ]);
    }

    public function simpanPenyesuaian(Request $request, StokService $stok): RedirectResponse
    {
        $data = $request->validate([
            'barang_id' => ['required', 'exists:barang,id'],
            'stok_fisik' => ['required', 'numeric', 'min:0'],
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
        ], [], ['barang_id' => 'barang', 'stok_fisik' => 'stok fisik', 'alasan' => 'alasan']);

        $p = $stok->sesuaikan((int) $data['barang_id'], (float) $data['stok_fisik'], $data['alasan']);
        $barang = $p->barang;

        $pesan = (float) $p->selisih == 0
            ? "Stok {$barang->nama} sudah sesuai, tidak ada perubahan."
            : "Stok {$barang->nama} disesuaikan menjadi " . Format::angka($p->stok_fisik) . ' ' . $barang->satuan?->nama . '.';

        return redirect()->route('penyesuaian.index')->with('sukses', $pesan);
    }

    /** Tautan ke dokumen asal mutasi (barang masuk / perjalanan), jika ada. */
    public static function tautanReferensi(MutasiStok $m): ?array
    {
        return match (true) {
            $m->referensi instanceof BarangMasuk => [route('barang-masuk.show', $m->referensi), $m->referensi->no_masuk ?? 'Barang masuk'],
            $m->referensi instanceof Perjalanan => [route('perjalanan.show', $m->referensi), 'Perjalanan'],
            default => null,
        };
    }
}
