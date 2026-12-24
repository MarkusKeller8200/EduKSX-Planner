/** Angaben, die jede Seite erhält (HandleInertiaRequests). */
export type SharedProps = {
    name: string;
    auth: {
        user: { name: string; role: string };
        can: Record<string, boolean>;
    } | null;
    school: string | null;
    flash: { status: string | null };
    footer: {
        version: string;
        stage: string;
        build: string | null;
        versionHref: string;
        helpHref: string;
        privacyHref: string;
        legalHref: string;
        sourceUrl: string;
        issuesUrl: string | null;
        projectPageUrl: string | null;
        sponsorUrl: string | null;
    };
    errors: Record<string, string>;
    [key: string]: unknown;
};
