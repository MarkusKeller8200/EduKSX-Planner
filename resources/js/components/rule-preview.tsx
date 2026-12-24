import { Alert } from '@eduksx/ui';
import { useEffect, useState } from 'react';
import { rangeText } from '@/lib/dates';
import type { TimeRule } from '@/types/calendar';

type Preview = {
    message: string | null;
    description: string | null;
    occurrences: {
        planned_on: string;
        starts_on: string;
        ends_on: string;
        note: string | null;
    }[];
};

/** Zeigt beim Erfassen sofort, was die Regel bedeutet und wann der Termin das nächste Mal stattfindet. */
export default function RulePreview({
    input,
}: {
    input: {
        time_rule: TimeRule;
        only_year: number | null;
        every_years: number | null;
        cycle_start_year: number | null;
        holiday_rule: string | null;
    };
}) {
    const [preview, setPreview] = useState<Preview | null>(null);
    const [failed, setFailed] = useState(false);
    const body = JSON.stringify(input);

    useEffect(() => {
        const abort = new AbortController();
        const timer = window.setTimeout(() => {
            fetch('/termine/vorschau', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                body,
                signal: abort.signal,
            })
                .then(async (response) => {
                    if (!response.ok) {
                        throw new Error(String(response.status));
                    }
                    setPreview((await response.json()) as Preview);
                    setFailed(false);
                })
                .catch(() => {
                    if (!abort.signal.aborted) {
                        setFailed(true);
                    }
                });
        }, 250);

        return () => {
            window.clearTimeout(timer);
            abort.abort();
        };
    }, [body]);

    return (
        <div
            aria-live="polite"
            className="rounded-md bg-muted px-4 py-3 text-sm"
        >
            <p className="font-medium">
                Vorschau{preview?.description ? `: ${preview.description}` : ''}
            </p>
            {failed ? (
                <p className="text-muted-foreground">
                    Die Vorschau ist gerade nicht verfügbar. Speichern geht
                    trotzdem.
                </p>
            ) : null}
            {preview?.message ? (
                <Alert variant="warning" className="mt-2">
                    {preview.message}
                </Alert>
            ) : null}
            {preview && preview.occurrences.length > 0 ? (
                <ul className="mt-1 flex flex-col gap-0.5 tabular-nums">
                    {preview.occurrences.map((occurrence) => (
                        <li key={occurrence.planned_on}>
                            {rangeText(
                                occurrence.starts_on,
                                occurrence.ends_on,
                            )}
                            {occurrence.note ? (
                                <span className="text-muted-foreground">
                                    {' '}
                                    · {occurrence.note}
                                </span>
                            ) : null}
                        </li>
                    ))}
                </ul>
            ) : null}
        </div>
    );
}

function xsrfToken(): string {
    const match = /(?:^|; )XSRF-TOKEN=([^;]*)/.exec(document.cookie);

    return match?.[1] ? decodeURIComponent(match[1]) : '';
}
