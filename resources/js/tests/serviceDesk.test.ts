import { describe, expect, it } from 'vite-plus/test';
import {
    openRequestCount,
    timeAgo,
    totalRequestCount,
    workflowStepIndex,
} from '@/lib/serviceDesk';
import type { StatusCounts } from '@/types/service-desk';

const counts: StatusCounts = {
    pending: 3,
    assigned: 2,
    in_progress: 4,
    on_hold: 1,
    completed: 10,
    cancelled: 2,
};

describe('request counts', () => {
    it('counts open work across every unfinished status', () => {
        expect(openRequestCount(counts)).toBe(10);
    });

    it('totals every status', () => {
        expect(totalRequestCount(counts)).toBe(22);
    });
});

describe('workflowStepIndex', () => {
    it('places on-hold requests at the in-progress step', () => {
        expect(workflowStepIndex('on_hold')).toBe(
            workflowStepIndex('in_progress'),
        );
    });

    it('orders the main workflow steps', () => {
        expect(workflowStepIndex('pending')).toBe(0);
        expect(workflowStepIndex('assigned')).toBe(1);
        expect(workflowStepIndex('completed')).toBe(3);
    });

    it('takes cancelled requests out of the workflow', () => {
        expect(workflowStepIndex('cancelled')).toBe(-1);
    });
});

describe('timeAgo', () => {
    const now = new Date('2026-11-15T12:00:00Z');

    it('describes recent times', () => {
        expect(timeAgo('2026-11-15T11:59:30Z', now)).toBe('just now');
        expect(timeAgo('2026-11-15T09:00:00Z', now)).toBe('3 hours ago');
    });

    it('describes older times in days', () => {
        expect(timeAgo('2026-11-13T12:00:00Z', now)).toBe('2 days ago');
    });
});
