<?php

namespace App\Services;

use App\Models\Penjualan;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\Response;

/** Salinan digital nota penjualan (PDF), dipakai web dan aplikasi mobile. */
class NotaPdf
{
    public static function buat(Penjualan $penjualan, bool $unduh = false): Response
    {
        $penjualan->load(['customer', 'perjalanan.rute', 'detail.barang.jenisBarang', 'detail.barang.satuan', 'pencatat:id,name']);

        $opsi = new Options();
        $opsi->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($opsi);
        $pdf->loadHtml(view('nota.pdf', ['n' => $penjualan])->render());
        $pdf->setPaper('A5', 'portrait');
        $pdf->render();

        $nama = 'Nota ' . $penjualan->no_penjualan . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($unduh ? 'attachment' : 'inline') . '; filename="' . $nama . '"',
        ]);
    }
}
