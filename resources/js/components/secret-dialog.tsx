import { Alert, Button, CopyField, Dialog } from '@eduksx/ui';
import { useState } from 'react';
import type { ReactNode } from 'react';

/** Zeigt einen Wert, der nur dieses eine Mal erscheint (Startpasswort, Token, Adresse eines Abos). */
export default function SecretDialog({
    title,
    label,
    value,
    children,
}: {
    title: string;
    label: string;
    value: string;
    children: ReactNode;
}) {
    const [open, setOpen] = useState(true);

    return (
        <Dialog
            open={open}
            onOpenChange={setOpen}
            title={title}
            footer={<Button onClick={() => setOpen(false)}>Fertig</Button>}
        >
            <div className="flex flex-col gap-4">
                <Alert variant="warning">
                    Dieser Wert erscheint nur jetzt. Bitte kopieren, bevor Sie
                    das Fenster schliessen.
                </Alert>
                <CopyField value={value} label={label} aria-label={label} />
                <div className="text-sm text-muted-foreground">{children}</div>
            </div>
        </Dialog>
    );
}
