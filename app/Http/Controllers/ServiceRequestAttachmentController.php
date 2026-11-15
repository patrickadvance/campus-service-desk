<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServiceRequestAttachmentController extends Controller
{
    /**
     * Stream the evidence file of a request to a user allowed to see the request.
     *
     * Files live on the private disk, so this route is the only way to reach them.
     */
    public function show(ServiceRequest $serviceRequest): StreamedResponse
    {
        Gate::authorize('view', $serviceRequest);

        abort_if($serviceRequest->attachment_path === null || Storage::missing($serviceRequest->attachment_path), 404);

        return Storage::response($serviceRequest->attachment_path, $serviceRequest->attachment_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
