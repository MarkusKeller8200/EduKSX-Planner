import { router, useForm } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    Checkbox,
    DeleteButton,
    Dialog,
    EmptyState,
    Field,
    FieldError,
    FieldGroup,
    formatDayShort,
    Input,
    NativeSelect,
    Switch,
} from '@eduksx/ui';
import { KeyRound, Plus } from '@eduksx/ui/lucide';
import { useState } from 'react';
import type { FormEvent } from 'react';
import SecretDialog from '@/components/secret-dialog';
import AppLayout from '@/layouts/app-layout';

type Token = {
    id: string;
    name: string;
    prefix: string;
    expires_on: string;
    expired: boolean;
    last_used_on: string | null;
};
type Account = {
    id: string;
    name: string;
    purpose: string;
    active: boolean;
    without_responsible: boolean;
    scopes: string[];
    tokens: Token[];
};

/** Servicekonten: Zugang anderer Module zur Schnittstelle, mit genau den nötigen Rechten. */
export default function ServiceAccounts({
    accounts,
    scopes,
    new_token: newToken,
}: {
    accounts: Account[];
    scopes: Record<string, string>;
    new_token: { account: string; value: string } | null;
}) {
    const [creating, setCreating] = useState(false);
    const [tokenFor, setTokenFor] = useState<Account | null>(null);

    return (
        <AppLayout
            title="Servicekonten"
            optimized
            description="Zugang anderer Module zur Schnittstelle, zum Beispiel für «flow». Jedes Modul erhält ein eigenes Konto mit nur den nötigen Rechten."
            actions={
                <Button
                    icon={<Plus aria-hidden />}
                    onClick={() => setCreating(true)}
                >
                    Servicekonto anlegen
                </Button>
            }
        >
            {newToken ? (
                <SecretDialog
                    key={newToken.value}
                    title={`Token für ${newToken.account}`}
                    label="Token"
                    value={newToken.value}
                >
                    Das andere Modul sendet dieses Token im Kopf «Authorization:
                    Bearer …» mit.
                </SecretDialog>
            ) : null}
            {accounts.length === 0 ? (
                <Card>
                    <CardContent>
                        <EmptyState
                            title="Noch kein Servicekonto"
                            description="Ohne Servicekonto ist die Schnittstelle für andere Module geschlossen."
                        />
                    </CardContent>
                </Card>
            ) : (
                accounts.map((account) => (
                    <Card key={account.id} aria-label={account.name}>
                        <CardHeader
                            title={account.name}
                            description={account.purpose}
                            action={
                                <Switch
                                    label="aktiv"
                                    checked={account.active}
                                    onCheckedChange={(active) =>
                                        router.put(
                                            `/admin/servicekonten/${account.id}`,
                                            { active },
                                            { preserveScroll: true },
                                        )
                                    }
                                />
                            }
                        />
                        <CardContent className="flex flex-col gap-4 text-sm">
                            {account.without_responsible ? (
                                <Alert
                                    variant="warning"
                                    title="Keine verantwortliche Person"
                                >
                                    Das Konto der Person, die dieses
                                    Servicekonto angelegt hat, ist gelöscht. Der
                                    Zugang funktioniert weiter. Wird er nicht
                                    mehr gebraucht, das Servicekonto sperren;
                                    sonst ein neues anlegen, dessen Token im
                                    anderen Modul eintragen und dieses danach
                                    sperren.
                                </Alert>
                            ) : null}
                            <ul
                                className="flex flex-wrap gap-1"
                                aria-label="Rechte"
                            >
                                {account.scopes.map((scope) => (
                                    <li key={scope}>
                                        <Badge variant="outline">
                                            {scopes[scope] ?? scope}
                                        </Badge>
                                    </li>
                                ))}
                            </ul>
                            {account.tokens.length > 0 ? (
                                <ul
                                    className="divide-y divide-border rounded-md border border-border"
                                    aria-label="Tokens"
                                >
                                    {account.tokens.map((token) => (
                                        <li
                                            key={token.id}
                                            className="flex flex-wrap items-center gap-x-4 gap-y-2 px-3 py-2"
                                        >
                                            <span className="font-medium">
                                                {token.name}
                                            </span>
                                            <code className="text-muted-foreground">
                                                {token.prefix}…
                                            </code>
                                            <span className="flex-1 text-muted-foreground">
                                                gültig bis{' '}
                                                {formatDayShort(
                                                    token.expires_on,
                                                )}{' '}
                                                ·{' '}
                                                {token.last_used_on
                                                    ? `zuletzt verwendet am ${formatDayShort(token.last_used_on)}`
                                                    : 'noch nie verwendet'}
                                            </span>
                                            {token.expired ? (
                                                <Badge variant="destructive">
                                                    abgelaufen
                                                </Badge>
                                            ) : null}
                                            <DeleteButton
                                                size="sm"
                                                itemName={token.name}
                                                itemKind="Token"
                                                consequence="Das andere Modul verliert sofort den Zugang mit diesem Token."
                                                onDelete={() =>
                                                    router.delete(
                                                        `/admin/servicekonten/tokens/${token.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            />
                                        </li>
                                    ))}
                                </ul>
                            ) : (
                                <p className="text-muted-foreground">
                                    Noch kein Token.
                                </p>
                            )}
                            <Button
                                variant="outline"
                                size="sm"
                                className="w-fit"
                                icon={<KeyRound aria-hidden />}
                                disabled={!account.active}
                                onClick={() => setTokenFor(account)}
                            >
                                Token erstellen
                            </Button>
                        </CardContent>
                    </Card>
                ))
            )}
            {creating ? (
                <CreateDialog
                    scopes={scopes}
                    onClose={() => setCreating(false)}
                />
            ) : null}
            {tokenFor ? (
                <TokenDialog
                    account={tokenFor}
                    onClose={() => setTokenFor(null)}
                />
            ) : null}
        </AppLayout>
    );
}

function CreateDialog({
    scopes,
    onClose,
}: {
    scopes: Record<string, string>;
    onClose: () => void;
}) {
    const form = useForm<{ name: string; purpose: string; scopes: string[] }>({
        name: '',
        purpose: '',
        scopes: [],
    });
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.post('/admin/servicekonten', { onSuccess: onClose });
    };

    return (
        <Dialog
            open
            onOpenChange={(open) => (open ? undefined : onClose())}
            title="Servicekonto anlegen"
            footer={
                <DialogButtons
                    form="servicekonto"
                    label="Anlegen"
                    busy={form.processing}
                    onClose={onClose}
                />
            }
        >
            <form
                id="servicekonto"
                onSubmit={submit}
                className="flex flex-col gap-4"
            >
                <Field
                    label="Bezeichnung"
                    hint="z. B. EduKSX-Flow"
                    error={form.errors.name}
                    required
                >
                    <Input
                        value={form.data.name}
                        maxLength={80}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                    />
                </Field>
                <Field
                    label="Zweck"
                    hint="wozu das Modul die Daten braucht"
                    error={form.errors.purpose}
                    required
                >
                    <Input
                        value={form.data.purpose}
                        maxLength={255}
                        onChange={(event) =>
                            form.setData('purpose', event.target.value)
                        }
                    />
                </Field>
                <FieldGroup title="Rechte">
                    {form.errors.scopes ? (
                        <FieldError>{form.errors.scopes}</FieldError>
                    ) : null}
                    {Object.entries(scopes).map(([scope, label]) => (
                        <Checkbox
                            key={scope}
                            label={label}
                            hint={scope}
                            checked={form.data.scopes.includes(scope)}
                            onChange={(event) =>
                                form.setData(
                                    'scopes',
                                    event.target.checked
                                        ? [...form.data.scopes, scope]
                                        : form.data.scopes.filter(
                                              (entry) => entry !== scope,
                                          ),
                                )
                            }
                        />
                    ))}
                </FieldGroup>
            </form>
        </Dialog>
    );
}

function TokenDialog({
    account,
    onClose,
}: {
    account: Account;
    onClose: () => void;
}) {
    const form = useForm({ name: '', days: 365 });
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.post(`/admin/servicekonten/${account.id}/tokens`, {
            onSuccess: onClose,
        });
    };

    return (
        <Dialog
            open
            onOpenChange={(open) => (open ? undefined : onClose())}
            title={`Token für ${account.name}`}
            footer={
                <DialogButtons
                    form="token"
                    label="Erstellen"
                    busy={form.processing}
                    onClose={onClose}
                />
            }
        >
            <form id="token" onSubmit={submit} className="flex flex-col gap-4">
                <Field
                    label="Bezeichnung"
                    hint="z. B. Produktion"
                    error={form.errors.name}
                    required
                >
                    <Input
                        value={form.data.name}
                        maxLength={80}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                    />
                </Field>
                <Field label="Gültig" error={form.errors.days}>
                    <NativeSelect
                        value={form.data.days}
                        onChange={(event) =>
                            form.setData('days', Number(event.target.value))
                        }
                    >
                        <option value={30}>30 Tage</option>
                        <option value={90}>90 Tage</option>
                        <option value={180}>ein halbes Jahr</option>
                        <option value={365}>ein Jahr</option>
                    </NativeSelect>
                </Field>
            </form>
        </Dialog>
    );
}

function DialogButtons({
    form,
    label,
    busy,
    onClose,
}: {
    form: string;
    label: string;
    busy: boolean;
    onClose: () => void;
}) {
    return (
        <>
            <Button variant="outline" onClick={onClose}>
                Abbrechen
            </Button>
            <Button type="submit" form={form} loading={busy}>
                {label}
            </Button>
        </>
    );
}
