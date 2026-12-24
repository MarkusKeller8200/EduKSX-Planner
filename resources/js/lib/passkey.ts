import { postJson } from '@/lib/http';

/** Meldung für die Person; der Grund bleibt auf dem Server. */
export class PasskeyError extends Error {}

export function passkeysSupported(): boolean {
    return (
        typeof window !== 'undefined' &&
        'PublicKeyCredential' in window &&
        typeof PublicKeyCredential.parseRequestOptionsFromJSON === 'function'
    );
}

async function options<T>(url: string, body: object): Promise<T> {
    const response = await postJson(url, JSON.stringify(body));
    if (response.ok) {
        return (await response.json()) as T;
    }
    if (response.status === 422) {
        const { message } = (await response.json()) as { message: string };
        throw new PasskeyError(message);
    }
    throw new PasskeyError(
        response.status === 429
            ? 'Zu viele Versuche. Bitte in einer Minute nochmals.'
            : 'Das hat nicht geklappt. Bitte die Seite neu laden.',
    );
}

/** Fragt das Gerät; Abbruch durch die Person oder Ablauf der Zeit ergibt eine Meldung. */
async function ask(request: Promise<Credential | null>): Promise<string> {
    try {
        const credential = await request;
        if (credential instanceof PublicKeyCredential) {
            return JSON.stringify(credential.toJSON());
        }
    } catch (error) {
        if (
            error instanceof DOMException &&
            error.name === 'InvalidStateError'
        ) {
            throw new PasskeyError(
                'Auf diesem Gerät besteht schon ein Passkey für Ihr Konto.',
            );
        }
    }
    throw new PasskeyError('Abgebrochen. Es wurde kein Passkey verwendet.');
}

export async function signInWithPasskey(): Promise<string> {
    const publicKey = await options<PublicKeyCredentialRequestOptionsJSON>(
        '/anmelden/passkey/optionen',
        {},
    );

    return ask(
        navigator.credentials.get({
            publicKey:
                PublicKeyCredential.parseRequestOptionsFromJSON(publicKey),
        }),
    );
}

export async function createPasskey(password: string): Promise<string> {
    const publicKey = await options<PublicKeyCredentialCreationOptionsJSON>(
        '/konto/passkeys/optionen',
        { password },
    );

    return ask(
        navigator.credentials.create({
            publicKey:
                PublicKeyCredential.parseCreationOptionsFromJSON(publicKey),
        }),
    );
}
