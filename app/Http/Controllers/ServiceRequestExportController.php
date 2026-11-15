<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServiceRequestExportController extends Controller
{
    /**
     * Download the (filtered) request listing as a CSV file.
     */
    public function __invoke(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', ServiceRequest::class);

        $filters = array_filter($request->only(ServiceRequestController::FILTERS), fn (mixed $value): bool => is_string($value) && $value !== '');

        $query = ServiceRequest::query()
            ->visibleTo($request->user())
            ->filter($filters)
            ->with(['category', 'requester', 'currentAssignment.officer'])
            ->latest();

        ActivityLog::record('service_request.exported', 'Exported service requests to CSV.', properties: ['filters' => $filters]);

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                throw new RuntimeException('Unable to open the output stream for the CSV export.');
            }

            fputcsv($output, ['Reference', 'Title', 'Category', 'Location', 'Priority', 'Status', 'Requester', 'Assigned Officer', 'Submitted', 'Completed'], escape: '');

            foreach ($query->lazy(200) as $serviceRequest) {
                fputcsv($output, [
                    $serviceRequest->reference,
                    self::sanitize($serviceRequest->title),
                    $serviceRequest->category->name,
                    self::sanitize($serviceRequest->location),
                    $serviceRequest->priority->label(),
                    $serviceRequest->status->label(),
                    self::sanitize($serviceRequest->requester->name),
                    $serviceRequest->currentAssignment->officer->name ?? 'Unassigned',
                    $serviceRequest->created_at?->format('Y-m-d H:i'),
                    $serviceRequest->completed_at?->format('Y-m-d H:i') ?? '',
                ], escape: '');
            }

            fclose($output);
        }, 'service-requests-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Neutralise values that a spreadsheet would otherwise execute as a formula.
     */
    public static function sanitize(?string $value): string
    {
        $value ??= '';

        return in_array(substr($value, 0, 1), ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
