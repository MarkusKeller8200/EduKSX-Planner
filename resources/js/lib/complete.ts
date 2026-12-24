import { router } from '@inertiajs/react';

/** Vorkommen (oder eine Teilaufgabe davon) als erledigt vermerken bzw. wieder öffnen; die Seite lädt ihre Angaben neu. */
export function complete(
    eventId: string,
    plannedOn: string,
    done: boolean,
    taskId: string | null = null,
): Promise<void> {
    return new Promise((resolve) => {
        router.post(
            `/termine/${eventId}/erledigt`,
            { occurrence_on: plannedOn, calendar_event_task_id: taskId, done },
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => resolve(),
            },
        );
    });
}
