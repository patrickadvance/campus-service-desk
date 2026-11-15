import { describe, expect, it } from 'vite-plus/test';
import PriorityBadge from '@/components/PriorityBadge.vue';
import RequestProgress from '@/components/RequestProgress.vue';
import ServiceRequestTable from '@/components/ServiceRequestTable.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import StatusTimeline from '@/components/StatusTimeline.vue';
import type { ServiceRequest, StatusUpdate } from '@/types/service-desk';
import { render } from './render';

function makeRequest(overrides: Partial<ServiceRequest> = {}): ServiceRequest {
    return {
        id: 7,
        reference: 'SR-2026-00007',
        title: 'Projector not displaying',
        description: 'Shows no signal.',
        location: 'Lecture Theatre 2',
        priority: { value: 'high', label: 'High' },
        status: { value: 'assigned', label: 'Assigned' },
        category: { id: 1, name: 'Classroom Equipment' },
        requester: {
            id: 3,
            name: 'Chidi Eze',
            email: 'student@campus.test',
            department: 'Computer Science',
        },
        assigned_officer: { id: 2, name: 'Emeka Nwosu' },
        attachment: null,
        resolution_notes: null,
        completed_at: null,
        created_at: '2026-11-10T09:30:00Z',
        updated_at: '2026-11-10T09:30:00Z',
        ...overrides,
    };
}

describe('StatusBadge', () => {
    it('shows the status label and exposes the status for styling', async () => {
        const { html, text } = await render(StatusBadge, {
            status: { value: 'in_progress', label: 'In Progress' },
        });

        expect(text).toBe('In Progress');
        expect(html).toContain('data-status="in_progress"');
        expect(html).toContain('bg-indigo-50');
    });

    it('uses a different colour for each status', async () => {
        const completed = await render(StatusBadge, {
            status: { value: 'completed', label: 'Completed' },
        });
        const pending = await render(StatusBadge, {
            status: { value: 'pending', label: 'Pending' },
        });

        expect(completed.html).toContain('bg-emerald-50');
        expect(pending.html).toContain('bg-amber-50');
    });
});

describe('PriorityBadge', () => {
    it('highlights urgent requests', async () => {
        const { html, text } = await render(PriorityBadge, {
            priority: { value: 'urgent', label: 'Urgent' },
        });

        expect(text).toBe('Urgent');
        expect(html).toContain('data-priority="urgent"');
        expect(html).toContain('text-red-700');
    });
});

describe('StatCard', () => {
    it('renders the label, value and hint', async () => {
        const { text } = await render(StatCard, {
            label: 'Open',
            value: 12,
            hint: 'Pending or in progress',
        });

        expect(text).toBe('Open 12 Pending or in progress');
    });
});

describe('RequestProgress', () => {
    it('marks earlier steps as done and the current step as current', async () => {
        const { html } = await render(RequestProgress, {
            status: 'in_progress',
        });

        expect(html.match(/data-state="done"/g)).toHaveLength(2);
        expect(html).toMatch(/aria-current="step"[^>]*data-state="current"/);
        expect(html.match(/data-state="upcoming"/g)).toHaveLength(1);
    });

    it('labels the current step as on hold when work is paused', async () => {
        const { text } = await render(RequestProgress, { status: 'on_hold' });

        expect(text).toContain('On hold');
        expect(text).not.toContain('In progress');
    });

    it('explains that a cancelled request will not be worked on', async () => {
        const { html, text } = await render(RequestProgress, {
            status: 'cancelled',
        });

        expect(html).toContain('data-test="request-cancelled"');
        expect(text).toContain('cancelled and will not be worked on');
        expect(html).not.toContain('data-state');
    });
});

describe('StatusTimeline', () => {
    it('shows an empty message when there is no history', async () => {
        const { text } = await render(StatusTimeline, { updates: [] });

        expect(text).toBe('No status updates yet.');
    });

    it('lists each update with its comment and author', async () => {
        const updates: StatusUpdate[] = [
            {
                id: 2,
                from_status: { value: 'assigned', label: 'Assigned' },
                to_status: { value: 'in_progress', label: 'In Progress' },
                comment: 'Inspected the projector.',
                user: { id: 2, name: 'Emeka Nwosu' },
                created_at: '2026-11-11T10:00:00Z',
            },
            {
                id: 1,
                from_status: null,
                to_status: { value: 'pending', label: 'Pending' },
                comment: null,
                user: null,
                created_at: '2026-11-10T09:30:00Z',
            },
        ];

        const { html, text } = await render(StatusTimeline, { updates });

        expect(html.match(/data-test="timeline-entry"/g)).toHaveLength(2);
        expect(text).toContain('Inspected the projector.');
        expect(text).toContain('by Emeka Nwosu');
        expect(text).toContain('by System');
    });
});

describe('ServiceRequestTable', () => {
    it('renders a row per request linking to its tracking page', async () => {
        const { html, text } = await render(ServiceRequestTable, {
            requests: [
                makeRequest(),
                makeRequest({ id: 8, reference: 'SR-2026-00008' }),
            ],
        });

        expect(html.match(/data-test="request-row"/g)).toHaveLength(2);
        expect(html).toContain('href="/service-requests/7"');
        expect(text).toContain('SR-2026-00007');
        expect(text).toContain('Emeka Nwosu');
    });

    it('marks unassigned requests and hides the requester column by default', async () => {
        const { text } = await render(ServiceRequestTable, {
            requests: [makeRequest({ assigned_officer: null })],
        });

        expect(text).toContain('Unassigned');
        expect(text).not.toContain('Requester');
        expect(text).not.toContain('Chidi Eze');
    });

    it('shows the requester column for officers and administrators', async () => {
        const { text } = await render(ServiceRequestTable, {
            requests: [makeRequest()],
            showRequester: true,
        });

        expect(text).toContain('Requester');
        expect(text).toContain('Chidi Eze');
    });
});
