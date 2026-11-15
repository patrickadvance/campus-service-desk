import type {
    RequestPriorityValue,
    RequestStatusValue,
    StatusCounts,
} from '@/types/service-desk';

/**
 * Tailwind classes giving each request status a distinct, accessible colour.
 */
export const statusClasses: Record<RequestStatusValue, string> = {
    pending:
        'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200',
    assigned:
        'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-200',
    in_progress:
        'border-indigo-200 bg-indigo-50 text-indigo-800 dark:border-indigo-900 dark:bg-indigo-950 dark:text-indigo-200',
    on_hold:
        'border-orange-200 bg-orange-50 text-orange-800 dark:border-orange-900 dark:bg-orange-950 dark:text-orange-200',
    completed:
        'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
    cancelled:
        'border-zinc-200 bg-zinc-100 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400',
};

/**
 * Tailwind classes for each request priority.
 */
export const priorityClasses: Record<RequestPriorityValue, string> = {
    low: 'border-zinc-200 text-zinc-600 dark:border-zinc-700 dark:text-zinc-300',
    medium: 'border-sky-200 text-sky-700 dark:border-sky-800 dark:text-sky-300',
    high: 'border-orange-300 text-orange-700 dark:border-orange-800 dark:text-orange-300',
    urgent: 'border-red-300 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300',
};

/**
 * The order in which a request moves through the workflow, used by progress trackers.
 */
export const workflowSteps: RequestStatusValue[] = [
    'pending',
    'assigned',
    'in_progress',
    'completed',
];

/**
 * How far along the workflow a status is (0-based), or -1 when it is cancelled.
 */
export function workflowStepIndex(status: RequestStatusValue): number {
    if (status === 'cancelled') {
        return -1;
    }

    if (status === 'on_hold') {
        return workflowSteps.indexOf('in_progress');
    }

    return workflowSteps.indexOf(status);
}

/**
 * Format an ISO date-time for display, e.g. "15 Nov 2026, 14:05".
 */
export function formatDateTime(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
}

/**
 * Format an ISO date for display, e.g. "15 Nov 2026".
 */
export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}

/**
 * Describe how long ago a date was, e.g. "3 hours ago".
 */
export function timeAgo(value: string, now: Date = new Date()): string {
    const seconds = Math.round(
        (new Date(value).getTime() - now.getTime()) / 1000,
    );
    const formatter = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });

    const units: [Intl.RelativeTimeFormatUnit, number][] = [
        ['year', 60 * 60 * 24 * 365],
        ['month', 60 * 60 * 24 * 30],
        ['week', 60 * 60 * 24 * 7],
        ['day', 60 * 60 * 24],
        ['hour', 60 * 60],
        ['minute', 60],
    ];

    for (const [unit, unitSeconds] of units) {
        if (Math.abs(seconds) >= unitSeconds) {
            return formatter.format(Math.round(seconds / unitSeconds), unit);
        }
    }

    return 'just now';
}

/**
 * Count the requests that are still being worked on.
 */
export function openRequestCount(counts: StatusCounts): number {
    return (
        counts.pending + counts.assigned + counts.in_progress + counts.on_hold
    );
}

/**
 * Sum every status count.
 */
export function totalRequestCount(counts: StatusCounts): number {
    return Object.values(counts).reduce((total, count) => total + count, 0);
}
