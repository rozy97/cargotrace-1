<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Tracking\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class TrackingController extends ApiController
{
    public function __construct(
        protected TrackingService $trackingService,
    ) {}

    public function index(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $events = $shipment->trackingEvents()->with(['location', 'creator:id,name,role'])->get();

        return $this->success($events, 'Tracking events retrieved successfully.');
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('addTracking', $shipment);

        $event = $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return $this->success($event->load(['location', 'creator:id,name,role']), 'Tracking event recorded successfully.', 201);
    }
}
