<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        protected EtaService $etaService,
        protected AuditLogService $auditLogService,
    ) {}

    public function generateShipmentNumber(): string
    {
        $prefix = 'CT-'.now()->format('Ymd').'-';

        do {
            $candidate = $prefix.strtoupper(Str::random(4));
        } while (Shipment::query()->where('shipment_number', $candidate)->exists());

        return $candidate;
    }

    public function createShipment(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $shipment = Shipment::create([
                'shipment_number' => $data['shipment_number'] ?? $this->generateShipmentNumber(),
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $data['origin_location_id'],
                'destination_location_id' => $data['destination_location_id'],
                'cargo_type' => $data['cargo_type'],
                'total_weight_kg' => $data['total_weight_kg'],
                'total_volume_cbm' => $data['total_volume_cbm'],
                'expected_departure_at' => $data['expected_departure_at'],
                'expected_arrival_at' => $data['expected_arrival_at'],
                'estimated_arrival_at' => $data['estimated_arrival_at'] ?? $data['expected_arrival_at'],
                'current_status' => Shipment::STATUS_CREATED,
                'notes' => $data['notes'] ?? null,
            ]);

            if (! empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    $shipment->items()->create([
                        'sku' => $item['sku'],
                        'description' => $item['description'],
                        'quantity' => $item['quantity'],
                        'weight_kg' => $item['weight_kg'],
                        'volume_cbm' => $item['volume_cbm'],
                        'hs_code' => $item['hs_code'] ?? null,
                    ]);
                }
            }

            $shipment = $this->etaService->recalculateAndSave($shipment, notifyOnThreshold: true);

            $origin = Location::find($shipment->origin_location_id);

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => Shipment::STATUS_CREATED,
                'location_id' => $origin?->id,
                'location_name' => $origin ? "{$origin->name} ({$origin->code})" : 'Origin Facility',
                'latitude' => $origin?->latitude,
                'longitude' => $origin?->longitude,
                'occurred_at' => now(),
                'description' => 'Shipment record created and registered in CargoTrace.',
                'created_by' => $actor->id,
            ]);

            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "New Shipment Created: {$shipment->shipment_number}",
                'message' => "Your shipment {$shipment->shipment_number} has been created and is awaiting booking.",
                'type' => Notification::TYPE_STATUS_UPDATE,
            ]);

            $this->auditLogService->log(
                action: 'SHIPMENT_CREATED',
                auditable: $shipment,
                oldValues: null,
                newValues: $shipment->only(['shipment_number', 'customer_id', 'carrier_id', 'current_status']),
                actor: $actor,
            );

            return $shipment->load(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items']);
        });
    }

    public function updateShipment(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $oldValues = $shipment->only([
                'carrier_id',
                'expected_departure_at',
                'expected_arrival_at',
                'estimated_arrival_at',
                'cargo_type',
                'total_weight_kg',
                'total_volume_cbm',
                'notes',
            ]);

            $shipment->fill(collect($data)->only([
                'customer_id',
                'carrier_id',
                'origin_location_id',
                'destination_location_id',
                'cargo_type',
                'total_weight_kg',
                'total_volume_cbm',
                'expected_departure_at',
                'expected_arrival_at',
                'estimated_arrival_at',
                'notes',
            ])->toArray());

            $shipment->save();
            $shipment = $this->etaService->recalculateAndSave($shipment, notifyOnThreshold: true);

            $this->auditLogService->log(
                action: 'SHIPMENT_UPDATED',
                auditable: $shipment,
                oldValues: $oldValues,
                newValues: $shipment->only(array_keys($oldValues)),
                actor: $actor,
            );

            return $shipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items']);
        });
    }

    /**
     * Validate and execute a strict sequential status transition.
     *
     * @throws ValidationException
     */
    public function transitionStatus(Shipment $shipment, string $targetStatus, User $actor): Shipment
    {
        if ($shipment->current_status === Shipment::STATUS_DELIVERED) {
            throw ValidationException::withMessages([
                'status' => ['Terminal status DELIVERED is permanently locked. Only an Administrator can perform a Special Override.'],
            ]);
        }

        if (! $shipment->canTransitionTo($targetStatus)) {
            $allowed = implode(', ', Shipment::ALLOWED_TRANSITIONS[$shipment->current_status] ?? []);

            throw ValidationException::withMessages([
                'status' => ["Invalid status transition from {$shipment->current_status} to {$targetStatus}. Allowed next status: {$allowed}."],
            ]);
        }

        return DB::transaction(function () use ($shipment, $targetStatus, $actor) {
            $oldStatus = $shipment->current_status;
            $shipment->current_status = $targetStatus;

            if ($targetStatus === Shipment::STATUS_DELIVERED && ! $shipment->actual_delivery_at) {
                $shipment->actual_delivery_at = now();
            }

            $shipment->save();

            $this->auditLogService->log(
                action: 'STATUS_UPDATED',
                auditable: $shipment,
                oldValues: ['current_status' => $oldStatus],
                newValues: ['current_status' => $targetStatus],
                actor: $actor,
            );

            return $shipment;
        });
    }

    /**
     * Special Admin Override for locked or non-sequential status corrections.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function adminOverrideStatus(Shipment $shipment, string $targetStatus, string $reason, User $admin): Shipment
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Only Administrators may perform a status override.');
        }

        if (! in_array($targetStatus, Shipment::STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => ['Invalid target shipment status.'],
            ]);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => ['An override reason is mandatory for audit compliance.'],
            ]);
        }

        return DB::transaction(function () use ($shipment, $targetStatus, $reason, $admin) {
            $oldStatus = $shipment->current_status;
            $shipment->current_status = $targetStatus;

            if ($targetStatus === Shipment::STATUS_DELIVERED) {
                $shipment->actual_delivery_at = $shipment->actual_delivery_at ?? now();
            } else {
                $shipment->actual_delivery_at = null;
            }

            $shipment->save();

            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Status Override: {$shipment->shipment_number}",
                'message' => "Administrator updated status from {$oldStatus} to {$targetStatus}. Reason: {$reason}",
                'type' => Notification::TYPE_STATUS_UPDATE,
            ]);

            $this->auditLogService->log(
                action: 'ADMIN_STATUS_OVERRIDE',
                auditable: $shipment,
                oldValues: ['current_status' => $oldStatus],
                newValues: ['current_status' => $targetStatus, 'reason' => $reason],
                actor: $admin,
            );

            return $shipment->fresh();
        });
    }

    public function deleteShipment(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor) {
            $this->auditLogService->log(
                action: 'SHIPMENT_DELETED',
                auditable: $shipment,
                oldValues: $shipment->only(['shipment_number', 'current_status', 'customer_id']),
                newValues: null,
                actor: $actor,
            );

            $shipment->delete();
        });
    }
}
