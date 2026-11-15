<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Http\Resources\ServiceRequestResource;
use App\Models\ActivityLog;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ServiceDeskStatistics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the dashboard that matches the user's role.
     */
    public function __invoke(Request $request, ServiceDeskStatistics $statistics): Response
    {
        $user = $request->user();

        return match (true) {
            $user->isAdministrator() => $this->administratorDashboard($statistics),
            $user->isMaintenanceOfficer() => $this->officerDashboard($user, $statistics),
            default => $this->requesterDashboard($user, $statistics),
        };
    }

    /**
     * The student / staff dashboard: their own requests at a glance.
     */
    private function requesterDashboard(User $user, ServiceDeskStatistics $statistics): Response
    {
        $ownRequests = ServiceRequest::query()->visibleTo($user);

        return Inertia::render('dashboard/RequesterDashboard', [
            'statusCounts' => $statistics->statusCounts($ownRequests),
            'recentRequests' => ServiceRequestResource::collection(
                (clone $ownRequests)->with(['category', 'currentAssignment.officer'])->latest()->latest('id')->limit(5)->get(),
            )->resolve(),
        ]);
    }

    /**
     * The maintenance officer dashboard: the jobs currently assigned to them.
     */
    private function officerDashboard(User $user, ServiceDeskStatistics $statistics): Response
    {
        $assignedRequests = ServiceRequest::query()->visibleTo($user);

        $activeJobs = (clone $assignedRequests)
            ->whereIn('status', RequestStatus::open())
            ->with(['category', 'requester'])
            ->orderByRaw("case priority when 'urgent' then 1 when 'high' then 2 when 'medium' then 3 else 4 end")
            ->oldest()
            ->limit(10)
            ->get();

        return Inertia::render('dashboard/OfficerDashboard', [
            'statusCounts' => $statistics->statusCounts($assignedRequests),
            'completedThisMonth' => (clone $assignedRequests)
                ->where('status', RequestStatus::Completed)
                ->where('completed_at', '>=', now()->startOfMonth())
                ->count(),
            'activeJobs' => ServiceRequestResource::collection($activeJobs)->resolve(),
        ]);
    }

    /**
     * The administrator dashboard: the whole service desk at a glance.
     */
    private function administratorDashboard(ServiceDeskStatistics $statistics): Response
    {
        $allRequests = ServiceRequest::query();

        return Inertia::render('dashboard/AdminDashboard', [
            'statusCounts' => $statistics->statusCounts($allRequests),
            'totalUsers' => User::query()->count(),
            'categoryBreakdown' => $statistics->categoryBreakdown($allRequests),
            'officerWorkload' => $statistics->officerWorkload(),
            'unassignedRequests' => ServiceRequestResource::collection(
                ServiceRequest::query()
                    ->where('status', RequestStatus::Pending)
                    ->with(['category', 'requester'])
                    ->orderByRaw("case priority when 'urgent' then 1 when 'high' then 2 when 'medium' then 3 else 4 end")
                    ->oldest()
                    ->limit(6)
                    ->get(),
            )->resolve(),
            'recentActivity' => ActivityLog::query()
                ->with('user:id,name')
                ->latest()
                ->latest('id')
                ->limit(8)
                ->get()
                ->map(fn (ActivityLog $log): array => [
                    'id' => $log->id,
                    'description' => $log->description,
                    'user' => $log->user->name ?? 'System',
                    'created_at' => $log->created_at?->toIso8601String(),
                ]),
        ]);
    }
}
