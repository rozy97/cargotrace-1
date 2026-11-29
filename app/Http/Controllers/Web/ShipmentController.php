<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exception\StoreExceptionRequest;
use App\Http\Requests\Exception\UpdateExceptionRequest;
use App\Http\Requests\Shipment\OverrideStatusRequest;
use App\Http\Requests\Shipment\StoreShipmentRequest;
use App\Http\Requests\Shipment\UpdateShipmentRequest;
use App\Http\Requests\Tracking\StoreTrackingEventRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ExceptionService;
use App\Services\ExternalApiService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService,
        protected ExceptionService $exceptionService,
        protected ExternalApiService $externalApiService,
    ) {}

    public function index(Request $request): View
    {
        $query = $this->buildFilteredQuery($request);

        $sortField = in_array($request->input('sort'), ['shipment_number', 'expected_arrival_at', 'delay_hours', 'created_at'], true)
            ? $request->input('sort')
            : 'created_at';
        $sortDir = $request->input('dir') === 'asc' ? 'asc' : 'desc';

        $shipments = $query->orderBy($sortField, $sortDir)->paginate(10)->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'statuses' => Shipment::STATUSES,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $shipments = $this->buildFilteredQuery($request)
            ->latest('created_at')
            ->get();

        $filename = 'cargotrace-shipments-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($shipments) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Shipment No',
                'Customer',
                'Carrier',
                'Origin',
                'Destination',
                'Cargo Type',
                'Status',
                'Expected Arrival',
                'Estimated Arrival',
                'Delayed',
                'Delay Hours',
                'Delay Severity',
            ]);

            foreach ($shipments as $shipment) {
                fputcsv($handle, [
                    $shipment->shipment_number,
                    $shipment->customer?->name ?? '-',
                    $shipment->carrier?->name ?? '-',
                    ($shipment->originLocation?->code ?? '') . ' - ' . ($shipment->originLocation?->city ?? ''),
                    ($shipment->destinationLocation?->code ?? '') . ' - ' . ($shipment->destinationLocation?->city ?? ''),
                    $shipment->cargo_type,
                    $shipment->current_status,
                    $shipment->expected_arrival_at?->toDateTimeString() ?? '',
                    $shipment->estimated_arrival_at?->toDateTimeString() ?? '',
                    $shipment->is_delayed ? 'YES' : 'NO',
                    $shipment->delay_hours,
                    $shipment->delay_severity ?? 'NONE',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Build a role-scoped, filtered shipment query shared by index and CSV export.
     */
    protected function buildFilteredQuery(Request $request)
    {
        $user = $request->user();

        $query = Shipment::query()
            ->with(['customer', 'carrier', 'originLocation', 'destinationLocation']);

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

        if ($originId = $request->integer('origin_location_id')) {
            $query->where('origin_location_id', $originId);
        }

        if ($destId = $request->integer('destination_location_id')) {
            $query->where('destination_location_id', $destId);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('expected_arrival_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('expected_arrival_at', '<=', $dateTo);
        }

        if ($request->filled('delay_status')) {
            $delayed = $request->input('delay_status') === 'delayed';
            $query->where('is_delayed', $delayed);
        }

        return $query;
    }

    public function create(): View
    {
        Gate::authorize('create', Shipment::class);

        return view('shipments.create', [
            'customers' => User::where('role', User::ROLE_CUSTOMER)->orderBy('name')->get(),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Shipment::class);

        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} created successfully.");
    }

    public function show(Shipment $shipment): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.creator',
            'trackingEvents.location',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        $latestWithCoords = $shipment->trackingEvents
            ->filter(fn ($event) => $event->latitude !== null && $event->longitude !== null)
            ->last();

        $weatherLat = $latestWithCoords?->latitude ?? $shipment->destinationLocation->latitude;
        $weatherLon = $latestWithCoords?->longitude ?? $shipment->destinationLocation->longitude;
        $weatherLabel = $latestWithCoords?->location_name ?? $shipment->destinationLocation->name;

        $weather = $this->externalApiService->getWeather((float) $weatherLat, (float) $weatherLon);

        return view('shipments.show', [
            'shipment' => $shipment,
            'weather' => $weather,
            'weatherLocationLabel' => $weatherLabel,
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function edit(Shipment $shipment): View
    {
        Gate::authorize('update', $shipment);

        return view('shipments.edit', [
            'shipment' => $shipment,
            'customers' => User::where('role', User::ROLE_CUSTOMER)->orderBy('name')->get(),
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} updated and ETA recalculated.");
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $this->shipmentService->deleteShipment($shipment, $request->user());

        return redirect()
            ->route('shipments.index')
            ->with('success', "Shipment {$number} deleted.");
    }

    public function storeTracking(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('addTracking', $shipment);

        $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Tracking event recorded.');
    }

    public function storeException(StoreExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('manageException', $shipment);

        $this->exceptionService->reportException($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Shipment exception logged.');
    }

    public function updateException(UpdateExceptionRequest $request, ShipmentException $exception): RedirectResponse
    {
        Gate::authorize('manageException', $exception->shipment);

        $this->exceptionService->updateExceptionStatus($exception, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $exception->shipment_id)
            ->with('success', 'Exception status updated.');
    }

    public function overrideStatus(OverrideStatusRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('overrideStatus', $shipment);

        $validated = $request->validated();

        $this->shipmentService->adminOverrideStatus(
            $shipment,
            $validated['status'],
            $validated['reason'],
            $request->user()
        );

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Administrator status override recorded in audit logs.');
    }
}
