<?php

namespace App\Http\Controllers;

use App\Services\DashboardMetricsService;
use App\Services\ShelfHeatmapService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardMetricsService $metricsService,
        private readonly ShelfHeatmapService $heatmapService,
    ) {}

    public function index(): Response
    {
        return Inertia::render('dashboard', [
            'metrics' => $this->metricsService->getMetrics(),
            'heatmap' => $this->heatmapService->buildHeatmap(),
        ]);
    }
}
