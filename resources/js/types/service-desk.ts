export type RoleSlug =
    | 'student'
    | 'staff'
    | 'maintenance_officer'
    | 'administrator';

export type RequestStatusValue =
    | 'pending'
    | 'assigned'
    | 'in_progress'
    | 'on_hold'
    | 'completed'
    | 'cancelled';

export type RequestPriorityValue = 'low' | 'medium' | 'high' | 'urgent';

export type Option<TValue extends string = string> = {
    value: TValue;
    label: string;
};

export type Role = {
    slug: RoleSlug;
    name: string;
};

export type Category = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    is_active: boolean;
    requests_count?: number;
};

export type StatusUpdate = {
    id: number;
    from_status: Option<RequestStatusValue> | null;
    to_status: Option<RequestStatusValue>;
    comment: string | null;
    user: { id: number; name: string } | null;
    created_at: string;
};

export type Assignment = {
    id: number;
    officer: { id: number; name: string; phone: string | null };
    assigned_by: { id: number; name: string } | null;
    notes: string | null;
    created_at: string;
};

export type ServiceRequest = {
    id: number;
    reference: string;
    title: string;
    description: string;
    location: string;
    priority: Option<RequestPriorityValue>;
    status: Option<RequestStatusValue>;
    category?: { id: number; name: string };
    requester?: {
        id: number;
        name: string;
        email: string;
        department: string | null;
    };
    assigned_officer?: { id: number; name: string } | null;
    attachment: { name: string; url: string; is_image: boolean } | null;
    resolution_notes: string | null;
    status_updates?: StatusUpdate[];
    assignments?: Assignment[];
    completed_at: string | null;
    created_at: string;
    updated_at: string;
};

export type ManagedUser = {
    id: number;
    name: string;
    email: string;
    department: string | null;
    phone: string | null;
    is_active: boolean;
    role: Role | null;
    requests_count?: number;
    assignments_count?: number;
    created_at: string;
};

export type OfficerOption = {
    id: number;
    name: string;
    open_jobs: number;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

/**
 * A paginated Eloquent API resource collection.
 */
export type ResourcePaginator<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        per_page: number;
        to: number | null;
        total: number;
    };
};

/**
 * A plain Laravel length-aware paginator.
 */
export type Paginator<T> = {
    data: T[];
    current_page: number;
    from: number | null;
    last_page: number;
    links: PaginationLink[];
    per_page: number;
    to: number | null;
    total: number;
};

export type StatusCounts = Record<RequestStatusValue, number>;
