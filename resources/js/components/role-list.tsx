import { ValueBadge } from '@eduksx/ui';
import type { EventInfo } from '@/types/calendar';

export const PARTICIPATION: Record<string, string> = {
    A: 'führt aus',
    E: 'entscheidet',
    V: 'verantwortet',
    M: 'wirkt mit',
};

export const participationText = (letters: string[]): string =>
    letters.map((letter) => PARTICIPATION[letter] ?? letter).join(', ');

/** Zuständige Rollen als Kürzel mit Beteiligung, z. B. «SL A/V»; ausgeschrieben beim Darüberfahren und für Bildschirmleser. */
export default function RoleList({ roles }: { roles: EventInfo['roles'] }) {
    if (roles.length === 0) {
        return null;
    }

    return (
        <ul className="flex flex-wrap gap-1" aria-label="Zuständig">
            {roles.map((role) => (
                <li key={role.code}>
                    <ValueBadge color="slate">
                        <span
                            aria-hidden
                            title={`${role.name}: ${participationText(role.letters)}`}
                        >
                            {role.code} {role.letters.join('/')}
                        </span>
                        <span className="sr-only">
                            {role.name} {participationText(role.letters)}
                        </span>
                    </ValueBadge>
                </li>
            ))}
        </ul>
    );
}
