<?php

namespace App\Actions\ServiceRequests;

use App\Enums\RequestStatus;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\ServiceRequest;
use App\Models\StatusUpdate;
use App\Models\User;
use App\Notifications\ServiceRequestAssigned;
use App\Notifications\ServiceRequestStatusChanged;
use Illuminate\Support\Facades\DB;

class AssignServiceRequest
{
    /**
     * Assign (or reassign) a service request to a maintenance officer.
     */
    public function handle(ServiceRequest $serviceRequest, User $officer, User $administrator, ?string $notes = null): Assignment
    {
        $previousOfficer = $serviceRequest->currentAssignment?->officer;

        /** @var array{0: Assignment, 1: StatusUpdate|null} $result */
        $result = DB::transaction(function () use ($serviceRequest, $officer, $administrator, $notes, $previousOfficer): array {
            $assignment = $serviceRequest->assignments()->create([
                'officer_id' => $officer->id,
                'assigned_by_id' => $administrator->id,
                'notes' => $notes,
            ]);

            $statusUpdate = null;

            if ($serviceRequest->status === RequestStatus::Pending) {
                $statusUpdate = $serviceRequest->statusUpdates()->create([
                    'user_id' => $administrator->id,
                    'from_status' => $serviceRequest->status,
                    'to_status' => RequestStatus::Assigned,
                    'comment' => "Assigned to {$officer->name}.",
                ]);

                $serviceRequest->update(['status' => RequestStatus::Assigned]);
            }

            ActivityLog::record(
                $previousOfficer ? 'service_request.reassigned' : 'service_request.assigned',
                $previousOfficer
                    ? "Reassigned {$serviceRequest->reference} from {$previousOfficer->name} to {$officer->name}."
                    : "Assigned {$serviceRequest->reference} to {$officer->name}.",
                $serviceRequest,
                ['officer_id' => $officer->id, 'previous_officer_id' => $previousOfficer?->id],
                $administrator,
            );

            return [$assignment, $statusUpdate];
        });

        [$assignment, $statusUpdate] = $result;

        $serviceRequest->unsetRelation('currentAssignment');
        $assignment->setRelation('serviceRequest', $serviceRequest);

        $officer->notify(new ServiceRequestAssigned($assignment));

        if ($statusUpdate !== null) {
            $statusUpdate->setRelation('serviceRequest', $serviceRequest);
            $serviceRequest->requester->notify(new ServiceRequestStatusChanged($statusUpdate));
        }

        return $assignment;
    }
}
