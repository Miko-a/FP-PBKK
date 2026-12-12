<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;

/** Laporan penjualan restoran (FR-32). */
class ReportController extends Controller
{
    public function __invoke(Request $request, ReportService $reports)
    {
        $period = in_array($request->query('period'), array_keys(ReportService::PERIODS), true) ? $request->query('period') : 'bulanan';

        return view('seller.reports.index', [
            'period' => $period,
            'report' => $reports->seller($request->user()->restaurant, $period),
        ]);
    }
}
