<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Compute live operational KPIs and chart datasets directly from database.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getMetrics(User $user, array $filters = []): array
    {
        $baseQuery = Shipment::query();

        if ($user->isCustomer()) {
            $baseQuery->where('customer_id', $user->id);
        }

        $totalShipments = (clone $baseQuery)->count();
        $inTransitCount = (clone $baseQuery)->where('current_status', Shipment::STATUS_IN_TRANSIT)->count();
        $deliveredCount = (clone $baseQuery)->where('current_status', Shipment::STATUS_DELIVERED)->count();
        $delayedCount = (clone $baseQuery)->where('is_delayed', true)->count();

        $onTimeDeliveredCount = (clone $baseQuery)
            ->where('current_status', Shipment::STATUS_DELIVERED)
            ->where('is_delayed', false)
            ->count();

        $onTimeDeliveryRate = $deliveredCount > 0
            ? round(($onTimeDeliveredCount / $deliveredCount) * 100, 1)
            : ($totalShipments > 0 ? round((($totalShipments - $delayedCount) / $totalShipments) * 100, 1) : 100.0);

        $avgDelayHours = round((float) ((clone $baseQuery)->where('is_delayed', true)->avg('delay_hours') ?? 0), 2);
        $delayRate = $totalShipments > 0 ? round(($delayedCount / $totalShipments) * 100, 1) : 0.0;

        $exceptionBase = ShipmentException::query()
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($sq) => $sq->where('customer_id', $user->id)));

        $totalExceptionsCount = (clone $exceptionBase)->count();
        $openExceptionsCount = (clone $exceptionBase)
            ->whereIn('status', [ShipmentException::STATUS_OPEN, ShipmentException::STATUS_INVESTIGATING])
            ->count();
        $exceptionRate = $totalShipments > 0
            ? round(((clone $baseQuery)->whereHas('exceptions')->count() / $totalShipments) * 100, 1)
            : 0.0;

        $resolvedExceptions = (clone $exceptionBase)
            ->where('status', ShipmentException::STATUS_RESOLVED)
            ->whereNotNull('resolved_at')
            ->get(['detected_at', 'resolved_at']);

        $avgExceptionResolutionHours = $resolvedExceptions->isNotEmpty()
            ? round($resolvedExceptions->avg(fn ($ex) => $ex->detected_at->diffInMinutes($ex->resolved_at) / 60), 2)
            : 0.0;

        // Chart 1: Shipment distribution by status
        $statusCountsRaw = (clone $baseQuery)
            ->select('current_status', DB::raw('COUNT(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status')
            ->toArray();

        $statusDistribution = [];
        foreach (Shipment::STATUSES as $status) {
            $statusDistribution[$status] = (int) ($statusCountsRaw[$status] ?? 0);
        }

        // Chart 2: Shipment performance by carrier
        $carrierStats = Carrier::query()
            ->whereHas('shipments', fn ($q) => $user->isCustomer() ? $q->where('customer_id', $user->id) : $q)
            ->withCount([
                'shipments as total_shipments' => fn ($q) => $user->isCustomer() ? $q->where('customer_id', $user->id) : $q,
                'shipments as delayed_shipments' => fn ($q) => $q->where('is_delayed', true)->when($user->isCustomer(), fn ($sq) => $sq->where('customer_id', $user->id)),
            ])
            ->orderByDesc('total_shipments')
            ->get()
            ->map(function ($carrier) use ($delayedCount) {
                $carrierDelayRate = $carrier->total_shipments > 0
                    ? round(($carrier->delayed_shipments / $carrier->total_shipments) * 100, 1)
                    : 0.0;
                $delayShare = $delayedCount > 0
                    ? round(($carrier->delayed_shipments / $delayedCount) * 100, 1)
                    : 0.0;

                return [
                    'name' => $carrier->code,
                    'full_name' => $carrier->name,
                    'total' => $carrier->total_shipments,
                    'on_time' => max(0, $carrier->total_shipments - $carrier->delayed_shipments),
                    'delayed' => $carrier->delayed_shipments,
                    'delay_rate' => $carrierDelayRate,
                    'delay_share' => $delayShare,
                ];
            })
            ->values();

        // Priority open/investigating exceptions
        $priorityExceptions = ShipmentException::query()
            ->with(['shipment.carrier', 'shipment.originLocation', 'shipment.destinationLocation'])
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($sq) => $sq->where('customer_id', $user->id)))
            ->whereIn('status', [ShipmentException::STATUS_OPEN, ShipmentException::STATUS_INVESTIGATING])
            ->orderByRaw("CASE severity WHEN 'CRITICAL' THEN 1 WHEN 'HIGH' THEN 2 WHEN 'MEDIUM' THEN 3 ELSE 4 END")
            ->orderByDesc('detected_at')
            ->limit(6)
            ->get();

        // Recent shipments table (supports optional quick filter on dashboard)
        $recentShipmentsQuery = (clone $baseQuery)
            ->with(['customer', 'carrier', 'originLocation', 'destinationLocation']);

        if (! empty($filters['status'])) {
            $recentShipmentsQuery->where('current_status', $filters['status']);
        }
        if (($filters['delay_status'] ?? null) === 'delayed') {
            $recentShipmentsQuery->where('is_delayed', true);
        } elseif (($filters['delay_status'] ?? null) === 'on_time') {
            $recentShipmentsQuery->where('is_delayed', false);
        }

        $recentShipments = $recentShipmentsQuery
            ->latest('updated_at')
            ->limit(8)
            ->get();

        // Map corridors for Dashboard Shipment Map
        $mapShipments = $this->getMapShipments($user);

        return [
            'kpis' => [
                'total_shipments' => $totalShipments,
                'in_transit' => $inTransitCount,
                'delivered' => $deliveredCount,
                'delayed' => $delayedCount,
                'open_exceptions' => $openExceptionsCount,
                'total_exceptions' => $totalExceptionsCount,
                'on_time_delivery_rate' => $onTimeDeliveryRate,
                'delay_rate' => $delayRate,
                'exception_rate' => $exceptionRate,
                'avg_delay_hours' => $avgDelayHours,
                'avg_exception_resolution_hours' => $avgExceptionResolutionHours,
            ],
            'status_distribution' => $statusDistribution,
            'carrier_performance' => $carrierStats,
            'priority_exceptions' => $priorityExceptions,
            'recent_shipments' => $recentShipments,
            'map_shipments' => $mapShipments,
        ];
    }

    /**
     * Build live map corridor payloads (origin, waypoints, current position, destination).
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public function getMapShipments(User $user, string $scope = 'all')
    {
        $query = Shipment::query()
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id))
            ->with([
                'carrier:id,name,code',
                'originLocation',
                'destinationLocation',
                'trackingEvents' => fn ($q) => $q->orderBy('occurred_at'),
            ])
            ->whereHas('originLocation', fn ($q) => $q->whereNotNull('latitude')->whereNotNull('longitude'))
            ->whereHas('destinationLocation', fn ($q) => $q->whereNotNull('latitude')->whereNotNull('longitude'));

        if ($scope === 'active') {
            $query->whereIn('current_status', [Shipment::STATUS_PICKED_UP, Shipment::STATUS_IN_TRANSIT]);
        } elseif ($scope === 'delayed') {
            $query->where('is_delayed', true);
        }

        return $query
            ->latest('updated_at')
            ->limit(16)
            ->get()
            ->map(function (Shipment $shipment) {
                $waypoints = $shipment->trackingEvents
                    ->filter(fn ($e) => $e->latitude !== null && $e->longitude !== null)
                    ->map(fn ($e) => [
                        'lat' => (float) $e->latitude,
                        'lng' => (float) $e->longitude,
                        'location' => $e->location_name,
                        'status' => $e->status,
                        'occurred_at' => $e->occurred_at?->format('Y-m-d H:i'),
                    ])
                    ->values();

                $latestEvent = $waypoints->last();

                return [
                    'id' => $shipment->id,
                    'shipment_number' => $shipment->shipment_number,
                    'carrier' => $shipment->carrier?->name ?? '-',
                    'status' => $shipment->current_status,
                    'is_delayed' => $shipment->is_delayed,
                    'eta' => ($shipment->estimated_arrival_at ?? $shipment->expected_arrival_at)?->format('Y-m-d H:i') ?? '-',
                    'url' => route('shipments.show', $shipment),
                    'origin' => [
                        'code' => $shipment->originLocation->code,
                        'city' => $shipment->originLocation->city,
                        'lat' => (float) $shipment->originLocation->latitude,
                        'lng' => (float) $shipment->originLocation->longitude,
                    ],
                    'destination' => [
                        'code' => $shipment->destinationLocation->code,
                        'city' => $shipment->destinationLocation->city,
                        'lat' => (float) $shipment->destinationLocation->latitude,
                        'lng' => (float) $shipment->destinationLocation->longitude,
                    ],
                    'waypoints' => $waypoints,
                    'current' => $latestEvent,
                ];
            })
            ->values();
    }
}
