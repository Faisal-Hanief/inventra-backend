<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\LaporanService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

class LaporanController extends Controller
{
    public function __construct(private LaporanService $laporan) {}

    public function index(Request $request): View
    {
        [$jenis, $dari, $sampai] = $this->pilihan($request);

        return view('laporan.index', [
            'lap' => $this->laporan->buat($jenis, $dari, $sampai),
            'jenisList' => LaporanService::JENIS,
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
        ]);
    }

    public function pdf(Request $request): Response
    {
        [$jenis, $dari, $sampai] = $this->pilihan($request);
        $lap = $this->laporan->buat($jenis, $dari, $sampai);

        $opsi = new Options();
        $opsi->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($opsi);
        $pdf->loadHtml(view('laporan.pdf', ['lap' => $lap])->render());
        $pdf->setPaper('A4', count($lap['tabel'][0]['kolom']) > 7 ? 'landscape' : 'portrait');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $this->namaFile($lap, $dari, $sampai) . '.pdf"',
        ]);
    }

    public function excel(Request $request): Response
    {
        [$jenis, $dari, $sampai] = $this->pilihan($request);
        $lap = $this->laporan->buat($jenis, $dari, $sampai);

        $buku = new Spreadsheet();
        $buku->getProperties()->setCreator('INVENTRA')->setTitle($lap['judul']);
        $buku->removeSheetByIndex(0);

        foreach ($lap['tabel'] as $i => $tabel) {
            $lembar = $buku->createSheet($i);
            $lembar->setTitle(Str::limit($tabel['judul'], 28, ''));

            // Kepala laporan
            $lembar->setCellValue('A1', 'Mega Buwana · ' . $lap['judul']);
            $lembar->setCellValue('A2', 'Periode: ' . $lap['periode'] . '   ·   Dibuat: ' . $lap['dibuat']);
            $lembar->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $lembar->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('64748B');

            $baris = 4;
            if ($i === 0) {
                foreach ($lap['ringkasan'] as $label => $nilai) {
                    $lembar->setCellValue("A{$baris}", $label);
                    $lembar->setCellValue("B{$baris}", $nilai);
                    $lembar->getStyle("A{$baris}")->getFont()->getColor()->setRGB('64748B');
                    $lembar->getStyle("B{$baris}")->getFont()->setBold(true);
                    $baris++;
                }
                $baris++;
            }

            // Judul kolom
            $kolomAkhir = Coordinate::stringFromColumnIndex(count($tabel['kolom']));
            foreach ($tabel['kolom'] as $k => [$label]) {
                $lembar->setCellValue([$k + 1, $baris], $label);
            }
            $gaya = $lembar->getStyle("A{$baris}:{$kolomAkhir}{$baris}");
            $gaya->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E3A8A');
            $awalData = $baris + 1;

            foreach ($tabel['baris'] as $r) {
                $baris++;
                foreach ($r as $k => $nilai) {
                    $lembar->setCellValue([$k + 1, $baris], $nilai);
                }
            }

            // Format angka per kolom
            foreach ($tabel['kolom'] as $k => [, $tipe]) {
                $huruf = Coordinate::stringFromColumnIndex($k + 1);
                if ($baris >= $awalData && $tipe !== 'teks') {
                    $sel = $lembar->getStyle("{$huruf}{$awalData}:{$huruf}{$baris}");
                    $sel->getNumberFormat()->setFormatCode($tipe === 'rupiah' ? '"Rp"#,##0' : '#,##0.##');
                    $sel->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }
                $lembar->getColumnDimension($huruf)->setAutoSize(true);
            }
            $lembar->getColumnDimension('A')->setAutoSize(false)->setWidth(24);
            $lembar->freezePane('A' . $awalData);
        }

        if (! empty($lap['catatan'])) {
            $lembar = $buku->getSheet(0);
            $akhir = $lembar->getHighestRow() + 2;
            $lembar->setCellValue("A{$akhir}", 'Catatan: ' . $lap['catatan']);
            $lembar->getStyle("A{$akhir}")->getFont()->setItalic(true);
        }
        $buku->setActiveSheetIndex(0);

        $nama = $this->namaFile($lap, $dari, $sampai) . '.xlsx';
        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, $nama, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** @return array{string, Carbon, Carbon} */
    private function pilihan(Request $request): array
    {
        $jenis = array_key_exists($request->query('jenis'), LaporanService::JENIS) ? $request->query('jenis') : 'penjualan';
        $dari = $this->tanggal($request->query('dari')) ?? now()->startOfMonth();
        $sampai = $this->tanggal($request->query('sampai')) ?? now();
        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [$jenis, $dari, $sampai];
    }

    private function tanggal(?string $nilai): ?Carbon
    {
        try {
            return $nilai ? Carbon::createFromFormat('Y-m-d', $nilai) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function namaFile(array $lap, Carbon $dari, Carbon $sampai): string
    {
        $periode = $lap['jenis'] === 'stok' ? now()->format('Ymd') : $dari->format('Ymd') . '-' . $sampai->format('Ymd');
        return 'Laporan ' . Str::of($lap['jenis'])->replace('-', ' ')->title() . ' ' . $periode;
    }
}
