import { usePage } from '@inertiajs/react';
import { Button } from '@eduksx/ui';
import { Check, RotateCcw } from '@eduksx/ui/lucide';
import { useState } from 'react';
import { complete } from '@/lib/complete';
import { dayText } from '@/lib/dates';
import type { Item } from '@/types/calendar';
import type { SharedProps } from '@/types/shared';

/** «Erledigt» bzw. «Wieder öffnen» für ein Vorkommen; nur mit dem Recht completions.write. */
export default function CompleteButton({
    item,
    title,
}: {
    item: Item;
    title: string;
}) {
    const can =
        usePage<SharedProps>().props.auth?.can['completions.write'] === true;
    const [busy, setBusy] = useState(false);
    if (!can) {
        return null;
    }
    const done = item.status === 'done';
    const label = done ? 'Wieder öffnen' : 'Erledigt';

    return (
        <Button
            variant={done ? 'ghost' : 'outline'}
            size="sm"
            icon={done ? <RotateCcw aria-hidden /> : <Check aria-hidden />}
            loading={busy}
            aria-label={`${label}: ${title}, ${dayText(item.starts_on)}`}
            onClick={() => {
                setBusy(true);
                void complete(item.event_id, item.planned_on, !done).then(() =>
                    setBusy(false),
                );
            }}
        >
            {label}
        </Button>
    );
}
