<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Report\SalesReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/** PDF export of the platform sales (I-36). */
class ReportController extends Controller
{
    private const DAYS = 30;

    public function pdf(SalesReport $reports): Response
    {
        $report = $reports->admin(self::DAYS);

        return Pdf::loadView('reports.sales', [
            'title' => 'Seluruh marketplace',
            'days' => self::DAYS,
            'generatedAt' => now(),
            'summary' => [
                'Total penjualan (GMV)' => $report['gmv'],
                'Pembayaran berhasil' => $report['paid_checkouts'].' transaksi',
                'Biaya voucher' => $report['voucher_cost'],
                'Komisi diterima' => $report['commission_earned'],
                'Komisi berjalan' => $report['commission_pending'],
            ],
            'orderCounts' => array_filter($report['order_counts']),
            'report' => $report,
        ])->download('laporan-penjualan-'.now()->format('Ymd').'.pdf');
    }
}
