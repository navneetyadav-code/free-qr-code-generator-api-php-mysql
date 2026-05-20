<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\AnalyticsService;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $analytics = (new AnalyticsService())->dashboard(Auth::id(), Auth::isAdmin());

        $this->view('dashboard/index', [
            'pageTitle' => 'Dashboard',
            'dashboard' => $analytics,
        ]);
    }

    public function analytics(): void
    {
        $analytics = (new AnalyticsService())->dashboard(Auth::id(), Auth::isAdmin());

        $this->view('dashboard/analytics', [
            'pageTitle' => 'Analytics',
            'dashboard' => $analytics,
        ]);
    }
}
