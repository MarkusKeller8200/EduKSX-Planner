import { useForm } from '@inertiajs/react';
import {
    ErrorSummary,
    Field,
    FieldGroup,
    FormActions,
    Input,
    Switch,
} from '@eduksx/ui';
import type { FormEvent } from 'react';
import AppLayout from '@/layouts/app-layout';
import { formErrors } from '@/lib/form-errors';

type Setting = {
    key: string;
    type: string;
    label: string;
    hint: string;
    group: string;
    min: number | null;
    max: number | null;
    unit: string | null;
    value: string | number | boolean;
    locked: boolean;
};

export default function AdminSettings({ settings }: { settings: Setting[] }) {
    const form = useForm<{ values: Record<string, string | number | boolean> }>(
        {
            values: Object.fromEntries(
                settings.map((setting) => [setting.key, setting.value]),
            ),
        },
    );
    const errors = form.errors as Record<string, string | undefined>;
    const set = (key: string, value: string | number | boolean): void =>
        form.setData('values', { ...form.data.values, [key]: value });
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.put('/admin/einstellungen', {
            preserveScroll: true,
            onSuccess: () => form.setDefaults(),
        });
    };

    return (
        <AppLayout title="Einstellungen" optimized>
            <form onSubmit={submit} noValidate className="flex flex-col gap-8">
                <ErrorSummary errors={formErrors(errors)} />
                {[...Map.groupBy(settings, (setting) => setting.group)].map(
                    ([group, list]) => (
                        <FieldGroup key={group} title={group}>
                            {list.map((setting) => {
                                const value = form.data.values[setting.key];
                                const hint = setting.locked
                                    ? 'Vom Betrieb fest vorgegeben (Umgebungsvariable).'
                                    : setting.hint;

                                return setting.type === 'bool' ? (
                                    <Switch
                                        key={setting.key}
                                        label={setting.label}
                                        hint={hint}
                                        checked={value === true}
                                        disabled={setting.locked}
                                        onCheckedChange={(checked) =>
                                            set(setting.key, checked)
                                        }
                                    />
                                ) : (
                                    <Field
                                        key={setting.key}
                                        label={
                                            setting.unit
                                                ? `${setting.label} (${setting.unit})`
                                                : setting.label
                                        }
                                        hint={hint}
                                        error={errors[`values.${setting.key}`]}
                                        disabled={setting.locked}
                                    >
                                        <Input
                                            type={
                                                setting.type === 'int'
                                                    ? 'number'
                                                    : 'text'
                                            }
                                            className={
                                                setting.type === 'int'
                                                    ? 'max-w-32'
                                                    : undefined
                                            }
                                            min={setting.min ?? undefined}
                                            max={setting.max ?? undefined}
                                            value={String(value ?? '')}
                                            onChange={(event) =>
                                                set(
                                                    setting.key,
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                );
                            })}
                        </FieldGroup>
                    ),
                )}
                <FormActions
                    dirty={form.isDirty}
                    saving={form.processing}
                    onCancel={() => form.reset()}
                    cancelLabel="Zurücksetzen"
                />
            </form>
        </AppLayout>
    );
}
