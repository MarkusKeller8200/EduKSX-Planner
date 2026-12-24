import type { FormError } from '@eduksx/ui';

/** Fehler der Prüfung für die Zusammenfassung oben im Formular; `field` ist die id des Felds. */
export function formErrors(
    errors: Record<string, string | undefined>,
): FormError[] {
    return Object.entries(errors).flatMap(([field, message]) =>
        message ? [{ field: fieldId(field), message }] : [],
    );
}

/** `tasks.0.title` → `tasks-0-title` */
export const fieldId = (name: string): string => name.replaceAll('.', '-');
