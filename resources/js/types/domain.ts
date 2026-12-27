export type Attendance = 'visiting' | 'helping' | 'fixing';

export type ItemStatus =
    | 'broken'
    | 'assessed'
    | 'fixed'
    | 'awaitingparts'
    | 'unfixable';

export type Option<T extends string = string> = { value: T; label: string };

export type EventSummary = {
    id: number;
    starts_at: string;
    ends_at: string;
    has_finished: boolean;
    venue: { name: string; description: string | null };
    items_count?: number;
    fixers_count?: number;
    helpers_count?: number;
    my_attendance?: Attendance | null;
};

export type Booking = {
    event: EventSummary;
    checked_in_at: string | null;
    outcome: string | null;
    repairer: { id: number; name: string } | null;
    can_cancel: boolean;
};

export type Item = {
    id: number;
    description: string;
    issue: string;
    status: Option<ItemStatus>;
    powered: Option;
    category: { id: number; name: string };
    disclaimer_accepted: boolean;
    created_at: string;
    /** Only sent to people who help at events. */
    owner?: string | null;
    bookings?: Booking[];
};

export type Category = { id: number; name: string; powered: string };

/** An entry in an item's repair history. */
export type Note = {
    id: number;
    note: string;
    author: string | null;
    created_at: string;
    /** Only when the note changed it. */
    new_status: string | null;
};

export type Person = { id: number; name: string };

export type Venue = { id: number; name: string };

export type EventFormValues = {
    venue_id: number;
    date: string;
    start_time: string;
    end_time: string;
};

/** An item in the list of repairs at an event. */
export type EventItem = {
    id: number;
    description: string;
    issue: string;
    category: string;
    status: Option<ItemStatus>;
    owner: string | null;
    checked_in_at: string | null;
    repairer: Person | null;
};

export type CheckInItem = {
    id: number;
    description: string;
    category: string;
    disclaimer_accepted: boolean;
    is_booked: boolean;
    checked_in_at: string | null;
    can_undo: boolean;
};

/** The id is null for people who never gave an email address. */
export type Visitor = {
    id: number | null;
    name: string | null;
    email: string | null;
    items: CheckInItem[];
};

export type ItemCardDetails = {
    id: number;
    description: string;
    issue: string;
    category: string;
    powered: string;
    status: string;
    owner: string | null;
};

export type Pages = {
    previous: string | null;
    next: string | null;
    total: number;
};

export type PermissionOption = {
    value: string;
    label: string;
    can_grant: boolean;
};

export type EditableRole = {
    id: number;
    name: string;
    description: string | null;
    is_open_to_applications: boolean;
    permissions: string[];
    users_count: number;
};

export type ItemFigures = {
    booked: number;
    checked_in: number;
    no_shows: number;
    fixed: number;
    awaiting_parts: number;
    unfixable: number;
    unfinished: number;
    not_recorded: number;
    /** A percentage, or null when no outcomes are recorded. */
    repair_rate: number | null;
};

export type PeopleFigures = {
    visitors: number;
    fixers: number;
    helpers: number;
};
