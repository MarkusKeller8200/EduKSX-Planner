import { router } from '@inertiajs/react';
import {
    APPEARANCE_COMMAND,
    AppearanceButton,
    ColorSchemeToggle,
    CommandPaletteButton,
    ContrastToggle,
    FullscreenButton,
    useColorScheme,
    useContrast,
    ViewAlignToggle,
    ViewWidthToggle,
} from '@eduksx/ui';
import type { CommandItem, ViewWidth } from '@eduksx/ui';

export type Command = {
    label: string;
    href: string;
    hint?: string;
    group?: string;
};

/**
 * Werkzeuge rechts in der Kopfzeile, in jedem Modul gleich (EduKSX-UI KONZEPT-OBERFLAECHE §2.1): Suche nach Seiten und
 * Befehlen, Ansicht, Farbschema, Kontrast und Erscheinungsbild. Alle Wahlen liegen nur im Browser.
 */
export default function HeaderTools({
    commands,
    view,
    onViewChange,
    sideNav = false,
}: {
    commands: Command[];
    view: ViewWidth;
    onViewChange: (view: ViewWidth) => void;
    sideNav?: boolean;
}) {
    const [scheme, setScheme] = useColorScheme();
    const [contrast, setContrast] = useContrast();
    const items: CommandItem[] = [
        ...commands.map((command, index) => ({
            id: `seite:${command.href}`,
            group: command.group ?? 'Seiten',
            label: command.label,
            hint: command.hint,
            suggested: index < 6,
            onSelect: () => router.visit(command.href),
        })),
        {
            id: 'hell',
            group: 'Einstellungen',
            label: 'Farbschema: Hell',
            keywords: 'light modus',
            onSelect: () => setScheme('light'),
        },
        {
            id: 'dunkel',
            group: 'Einstellungen',
            label: 'Farbschema: Dunkel',
            keywords: 'dark nacht modus',
            onSelect: () => setScheme('dark'),
        },
        {
            id: 'system',
            group: 'Einstellungen',
            label: 'Farbschema: Wie System',
            keywords: 'automatisch modus',
            onSelect: () => setScheme('system'),
        },
        {
            id: 'kontrast',
            group: 'Einstellungen',
            label: contrast
                ? 'Kontrastmodus ausschalten'
                : 'Kontrastmodus einschalten',
            keywords: 'sehen barrierefrei',
            onSelect: () => setContrast(!contrast),
        },
        APPEARANCE_COMMAND,
    ];

    return (
        <>
            <CommandPaletteButton items={items} />
            <div className="hidden items-center gap-2 lg:flex">
                <ViewWidthToggle value={view} onChange={onViewChange} />
                <FullscreenButton />
                <ViewAlignToggle sideNav={sideNav} />
            </div>
            <div className="hidden items-center gap-2 sm:flex">
                <ColorSchemeToggle value={scheme} onChange={setScheme} />
                <ContrastToggle value={contrast} onChange={setContrast} />
            </div>
            <AppearanceButton />
        </>
    );
}
