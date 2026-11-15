<?php

namespace App\Policies;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Models\User;

class ServiceRequestPolicy
{
    /**
     * Determine whether the user can list service requests.
     *
     * Every role may open the listing; the query is scoped to what they may see.
     */
    public function viewAny(User $user): bool
    {
        return $user->roleType() !== null;
    }

    /**
     * Determine whether the user can view the service request.
     */
    public function view(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->isAdministrator()
            || $serviceRequest->requester_id === $user->id
            || $serviceRequest->isAssignedTo($user);
    }

    /**
     * Determine whether the user can raise a service request.
     */
    public function create(User $user): bool
    {
        return $user->isRequester();
    }

    /**
     * Determine whether the user can edit the details of the service request.
     *
     * Requesters may only edit a request before work on it has been scheduled.
     */
    public function update(User $user, ServiceRequest $serviceRequest): bool
    {
        if ($user->isAdministrator()) {
            return ! $serviceRequest->status->isClosed();
        }

        return $serviceRequest->requester_id === $user->id
            && $serviceRequest->status === RequestStatus::Pending;
    }

    /**
     * Determine whether the user can delete the service request.
     */
    public function delete(User $user, ServiceRequest $serviceRequest): bool
    {
        if ($user->isAdministrator()) {
            return true;
        }

        return $serviceRequest->requester_id === $user->id
            && $serviceRequest->status === RequestStatus::Pending;
    }

    /**
     * Determine whether the user can assign the request to a maintenance officer.
     */
    public function assign(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->isAdministrator() && ! $serviceRequest->status->isClosed();
    }

    /**
     * Determine whether the user can change the status of the service request.
     */
    public function updateStatus(User $user, ServiceRequest $serviceRequest): bool
    {
        return $serviceRequest->availableStatusesFor($user) !== [];
    }
}
