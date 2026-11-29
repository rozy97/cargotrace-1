<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Carrier\StoreCarrierRequest;
use App\Models\Carrier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarrierController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $carriers = Carrier::query()
            ->when($request->filled('mode'), fn ($q) => $q->where('mode', $request->string('mode')->toString()))
            ->orderBy('name')
            ->paginate((int) $request->input('per_page', 20));

        return $this->paginated($carriers, 'Carriers retrieved successfully.');
    }

    public function store(StoreCarrierRequest $request): JsonResponse
    {
        $carrier = Carrier::create($request->validated());

        return $this->success($carrier, 'Carrier created successfully.', 201);
    }
}
