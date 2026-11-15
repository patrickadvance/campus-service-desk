<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Models\ActivityLog;
use App\Models\ServiceRequest;
use App\Support\ServiceDeskStatistics;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Show the administrator's service desk report for a period.
     */
    public function index(Request $request, ServiceDeskStatistics $statistics): Response
    {
        [$from, $to] = $this->period($request);

        return Inertia::render('reports/Index', [
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'report' => $this->report($statistics, $from, $to),
            'generatedAt' => now()->toIso8601String(),
        ]);
    }

    /**
     * Download the report for a period as a CSV file.
     */
    public function export(Request $request, ServiceDeskStatistics $statistics): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $report = $this->report($statistics, $from, $to);

        ActivityLog::record('report.exported', "Exported the service desk report for {$from->toDateString()} to {$to->toDateString()}.");

        return response()->streamDownload(function () use ($report, $from, $to): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                throw new RuntimeException('Unable to open the output stream for the report export.');
            }

            $write = fn (array $row) => fputcsv($output, $row, escape: '');

            $write(['Campus Service Desk Report']);
            $write(['Period', $from->toDateString(), $to->toDateString()]);
            $write(['Generated', now()->format('Y-m-d H:i')]);
            $write([]);
            $write(['Summary']);
            $write(['Total requests', $report['totals']['total']]);
            $write(['Completion rate (%)', $report['totals']['completion_rate']]);
            $write(['Average resolution time (hours)', $report['totals']['average_resolution_hours'] ?? 'n/a']);
            $write([]);
            $write(['Status', 'Requests']);
            foreach ($report['statusCounts'] as $status => $count) {
                $write([RequestStatus::from($status)->label(), $count]);
            }
            $write([]);
            $write(['Category', 'Total', 'Open', 'Completed']);
            foreach ($report['categoryBreakdown'] as $category) {
                $write([$category['name'], $category['total'], $category['open'], $category['completed']]);
            }
            $write([]);
            $write(['Priority', 'Requests']);
            foreach ($report['priorityBreakdown'] as $priority) {
                $write([$priority['label'], $priority['total']]);
            }
            $write([]);
            $write(['Maintenance officer', 'Open jobs', 'Completed in period', 'Average resolution (hours)']);
            foreach ($report['officerWorkload'] as $officer) {
                $write([$officer['name'], $officer['open_jobs'], $officer['completed_jobs'], $officer['average_resolution_hours'] ?? 'n/a']);
            }

            fclose($output);
        }, "service-desk-report-{$from->toDateString()}-to-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv']);
    }

    /**
     * Resolve the reporting period, defaulting to the last 30 days.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private function period(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return [
            isset($validated['from']) ? Date::parse($validated['from'])->startOfDay() : now()->subDays(29)->startOfDay(),
            isset($validated['to']) ? Date::parse($validated['to'])->endOfDay() : now()->endOfDay(),
        ];
    }

    /**
     * Build the figures for the report.
     *
     * @return array{totals: array{total: int, completion_rate: float, average_resolution_hours: float|null}, statusCounts: array<string, int>, categoryBreakdown: array<int, array<string, mixed>>, priorityBreakdown: array<int, array<string, mixed>>, officerWorkload: array<int, array<string, mixed>>, monthlyTrend: array<int, array<string, mixed>>}
     */
    private function report(ServiceDeskStatistics $statistics, CarbonInterface $from, CarbonInterface $to): array
    {
        $periodRequests = ServiceRequest::query()->whereBetween('created_at', [$from, $to]);
        $statusCounts = $statistics->statusCounts($periodRequests);
        $total = array_sum($statusCounts);

        $completed = (clone $periodRequests)
            ->where('status', RequestStatus::Completed)
            ->whereNotNull('completed_at')
            ->get(['created_at', 'completed_at']);

        return [
            'totals' => [
                'total' => $total,
                'completion_rate' => $total === 0 ? 0.0 : round($statusCounts[RequestStatus::Completed->value] / $total * 100, 1),
                'average_resolution_hours' => $completed->isEmpty() ? null : round((float) $completed->avg(
                    fn (ServiceRequest $serviceRequest): float => $serviceRequest->created_at->diffInMinutes($serviceRequest->completed_at) / 60,
                ), 1),
            ],
            'statusCounts' => $statusCounts,
            'categoryBreakdown' => $statistics->categoryBreakdown($periodRequests),
            'priorityBreakdown' => $statistics->priorityBreakdown($periodRequests),
            'officerWorkload' => $statistics->officerWorkload($from, $to),
            'monthlyTrend' => $statistics->monthlyTrend(),
        ];
    }
}
