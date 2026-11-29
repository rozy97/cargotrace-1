<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ShipmentException;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = ShipmentException::query()
            ->with(['shipment.carrier', 'shipment.originLocation', 'shipment.destinationLocation']);

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('shipment', fn ($sq) => $sq->where('shipment_number', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($severity = $request->string('severity')->trim()->toString()) {
            $query->where('severity', $severity);
        }

        if ($type = $request->string('type')->trim()->toString()) {
            $query->where('type', $type);
        }

        $exceptions = $query
            ->orderByRaw("CASE severity WHEN 'CRITICAL' THEN 1 WHEN 'HIGH' THEN 2 WHEN 'MEDIUM' THEN 3 ELSE 4 END")
            ->latest('detected_at')
            ->paginate(12)
            ->withQueryString();

        return view('exceptions.index', [
            'exceptions' => $exceptions,
            'types' => ShipmentException::TYPES,
            'statuses' => [
                ShipmentException::STATUS_OPEN,
                ShipmentException::STATUS_INVESTIGATING,
                ShipmentException::STATUS_RESOLVED,
            ],
            'severities' => ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'],
        ]);
    }
}
