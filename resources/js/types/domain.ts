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
    bookings?: Booking[];
};

export type Category = { id: number; name: string; powered: string };
