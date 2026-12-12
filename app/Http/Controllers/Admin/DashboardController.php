<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RestaurantStatus;
use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Services\ReportService;

/** Dashboard super admin (FR-41). */
class DashboardController extends Controller
{
    public function __invoke(ReportService $reports)
    {
        return view('admin.dashboard', [
            'pending' => Restaurant::with('owner')->where('status', RestaurantStatus::Pending)->latest()->get(),
            'report' => $reports->platform('mingguan'),
            'month' => $reports->platform('bulanan'),
        ]);
    }
}
