<?php

namespace App\Actions\ServiceRequests;

use App\Enums\RequestStatus;
use App\Enums\RoleType;
use App\Models\ActivityLog;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\ServiceRequestSubmitted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class CreateServiceRequest
{
    /**
     * Record a new service request, store its evidence and alert the administrators.
     *
     * @param  array{request_category_id: int, title: string, description: string, location: string, priority: string}  $attributes
     */
    public function handle(User $requester, array $attributes, ?UploadedFile $attachment = null): ServiceRequest
    {
        $serviceRequest = DB::transaction(function () use ($requester, $attributes, $attachment): ServiceRequest {
            $serviceRequest = $requester->serviceRequests()->create([
                'request_category_id' => $attributes['request_category_id'],
                'title' => $attributes['title'],
                'description' => $attributes['description'],
                'location' => $attributes['location'],
                'priority' => $attributes['priority'],
                'status' => RequestStatus::Pending,
                'attachment_path' => $attachment?->store('attachments'),
                'attachment_name' => $attachment?->getClientOriginalName(),
            ]);

            $serviceRequest->statusUpdates()->create([
                'user_id' => $requester->id,
                'from_status' => null,
                'to_status' => RequestStatus::Pending,
                'comment' => 'Request submitted.',
            ]);

            ActivityLog::record(
                'service_request.created',
                "Submitted service request {$serviceRequest->reference}.",
                $serviceRequest,
                user: $requester,
            );

            return $serviceRequest;
        });

        $serviceRequest->load(['requester', 'category']);

        Notification::send(
            User::query()->active()->withRole(RoleType::Administrator)->get(),
            new ServiceRequestSubmitted($serviceRequest),
        );

        return $serviceRequest;
    }
}
