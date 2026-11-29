<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        protected ShipmentService $shipmentService,
    ) {}

    /**
     * Append an immutable historical tracking event and optionally advance shipment status.
     *
     * @throws ValidationException
     */
    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        $occurredAt = Carbon::parse($data['occurred_at']);

        $latestEvent = $shipment->trackingEvents()->reorder('occurred_at', 'desc')->orderBy('id', 'desc')->first();

        if ($latestEvent && $occurredAt->lt($latestEvent->occurred_at)) {
            throw ValidationException::withMessages([
                'occurred_at' => [
                    "Event timestamp ({$occurredAt->toDateTimeString()}) cannot be earlier than the latest recorded event ({$latestEvent->occurred_at->toDateTimeString()}).",
                ],
            ]);
        }

        return DB::transaction(function () use ($shipment, $data, $occurredAt, $actor) {
            $status = $data['status'];
            $location = ! empty($data['location_id']) ? Location::find($data['location_id']) : null;
            $locationName = $data['location_name'] ?? ($location ? "{$location->name} ({$location->code})" : 'Unknown Location');

            if ($status !== TrackingEvent::STATUS_EXCEPTION_LOGGED && $status !== $shipment->current_status) {
                $this->shipmentService->transitionStatus($shipment, $status, $actor);

                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $shipment->id,
                    'title' => "Shipment {$shipment->shipment_number}: {$status}",
                    'message' => "Status updated to {$status} at {$locationName}.",
                    'type' => Notification::TYPE_STATUS_UPDATE,
                ]);
            }

            return TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => $status,
                'location_id' => $location?->id,
                'location_name' => $locationName,
                'latitude' => $data['latitude'] ?? $location?->latitude,
                'longitude' => $data['longitude'] ?? $location?->longitude,
                'occurred_at' => $occurredAt,
                'description' => $data['description'],
                'created_by' => $actor->id,
            ]);
        });
    }
}
