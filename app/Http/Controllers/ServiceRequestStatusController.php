<?php

namespace App\Http\Controllers;

use App\Actions\ServiceRequests\UpdateServiceRequestStatus;
use App\Enums\RequestStatus;
use App\Http\Requests\ServiceRequests\UpdateServiceRequestStatusRequest;
use App\Models\ServiceRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ServiceRequestStatusController extends Controller
{
    /**
     * Record a status change (progress update, completion or cancellation).
     */
    public function store(UpdateServiceRequestStatusRequest $request, ServiceRequest $serviceRequest, UpdateServiceRequestStatus $updateServiceRequestStatus): RedirectResponse
    {
        $status = $request->enum('status', RequestStatus::class);

        $updateServiceRequestStatus->handle($serviceRequest, $request->user(), $status, $request->validated('comment'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$serviceRequest->reference} marked as {$status->label()}."]);

        return to_route('service-requests.show', $serviceRequest);
    }
}
