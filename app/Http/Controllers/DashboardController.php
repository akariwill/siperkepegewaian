<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard) {}
    public function index(Request $request): RedirectResponse
    {
        $routeName = $request->user()?->dashboardRouteName();

        abort_if($routeName === null, 403, 'Role akun tidak dikenali.');

        return redirect()->route($routeName);
    }

    public function pegawai(): View
    {
        return view('dashboard.pegawai', $this->dashboard->for(request()->user()));
    }

    public function adminKepegawaian(): View
    {
        return view('dashboard.admin-kepegawaian', $this->dashboard->for(request()->user()));
    }

    public function pejabatBerwenang(): View
    {
        return view('dashboard.pejabat-berwenang', $this->dashboard->for(request()->user()));
    }

    public function systemAdmin(): View
    {
        return view('dashboard.system-admin', $this->dashboard->for(request()->user()));
    }
}
