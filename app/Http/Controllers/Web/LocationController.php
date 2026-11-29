<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Location\StoreLocationRequest;
use App\Models\Location;
use App\Services\AuditLogService;
use App\Services\ExternalApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        protected ExternalApiService $externalApiService,
        protected AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        $locations = Location::orderBy('country')->orderBy('name')->paginate(15);

        return view('locations.index', [
            'locations' => $locations,
            'types' => Location::TYPES,
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        $location = Location::create($request->validated());

        $this->auditLogService->log('LOCATION_CREATED', $location, null, $location->toArray(), $request->user());

        return redirect()->route('locations.index')->with('success', "Location {$location->code} added.");
    }

    public function geocode(Request $request): JsonResponse
    {
        $request->validate(['query' => ['required', 'string', 'min:2', 'max:150']]);

        $result = $this->externalApiService->geocode($request->string('query')->toString());

        if (! $result) {
            return response()->json([
                'success' => false,
                'message' => 'Could not resolve coordinates from Nominatim. Please enter coordinates manually.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }
}
