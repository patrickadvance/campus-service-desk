<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ServiceRequests\CreateServiceRequest;
use App\Http\Controllers\Controller;
use App\Http\Controllers\ServiceRequestController as WebServiceRequestController;
use App\Http\Requests\ServiceRequests\StoreServiceRequestRequest;
use App\Http\Requests\ServiceRequests\UpdateServiceRequestRequest;
use App\Http\Resources\ServiceRequestResource;
use App\Models\ActivityLog;
use App\Models\ServiceRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ServiceRequestController extends Controller
{
    /**
     * List the requests the user may see, with search, filters and pagination.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', ServiceRequest::class);

        $filters = array_filter($request->only(WebServiceRequestController::FILTERS), fn (mixed $value): bool => is_string($value) && $value !== '');
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return ServiceRequestResource::collection(
            ServiceRequest::query()
                ->visibleTo($request->user())
                ->filter($filters)
                ->with(['category', 'requester', 'currentAssignment.officer'])
                ->latest()
                ->latest('id')
                ->paginate($perPage)
                ->withQueryString(),
        );
    }

    /**
     * Submit a new service request (multipart/form-data when attaching evidence).
     */
    public function store(StoreServiceRequestRequest $request, CreateServiceRequest $createServiceRequest): JsonResponse
    {
        $serviceRequest = $createServiceRequest->handle(
            $request->user(),
            $request->serviceRequestAttributes(),
            $request->file('attachment'),
        );

        return (new ServiceRequestResource($serviceRequest->load(['category', 'requester', 'currentAssignment.officer', 'statusUpdates.user'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a request with its status history and assignments.
     */
    public function show(ServiceRequest $serviceRequest): ServiceRequestResource
    {
        Gate::authorize('view', $serviceRequest);

        return new ServiceRequestResource($serviceRequest->load([
            'category',
            'requester',
            'currentAssignment.officer',
            'assignments' => fn ($query) => $query->with(['officer', 'assignedBy'])->latest()->latest('id'),
            'statusUpdates' => fn ($query) => $query->with('user')->latest()->latest('id'),
        ]));
    }

    /**
     * Update the details of a request.
     */
    public function update(UpdateServiceRequestRequest $request, ServiceRequest $serviceRequest): ServiceRequestResource
    {
        $serviceRequest->fill($request->safe()->except('attachment'));

        if ($request->hasFile('attachment')) {
            if ($serviceRequest->attachment_path) {
                Storage::delete($serviceRequest->attachment_path);
            }

            $serviceRequest->fill([
                'attachment_path' => $request->file('attachment')->store('attachments'),
                'attachment_name' => $request->file('attachment')->getClientOriginalName(),
            ]);
        }

        $changes = array_keys($serviceRequest->getDirty());
        $serviceRequest->save();

        ActivityLog::record('service_request.updated', "Updated the details of {$serviceRequest->reference}.", $serviceRequest, ['changed' => $changes]);

        return new ServiceRequestResource($serviceRequest->load(['category', 'requester', 'currentAssignment.officer']));
    }

    /**
     * Delete a request.
     */
    public function destroy(ServiceRequest $serviceRequest): JsonResponse
    {
        Gate::authorize('delete', $serviceRequest);

        if ($serviceRequest->attachment_path) {
            Storage::delete($serviceRequest->attachment_path);
        }

        $serviceRequest->delete();

        ActivityLog::record('service_request.deleted', "Deleted service request {$serviceRequest->reference}.", properties: ['reference' => $serviceRequest->reference]);

        return response()->json(null, 204);
    }
}
