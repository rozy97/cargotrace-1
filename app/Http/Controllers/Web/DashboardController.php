<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['status', 'delay_status']);
        $metrics = $this->dashboardService->getMetrics($request->user(), $filters);

        return view('dashboard.index', [
            'kpis' => $metrics['kpis'],
            'statusDistribution' => $metrics['status_distribution'],
            'carrierPerformance' => $metrics['carrier_performance'],
            'priorityExceptions' => $metrics['priority_exceptions'],
            'recentShipments' => $metrics['recent_shipments'],
            'mapShipments' => $metrics['map_shipments'],
            'filters' => $filters,
        ]);
    }

    public function mapData(Request $request): JsonResponse
    {
        $scope = $request->string('scope')->toString() ?: 'all';

        return response()->json([
            'shipments' => $this->dashboardService->getMapShipments($request->user(), $scope),
            'updated_at' => now()->format('H:i:s'),
        ]);
    }
}
