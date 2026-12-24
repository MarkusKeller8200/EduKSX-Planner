/** JSON an eine Route mit Sitzung senden, wo Inertia nicht passt (Vorschau, Aufgaben für Passkeys). */
export function postJson(
    url: string,
    body: string,
    signal?: AbortSignal,
): Promise<Response> {
    const token = /(?:^|; )XSRF-TOKEN=([^;]*)/.exec(document.cookie)?.[1];

    return fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': token ? decodeURIComponent(token) : '',
        },
        body,
        signal: signal ?? null,
    });
}
