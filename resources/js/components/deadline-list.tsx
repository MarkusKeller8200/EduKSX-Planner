import { Link } from '@inertiajs/react';
import { Badge, cn } from '@eduksx/ui';
import { dayText } from '@/lib/dates';
import { FOCUS_RING } from '@/lib/focus';
import type { Deadline } from '@/types/calendar';

const MODULES: Record<string, string> = {
    flow: 'Ablauf',
    staffing: 'Stellenplanung',
    docs: 'Dokumente',
};

export const moduleName = (module: string): string => MODULES[module] ?? module;

/** Fristen anderer Module: nur ansehen, geführt werden sie dort. */
export default function DeadlineList({
    deadlines,
    label,
}: {
    deadlines: Deadline[];
    label: string;
}) {
    return (
        <ul
            aria-label={label}
            className="divide-y divide-border rounded-lg border border-border bg-card text-sm"
        >
            {deadlines.map((deadline) => (
                <li
                    key={deadline.id}
                    className="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3"
                >
                    <span className="w-34 font-medium tabular-nums">
                        {dayText(deadline.due_on)}
                    </span>
                    <span className="min-w-0 flex-1 wrap-anywhere">
                        {deadline.event_id ? (
                            <Link
                                href={`/termine/${deadline.event_id}`}
                                className={cn(
                                    'underline-offset-4 hover:underline',
                                    FOCUS_RING,
                                )}
                            >
                                {deadline.title}
                            </Link>
                        ) : (
                            deadline.title
                        )}
                    </span>
                    <Badge variant="outline">
                        {moduleName(deadline.module)}
                    </Badge>
                    <Badge
                        variant={deadline.overdue ? 'destructive' : 'secondary'}
                    >
                        {deadline.overdue
                            ? 'überfällig'
                            : deadline.status_label}
                    </Badge>
                </li>
            ))}
        </ul>
    );
}
