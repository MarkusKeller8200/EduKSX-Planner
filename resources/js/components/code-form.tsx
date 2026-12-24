import { router, useForm } from '@inertiajs/react';
import { Button, Field, Input } from '@eduksx/ui';
import type { FormEvent } from 'react';

/** Code aus der Authenticator-App bestätigen oder die Anmeldung abbrechen. */
export default function CodeForm({
    action,
    hint,
    numeric = false,
}: {
    action: string;
    hint?: string;
    numeric?: boolean;
}) {
    const form = useForm({ code: '' });
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.post(action, { onFinish: () => form.reset('code') });
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-4">
            <Field label="Code" hint={hint} error={form.errors.code} required>
                <Input
                    inputMode={numeric ? 'numeric' : 'text'}
                    autoComplete="one-time-code"
                    autoFocus
                    maxLength={20}
                    value={form.data.code}
                    onChange={(event) =>
                        form.setData('code', event.target.value)
                    }
                />
            </Field>
            <Button type="submit" loading={form.processing}>
                Bestätigen
            </Button>
            <Button
                variant="link"
                onClick={() => router.post('/anmelden/abbrechen')}
            >
                Abbrechen
            </Button>
        </form>
    );
}
