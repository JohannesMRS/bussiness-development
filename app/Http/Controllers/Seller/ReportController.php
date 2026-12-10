<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\Report\SalesReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** PDF export of the seller's own sales (I-36). */
class ReportController extends Controller
{
    private const DAYS = 30;

    public function pdf(Request $request, SalesReport $reports): Response
    {
        $seller = $request->user();
        $report = $reports->seller($seller, self::DAYS);

        return Pdf::loadView('reports.sales', [
            'title' => $seller->bussiness_name ?? $seller->name,
            'days' => self::DAYS,
            'generatedAt' => now(),
            'summary' => [
                'Pendapatan selesai' => $report['earned'],
                'Pendapatan berjalan' => $report['in_progress'],
                'Saldo' => $report['balance'],
                'Saldo bisa dicairkan' => $report['available'],
            ],
            'orderCounts' => array_filter($report['order_counts']),
            'report' => $report,
        ])->download('laporan-penjualan-'.now()->format('Ymd').'.pdf');
    }
}
