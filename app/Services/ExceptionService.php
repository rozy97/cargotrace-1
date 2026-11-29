<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    public function __construct(
        protected AuditLogService $auditLogService,
    ) {}

    public function reportException(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $detectedAt = $data['detected_at'] ?? now();

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => $data['type'],
                'severity' => $data['severity'],
                'status' => ShipmentException::STATUS_OPEN,
                'title' => $data['title'],
                'description' => $data['description'],
                'detected_at' => $detectedAt,
                'reported_by' => $actor->id,
            ]);

            $latestEvent = $shipment->trackingEvents()->reorder('occurred_at', 'desc')->first();
            $eventTime = ($latestEvent && now()->lt($latestEvent->occurred_at))
                ? $latestEvent->occurred_at
                : now();

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => TrackingEvent::STATUS_EXCEPTION_LOGGED,
                'location_id' => $latestEvent?->location_id ?? $shipment->origin_location_id,
                'location_name' => $latestEvent?->location_name ?? $shipment->originLocation->name,
                'latitude' => $latestEvent?->latitude ?? $shipment->originLocation->latitude,
                'longitude' => $latestEvent?->longitude ?? $shipment->originLocation->longitude,
                'occurred_at' => $eventTime,
                'description' => "[{$exception->type} | {$exception->severity}] {$exception->title}: {$exception->description}",
                'created_by' => $actor->id,
            ]);

            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Exception Alert: {$shipment->shipment_number}",
                'message' => "{$exception->severity} {$exception->type}: {$exception->title}",
                'type' => Notification::TYPE_EXCEPTION_ALERT,
            ]);

            $this->auditLogService->log(
                action: 'EXCEPTION_REPORTED',
                auditable: $exception,
                oldValues: null,
                newValues: $exception->only(['shipment_id', 'type', 'severity', 'status', 'title']),
                actor: $actor,
            );

            return $exception;
        });
    }

    public function updateExceptionStatus(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor) {
            $oldValues = $exception->only(['status', 'resolution_notes']);

            $exception->status = $data['status'];
            if (array_key_exists('resolution_notes', $data)) {
                $exception->resolution_notes = $data['resolution_notes'];
            }

            if ($data['status'] === ShipmentException::STATUS_RESOLVED) {
                $exception->resolved_at = now();
                $exception->resolved_by = $actor->id;
            }

            $exception->save();

            $action = $data['status'] === ShipmentException::STATUS_RESOLVED
                ? 'EXCEPTION_RESOLVED'
                : 'EXCEPTION_UPDATED';

            $this->auditLogService->log(
                action: $action,
                auditable: $exception,
                oldValues: $oldValues,
                newValues: $exception->only(['status', 'resolution_notes', 'resolved_at']),
                actor: $actor,
            );

            if ($data['status'] === ShipmentException::STATUS_RESOLVED) {
                Notification::create([
                    'user_id' => $exception->shipment->customer_id,
                    'shipment_id' => $exception->shipment_id,
                    'title' => "Exception Resolved: {$exception->shipment->shipment_number}",
                    'message' => "Exception '{$exception->title}' has been marked as RESOLVED.",
                    'type' => Notification::TYPE_EXCEPTION_ALERT,
                ]);
            }

            return $exception->fresh(['reporter', 'resolver']);
        });
    }
}
