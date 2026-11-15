<?php

namespace App\Http\Controllers;

use App\Actions\ServiceRequests\AssignServiceRequest;
use App\Http\Requests\ServiceRequests\AssignServiceRequestRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ServiceRequestAssignmentController extends Controller
{
    /**
     * Assign (or reassign) a request to a maintenance officer.
     */
    public function store(AssignServiceRequestRequest $request, ServiceRequest $serviceRequest, AssignServiceRequest $assignServiceRequest): RedirectResponse
    {
        $officer = User::findOrFail($request->integer('officer_id'));

        $assignServiceRequest->handle($serviceRequest, $officer, $request->user(), $request->validated('notes'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$serviceRequest->reference} assigned to {$officer->name}."]);

        return to_route('service-requests.show', $serviceRequest);
    }
}
