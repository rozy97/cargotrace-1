<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Location\StoreLocationRequest;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $locations = Location::query()
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->orderBy('name')
            ->paginate((int) $request->input('per_page', 20));

        return $this->paginated($locations, 'Locations retrieved successfully.');
    }

    public function store(StoreLocationRequest $request): JsonResponse
    {
        $location = Location::create($request->validated());

        return $this->success($location, 'Location created successfully.', 201);
    }
}
