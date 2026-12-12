<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;

/** Laporan platform (FR-33). */
class ReportController extends Controller
{
    public function __invoke(Request $request, ReportService $reports)
    {
        $period = in_array($request->query('period'), array_keys(ReportService::PERIODS), true) ? $request->query('period') : 'bulanan';

        return view('admin.reports.index', ['period' => $period, 'report' => $reports->platform($period)]);
    }
}
