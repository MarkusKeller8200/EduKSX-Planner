import { ApiEndpoint } from '@eduksx/ui';
import InfoLayout, { InfoSection, TEXT_LINK } from '@/layouts/info-layout';

type Endpoint = {
    id: string;
    method: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
    path: string;
    summary: string;
    description: string;
    tag: string;
    scope: string;
    parameters: {
        name: string;
        in: 'path' | 'query' | 'header';
        type: string;
        required: boolean;
        description: string;
    }[];
    responses: { status: string; description: string }[];
};

export default function Api({
    spec,
}: {
    spec: { version: string; description: string; endpoints: Endpoint[] };
}) {
    return (
        <InfoLayout
            title="Schnittstelle"
            lead={`REST-API für andere Module, Version ${spec.version}.`}
        >
            <InfoSection id="zugang" title="Zugang">
                <p>{spec.description}</p>
                <p>
                    Die Administration legt unter «Servicekonten» ein Konto mit
                    den nötigen Rechten und ein Token an. Maschinenlesbar:{' '}
                    <a href="/openapi/planner-v1.json" className={TEXT_LINK}>
                        OpenAPI-Beschreibung
                    </a>
                    .
                </p>
            </InfoSection>
            {[...Map.groupBy(spec.endpoints, (endpoint) => endpoint.tag)].map(
                ([tag, endpoints]) => (
                    <section
                        key={tag}
                        aria-label={tag}
                        className="flex flex-col gap-3"
                    >
                        <h2 className="text-lg font-semibold">{tag}</h2>
                        {endpoints.map((endpoint) => (
                            <ApiEndpoint
                                key={endpoint.id}
                                method={endpoint.method}
                                path={`/api${endpoint.path}`}
                                summary={endpoint.summary}
                                description={
                                    <>
                                        {endpoint.description ? (
                                            <p>{endpoint.description}</p>
                                        ) : null}
                                        <ul className="mt-2">
                                            {endpoint.responses.map(
                                                (response) => (
                                                    <li key={response.status}>
                                                        <code>
                                                            {response.status}
                                                        </code>{' '}
                                                        {response.description}
                                                    </li>
                                                ),
                                            )}
                                        </ul>
                                    </>
                                }
                                parameters={endpoint.parameters}
                                permission={endpoint.scope || undefined}
                            />
                        ))}
                    </section>
                ),
            )}
        </InfoLayout>
    );
}
