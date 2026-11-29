<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ShipmentException;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService,
    ) {}

    public function index(Request $request): View
    {
        $metrics = $this->dashboardService->getMetrics($request->user());

        return view('reports.index', [
            'kpis' => $metrics['kpis'],
            'statusDistribution' => $metrics['status_distribution'],
            'carrierPerformance' => $metrics['carrier_performance'],
        ]);
    }

    public function exportExceptions(Request $request): StreamedResponse
    {
        $user = $request->user();

        $exceptions = ShipmentException::query()
            ->with(['shipment.carrier'])
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($sq) => $sq->where('customer_id', $user->id)))
            ->latest('detected_at')
            ->get();

        $filename = 'cargotrace-exceptions-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($exceptions) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'ID',
                'Shipment No',
                'Carrier',
                'Type',
                'Severity',
                'Status',
                'Title',
                'Detected At',
                'Resolved At',
            ]);

            foreach ($exceptions as $ex) {
                fputcsv($handle, [
                    $ex->id,
                    $ex->shipment?->shipment_number ?? '-',
                    $ex->shipment?->carrier?->name ?? '-',
                    $ex->type,
                    $ex->severity,
                    $ex->status,
                    $ex->title,
                    $ex->detected_at?->toDateTimeString() ?? '',
                    $ex->resolved_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
