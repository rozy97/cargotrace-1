<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $eventsQuery = TrackingEvent::query()
            ->with(['shipment.carrier', 'shipment.originLocation', 'shipment.destinationLocation', 'creator']);

        if ($user->isCustomer()) {
            $eventsQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $eventsQuery->where(function ($q) use ($search) {
                $q->where('location_name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('shipment', fn ($sq) => $sq->where('shipment_number', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $eventsQuery->where('status', $status);
        }

        $events = $eventsQuery->latest('occurred_at')->paginate(15)->withQueryString();

        $activeShipments = Shipment::query()
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id))
            ->with(['originLocation', 'destinationLocation'])
            ->latest('updated_at')
            ->limit(25)
            ->get();

        return view('tracking.index', [
            'events' => $events,
            'activeShipments' => $activeShipments,
            'mapShipments' => $this->dashboardService->getMapShipments($user),
            'statuses' => Shipment::STATUSES,
        ]);
    }
}
