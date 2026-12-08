<?php

namespace App\Http\Controllers;

use App\Services\RetailDashboardData;

class RetailDashboardController extends Controller
{
    public function index()
    {
        // Dashboard memuat angka bisnis semua outlet — hanya role berizin.
        // Kasir (tanpa dashboard-access) diarahkan ke /pos saat login.
        abort_unless(auth()->user()?->hasPermission('dashboard-access'), 403, 'Anda tidak memiliki akses ke dashboard.');

        return view('app.dashboard', RetailDashboardData::get());
    }
}
