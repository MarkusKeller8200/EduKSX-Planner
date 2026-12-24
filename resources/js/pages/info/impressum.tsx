import { Alert } from '@eduksx/ui';
import InfoLayout, { InfoSection } from '@/layouts/info-layout';

type Operator = {
    name: string;
    address: string;
    contact: string;
    privacy: string;
};

const LABELS: Record<keyof Operator, string> = {
    name: 'Betreiberin',
    address: 'Anschrift',
    contact: 'Kontakt',
    privacy: 'Kontakt für den Datenschutz',
};

/** Angaben zur Betreiberin aus den Einstellungen der Instanz, nie fest im Code (MV8 W8). */
export default function Imprint({ operator }: { operator: Operator }) {
    const fields = (Object.keys(LABELS) as (keyof Operator)[]).filter(
        (field) => operator[field] !== '',
    );

    return (
        <InfoLayout title="Impressum" lead="Wer diese Instanz betreibt.">
            {fields.length < Object.keys(LABELS).length ? (
                <Alert variant="info">
                    {fields.length === 0
                        ? 'Die Angaben zur Betreiberin sind noch nicht erfasst.'
                        : 'Die Angaben zur Betreiberin sind noch nicht vollständig.'}{' '}
                    Die Administration ergänzt sie in den Einstellungen.
                </Alert>
            ) : null}
            {fields.length > 0 ? (
                <InfoSection id="betrieb" title="Betrieb">
                    <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-[auto_1fr]">
                        {fields.map((field) => (
                            <div key={field} className="contents">
                                <dt className="font-medium">{LABELS[field]}</dt>
                                <dd className="break-words">
                                    {operator[field]}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </InfoSection>
            ) : null}
        </InfoLayout>
    );
}
