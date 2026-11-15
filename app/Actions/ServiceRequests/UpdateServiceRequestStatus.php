<?php

namespace App\Actions\ServiceRequests;

use App\Enums\RequestStatus;
use App\Models\ActivityLog;
use App\Models\ServiceRequest;
use App\Models\StatusUpdate;
use App\Models\User;
use App\Notifications\ServiceRequestStatusChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateServiceRequestStatus
{
    /**
     * Move a service request to a new status and keep the requester informed.
     *
     * @throws ValidationException when the user may not make this transition.
     */
    public function handle(ServiceRequest $serviceRequest, User $user, RequestStatus $status, ?string $comment = null): StatusUpdate
    {
        if (! in_array($status, $serviceRequest->availableStatusesFor($user), true)) {
            throw ValidationException::withMessages([
                'status' => "A request that is {$serviceRequest->status->label()} cannot be moved to {$status->label()}.",
            ]);
        }

        $statusUpdate = DB::transaction(function () use ($serviceRequest, $user, $status, $comment): StatusUpdate {
            $statusUpdate = $serviceRequest->statusUpdates()->create([
                'user_id' => $user->id,
                'from_status' => $serviceRequest->status,
                'to_status' => $status,
                'comment' => $comment,
            ]);

            $serviceRequest->update([
                'status' => $status,
                'completed_at' => $status === RequestStatus::Completed ? now() : null,
                'resolution_notes' => $status === RequestStatus::Completed ? $comment : $serviceRequest->resolution_notes,
            ]);

            ActivityLog::record(
                'service_request.status_changed',
                "Changed {$serviceRequest->reference} from {$statusUpdate->from_status?->label()} to {$status->label()}.",
                $serviceRequest,
                ['from' => $statusUpdate->from_status?->value, 'to' => $status->value],
                $user,
            );

            return $statusUpdate;
        });

        $statusUpdate->setRelation('serviceRequest', $serviceRequest);

        if ($serviceRequest->requester_id !== $user->id) {
            $serviceRequest->requester->notify(new ServiceRequestStatusChanged($statusUpdate));
        }

        return $statusUpdate;
    }
}
