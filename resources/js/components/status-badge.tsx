import { Badge } from '@eduksx/ui';
import type { BadgeVariant } from '@eduksx/ui';
import {
    AlertTriangle,
    CalendarClock,
    Check,
    CircleDot,
    Clock,
} from '@eduksx/ui/lucide';
import type { OccurrenceStatus } from '@/types/calendar';

const STATUS: Record<
    OccurrenceStatus,
    { label: string; variant: BadgeVariant; icon: typeof Check }
> = {
    done: { label: 'erledigt', variant: 'success', icon: Check },
    overdue: {
        label: 'überfällig',
        variant: 'destructive',
        icon: AlertTriangle,
    },
    current: { label: 'läuft', variant: 'info', icon: CircleDot },
    soon: { label: 'demnächst', variant: 'warning', icon: Clock },
    planned: { label: 'geplant', variant: 'outline', icon: CalendarClock },
    past: { label: 'vorbei', variant: 'secondary', icon: Check },
};

export const statusLabel = (status: OccurrenceStatus): string =>
    STATUS[status].label;

/** Zustand eines Vorkommens: immer mit Symbol und Text, nie nur mit Farbe. */
export default function StatusBadge({ status }: { status: OccurrenceStatus }) {
    const { label, variant, icon: Icon } = STATUS[status];

    return (
        <Badge variant={variant}>
            {status === 'past' ? null : <Icon aria-hidden className="size-3" />}
            {label}
        </Badge>
    );
}
