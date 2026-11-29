<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Exception\StoreExceptionRequest;
use App\Http\Requests\Exception\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends ApiController
{
    public function __construct(
        protected ExceptionService $exceptionService,
    ) {}

    public function index(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $exceptions = $shipment->exceptions()->with(['reporter:id,name', 'resolver:id,name'])->get();

        return $this->success($exceptions, 'Shipment exceptions retrieved successfully.');
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('manageException', $shipment);

        $exception = $this->exceptionService->reportException($shipment, $request->validated(), $request->user());

        return $this->success($exception, 'Shipment exception reported successfully.', 201);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception): JsonResponse
    {
        Gate::authorize('manageException', $exception->shipment);

        $updated = $this->exceptionService->updateExceptionStatus($exception, $request->validated(), $request->user());

        return $this->success($updated, 'Shipment exception updated successfully.');
    }
}
