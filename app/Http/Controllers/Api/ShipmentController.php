<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Shipment\OverrideStatusRequest;
use App\Http\Requests\Shipment\StoreShipmentRequest;
use App\Http\Requests\Shipment\UpdateShipmentRequest;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends ApiController
{
    public function __construct(
        protected ShipmentService $shipmentService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Shipment::query()
            ->with(['customer:id,name,email,company_name', 'carrier:id,name,code,mode', 'originLocation', 'destinationLocation']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%")
                    ->orWhereHas('items', fn ($iq) => $iq->where('sku', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('current_status', $status);
        }

        if ($carrierId = $request->integer('carrier_id')) {
            $query->where('carrier_id', $carrierId);
        }

        if ($request->filled('is_delayed')) {
            $query->where('is_delayed', filter_var($request->input('is_delayed'), FILTER_VALIDATE_BOOLEAN));
        }

        $shipments = $query->latest()->paginate((int) $request->input('per_page', 15));

        return $this->paginated($shipments, 'Shipments retrieved successfully.');
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        Gate::authorize('create', Shipment::class);

        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return $this->success($shipment, 'Shipment created successfully.', 201);
    }

    public function show(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer:id,name,email,company_name',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents',
            'exceptions',
        ]);

        return $this->success($shipment, 'Shipment retrieved successfully.');
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('update', $shipment);

        $updated = $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

        return $this->success($updated, 'Shipment updated successfully.');
    }

    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('delete', $shipment);

        $this->shipmentService->deleteShipment($shipment, $request->user());

        return $this->success(null, 'Shipment deleted successfully.');
    }

    public function overrideStatus(OverrideStatusRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('overrideStatus', $shipment);

        $validated = $request->validated();

        $updated = $this->shipmentService->adminOverrideStatus(
            $shipment,
            $validated['status'],
            $validated['reason'],
            $request->user()
        );

        return $this->success($updated, 'Shipment status overridden by administrator.');
    }
}
