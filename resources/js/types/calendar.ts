import type { DayMark, ValueColor } from '@eduksx/ui';

export type OccurrenceStatus =
    | 'done'
    | 'overdue'
    | 'current'
    | 'soon'
    | 'planned'
    | 'past';

/** Ein Vorkommen eines Termins (App\Calendar\CalendarPresenter::item). */
export type Item = {
    key: string;
    event_id: string;
    /** geplanter Tag, Schlüssel für «erledigt» */
    planned_on: string;
    starts_on: string;
    ends_on: string;
    note: string | null;
    status: OccurrenceStatus;
    completed_on: string | null;
    tasks_done: string[];
    /** bei Serien in Übersichten: so viele Vorkommen im Zeitraum */
    series_count: number;
};

export type EventInfo = {
    id: string;
    type: string;
    title: string;
    area_id: string;
    source: string | null;
    rule: string;
    starts_at: string | null;
    ends_at: string | null;
    location: string | null;
    flow: string | null;
    roles: { code: string; name: string; letters: string[] }[];
    participants: string[];
    tasks: number;
};

export type CatalogEntry = {
    id: string;
    code: string;
    name: string;
    color: ValueColor;
    description: string | null;
    active: boolean;
};

export type Catalogs = {
    areas: CatalogEntry[];
    roles: CatalogEntry[];
    sources: CatalogEntry[];
};

/** Frist eines anderen Moduls */
export type Deadline = {
    id: string;
    module: string;
    title: string;
    due_on: string;
    status: string;
    status_label: string;
    overdue: boolean;
    event_id: string | null;
};

export type Mark = DayMark & { end: string };

export type TimeRule = {
    type: string;
    date?: string;
    from?: string;
    until?: string;
    week?: number;
    quarter?: number;
    anchor?: string;
    offset?: number;
    unit?: string;
    section?: string;
    at?: string;
    day?: number | string;
    weekday?: number;
};
