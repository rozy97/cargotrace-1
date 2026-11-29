<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Carrier\StoreCarrierRequest;
use App\Models\Carrier;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        $carriers = Carrier::withCount('shipments')->orderBy('name')->paginate(15);

        return view('carriers.index', [
            'carriers' => $carriers,
            'modes' => Carrier::MODES,
        ]);
    }

    public function store(StoreCarrierRequest $request): RedirectResponse
    {
        $carrier = Carrier::create($request->validated());

        $this->auditLogService->log('CARRIER_CREATED', $carrier, null, $carrier->toArray(), $request->user());

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} added.");
    }

    public function toggleActive(Carrier $carrier): RedirectResponse
    {
        $old = $carrier->is_active;
        $carrier->update(['is_active' => ! $old]);

        $this->auditLogService->log('CARRIER_TOGGLED', $carrier, ['is_active' => $old], ['is_active' => $carrier->is_active]);

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->code} status updated.");
    }
}
