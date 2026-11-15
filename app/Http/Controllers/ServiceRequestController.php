<?php

namespace App\Http\Controllers;

use App\Actions\ServiceRequests\CreateServiceRequest;
use App\Enums\RequestPriority;
use App\Enums\RequestStatus;
use App\Http\Requests\ServiceRequests\StoreServiceRequestRequest;
use App\Http\Requests\ServiceRequests\UpdateServiceRequestRequest;
use App\Http\Resources\RequestCategoryResource;
use App\Http\Resources\ServiceRequestResource;
use App\Models\ActivityLog;
use App\Models\RequestCategory;
use App\Models\ServiceRequest;
use App\Support\ServiceDeskStatistics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ServiceRequestController extends Controller
{
    /**
     * The query-string filters accepted by the request listing.
     */
    public const FILTERS = ['search', 'status', 'priority', 'category', 'officer', 'from', 'to'];

    /**
     * List and search the requests the user is allowed to see (the tracking page).
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ServiceRequest::class);

        $user = $request->user();
        $filters = array_filter($request->only(self::FILTERS), fn (mixed $value): bool => is_string($value) && $value !== '');

        $serviceRequests = ServiceRequest::query()
            ->visibleTo($user)
            ->filter($filters)
            ->with(['category', 'requester', 'currentAssignment.officer'])
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('service-requests/Index', [
            'serviceRequests' => ServiceRequestResource::collection($serviceRequests),
            'filters' => (object) $filters,
            'categories' => RequestCategoryResource::collection(RequestCategory::query()->orderBy('name')->get())->resolve(),
            'statuses' => RequestStatus::options(),
            'priorities' => RequestPriority::options(),
            'officers' => $user->isAdministrator() ? $this->officerOptions() : [],
            'can' => [
                'create' => $user->can('create', ServiceRequest::class),
            ],
        ]);
    }

    /**
     * Show the service request submission form.
     */
    public function create(): Response
    {
        Gate::authorize('create', ServiceRequest::class);

        return Inertia::render('service-requests/Create', $this->formOptions());
    }

    /**
     * Store a newly submitted service request.
     */
    public function store(StoreServiceRequestRequest $request, CreateServiceRequest $createServiceRequest): RedirectResponse
    {
        $serviceRequest = $createServiceRequest->handle(
            $request->user(),
            $request->serviceRequestAttributes(),
            $request->file('attachment'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => "Request {$serviceRequest->reference} submitted. We'll notify you as it progresses."]);

        return to_route('service-requests.show', $serviceRequest);
    }

    /**
     * Show the details, assignment and status history of a request.
     */
    public function show(Request $request, ServiceRequest $serviceRequest): Response
    {
        Gate::authorize('view', $serviceRequest);

        $user = $request->user();

        $serviceRequest->load([
            'category',
            'requester',
            'currentAssignment.officer',
            'assignments' => fn ($query) => $query->with(['officer', 'assignedBy'])->latest()->latest('id'),
            'statusUpdates' => fn ($query) => $query->with('user')->latest()->latest('id'),
        ]);

        $canAssign = $user->can('assign', $serviceRequest);

        return Inertia::render('service-requests/Show', [
            'serviceRequest' => (new ServiceRequestResource($serviceRequest))->resolve(),
            'availableStatuses' => array_map(
                fn (RequestStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                $serviceRequest->availableStatusesFor($user),
            ),
            'officers' => $canAssign ? $this->officerOptions() : [],
            'can' => [
                'update' => $user->can('update', $serviceRequest),
                'delete' => $user->can('delete', $serviceRequest),
                'assign' => $canAssign,
                'updateStatus' => $user->can('updateStatus', $serviceRequest),
            ],
        ]);
    }

    /**
     * Show the form for editing a request.
     */
    public function edit(ServiceRequest $serviceRequest): Response
    {
        Gate::authorize('update', $serviceRequest);

        return Inertia::render('service-requests/Edit', [
            ...$this->formOptions(),
            'serviceRequest' => (new ServiceRequestResource($serviceRequest->load('category')))->resolve(),
        ]);
    }

    /**
     * Update the details of a request.
     */
    public function update(UpdateServiceRequestRequest $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $serviceRequest->fill($request->safe()->except('attachment'));

        if ($request->hasFile('attachment')) {
            $previousAttachment = $serviceRequest->attachment_path;

            $serviceRequest->fill([
                'attachment_path' => $request->file('attachment')->store('attachments'),
                'attachment_name' => $request->file('attachment')->getClientOriginalName(),
            ]);

            if ($previousAttachment) {
                Storage::delete($previousAttachment);
            }
        }

        $changes = array_keys($serviceRequest->getDirty());
        $serviceRequest->save();

        ActivityLog::record('service_request.updated', "Updated the details of {$serviceRequest->reference}.", $serviceRequest, ['changed' => $changes]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Request updated.']);

        return to_route('service-requests.show', $serviceRequest);
    }

    /**
     * Delete a request and its evidence file.
     */
    public function destroy(ServiceRequest $serviceRequest): RedirectResponse
    {
        Gate::authorize('delete', $serviceRequest);

        if ($serviceRequest->attachment_path) {
            Storage::delete($serviceRequest->attachment_path);
        }

        $serviceRequest->delete();

        ActivityLog::record('service_request.deleted', "Deleted service request {$serviceRequest->reference}.", properties: ['reference' => $serviceRequest->reference]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Request {$serviceRequest->reference} deleted."]);

        return to_route('service-requests.index');
    }

    /**
     * The options needed by the create and edit forms.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => RequestCategoryResource::collection(RequestCategory::query()->active()->orderBy('name')->get())->resolve(),
            'priorities' => RequestPriority::options(),
        ];
    }

    /**
     * The active maintenance officers, with their current open workload.
     *
     * @return array<int, array{id: int, name: string, open_jobs: int}>
     */
    private function officerOptions(): array
    {
        return collect(app(ServiceDeskStatistics::class)->officerWorkload())
            ->where('is_active', true)
            ->map(fn (array $officer): array => [
                'id' => $officer['id'],
                'name' => $officer['name'],
                'open_jobs' => $officer['open_jobs'],
            ])
            ->values()
            ->all();
    }
}
