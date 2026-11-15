<?php

namespace App\Support;

use App\Enums\RequestPriority;
use App\Enums\RequestStatus;
use App\Enums\RoleType;
use App\Models\RequestCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Aggregate figures shown on the dashboards and the administrator's reports.
 */
class ServiceDeskStatistics
{
    /**
     * Count the requests in the query by status, including statuses with no requests.
     *
     * @param  Builder<ServiceRequest>  $query
     * @return array<string, int>
     */
    public function statusCounts(Builder $query): array
    {
        $counts = (clone $query)
            ->reorder()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return collect(RequestStatus::cases())
            ->mapWithKeys(fn (RequestStatus $status): array => [$status->value => (int) $counts->get($status->value, 0)])
            ->all();
    }

    /**
     * Count the requests in the query by priority.
     *
     * @param  Builder<ServiceRequest>  $query
     * @return array<int, array{value: string, label: string, total: int}>
     */
    public function priorityBreakdown(Builder $query): array
    {
        $counts = (clone $query)
            ->reorder()
            ->toBase()
            ->selectRaw('priority, count(*) as aggregate')
            ->groupBy('priority')
            ->pluck('aggregate', 'priority');

        return array_map(fn (RequestPriority $priority): array => [
            'value' => $priority->value,
            'label' => $priority->label(),
            'total' => (int) $counts->get($priority->value, 0),
        ], RequestPriority::cases());
    }

    /**
     * Count the requests in the query by category, with how many are still open.
     *
     * @param  Builder<ServiceRequest>  $query
     * @return array<int, array{id: int, name: string, total: int, open: int, completed: int}>
     */
    public function categoryBreakdown(Builder $query): array
    {
        $rows = (clone $query)
            ->reorder()
            ->toBase()
            ->selectRaw('request_category_id, status, count(*) as aggregate')
            ->groupBy('request_category_id', 'status')
            ->get()
            ->groupBy('request_category_id');

        $openStatuses = array_map(fn (RequestStatus $status): string => $status->value, RequestStatus::open());

        return RequestCategory::query()
            ->orderBy('name')
            ->get()
            ->map(function (RequestCategory $category) use ($rows, $openStatuses): array {
                $categoryRows = $rows->get($category->id, collect());

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'total' => (int) $categoryRows->sum('aggregate'),
                    'open' => (int) $categoryRows->whereIn('status', $openStatuses)->sum('aggregate'),
                    'completed' => (int) $categoryRows->where('status', RequestStatus::Completed->value)->sum('aggregate'),
                ];
            })
            ->all();
    }

    /**
     * Summarise each maintenance officer's workload and performance.
     *
     * Open jobs are always current; completed jobs and resolution time are limited
     * to requests submitted within the given period.
     *
     * @return array<int, array{id: int, name: string, is_active: bool, open_jobs: int, completed_jobs: int, average_resolution_hours: float|null}>
     */
    public function officerWorkload(?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        $assignedRequests = ServiceRequest::query()
            ->whereHas('currentAssignment')
            ->with('currentAssignment')
            ->get(['id', 'status', 'created_at', 'completed_at'])
            ->groupBy(fn (ServiceRequest $serviceRequest): int => $serviceRequest->currentAssignment->officer_id);

        return User::query()
            ->withRole(RoleType::MaintenanceOfficer)
            ->orderBy('name')
            ->get(['id', 'name', 'is_active'])
            ->map(function (User $officer) use ($assignedRequests, $from, $to): array {
                /** @var Collection<int, ServiceRequest> $requests */
                $requests = $assignedRequests->get($officer->id, collect());

                $completed = $requests->filter(fn (ServiceRequest $serviceRequest): bool => $serviceRequest->status === RequestStatus::Completed
                    && $serviceRequest->completed_at !== null
                    && ($from === null || $serviceRequest->created_at?->gte($from))
                    && ($to === null || $serviceRequest->created_at?->lte($to)));

                $averageHours = $completed->isEmpty() ? null : round((float) $completed->avg(
                    fn (ServiceRequest $serviceRequest): float => $serviceRequest->created_at->diffInMinutes($serviceRequest->completed_at) / 60,
                ), 1);

                return [
                    'id' => $officer->id,
                    'name' => $officer->name,
                    'is_active' => $officer->is_active,
                    'open_jobs' => $requests->filter(fn (ServiceRequest $serviceRequest): bool => ! $serviceRequest->status->isClosed())->count(),
                    'completed_jobs' => $completed->count(),
                    'average_resolution_hours' => $averageHours,
                ];
            })
            ->all();
    }

    /**
     * Count submitted and completed requests for each of the last few months.
     *
     * @return array<int, array{month: string, submitted: int, completed: int}>
     */
    public function monthlyTrend(int $months = 6): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        $submitted = ServiceRequest::query()->where('created_at', '>=', $start)->pluck('created_at')
            ->countBy(fn (CarbonInterface $date): string => $date->format('Y-m'));

        $completed = ServiceRequest::query()->where('completed_at', '>=', $start)->pluck('completed_at')
            ->countBy(fn (CarbonInterface $date): string => $date->format('Y-m'));

        return collect(range(0, $months - 1))
            ->map(function (int $offset) use ($start, $submitted, $completed): array {
                $month = $start->copy()->addMonths($offset);

                return [
                    'month' => $month->format('M Y'),
                    'submitted' => (int) $submitted->get($month->format('Y-m'), 0),
                    'completed' => (int) $completed->get($month->format('Y-m'), 0),
                ];
            })
            ->all();
    }
}
