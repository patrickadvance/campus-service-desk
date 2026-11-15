<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ServiceRequests\UpdateServiceRequestStatus;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequests\UpdateServiceRequestStatusRequest;
use App\Http\Resources\StatusUpdateResource;
use App\Models\ServiceRequest;
use Illuminate\Http\JsonResponse;

class ServiceRequestStatusController extends Controller
{
    /**
     * Record a status change on a request.
     */
    public function store(UpdateServiceRequestStatusRequest $request, ServiceRequest $serviceRequest, UpdateServiceRequestStatus $updateServiceRequestStatus): JsonResponse
    {
        $statusUpdate = $updateServiceRequestStatus->handle(
            $serviceRequest,
            $request->user(),
            $request->enum('status', RequestStatus::class),
            $request->validated('comment'),
        );

        return (new StatusUpdateResource($statusUpdate->load('user')))
            ->response()
            ->setStatusCode(201);
    }
}
