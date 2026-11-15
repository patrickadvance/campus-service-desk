<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ServiceRequests\AssignServiceRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequests\AssignServiceRequestRequest;
use App\Http\Resources\AssignmentResource;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class ServiceRequestAssignmentController extends Controller
{
    /**
     * Assign (or reassign) a request to a maintenance officer.
     */
    public function store(AssignServiceRequestRequest $request, ServiceRequest $serviceRequest, AssignServiceRequest $assignServiceRequest): JsonResponse
    {
        $assignment = $assignServiceRequest->handle(
            $serviceRequest,
            User::findOrFail($request->integer('officer_id')),
            $request->user(),
            $request->validated('notes'),
        );

        return (new AssignmentResource($assignment->load(['officer', 'assignedBy'])))
            ->response()
            ->setStatusCode(201);
    }
}
