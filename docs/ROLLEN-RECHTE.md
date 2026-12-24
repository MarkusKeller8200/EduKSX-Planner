# Rollen und Rechte – planner

> Erzeugt mit `php artisan eduksx:rollen-rechte` aus `config/eduksx.php` (`access`) – nicht von Hand ändern.
> Regeln: EduKSX-Architektur KONZEPT-ROLLEN (RO1–RO3). Geprüft wird immer das Recht, nie der Rollenname.

| Recht | Bezeichnung | Scope | Schutzklasse | `reader` | `editor` | `admin` | Super-Admin |
| --- | --- | --- | --- | :---: | :---: | :---: | :---: |
| `administration.access` | Administration öffnen | `planner:administration.admin` | privileged |  |  | ✓ | ✓ |
| `calendar.read` | Kalender, Schuljahre und Kataloge ansehen, eigene Kalender-Abos führen | `planner:calendar.read` | normal | ✓ | ✓ | ✓ | ✓ |
| `calendar.write` | Termine anlegen, bearbeiten und in den Papierkorb legen | `planner:calendar.write` | normal |  | ✓ | ✓ | ✓ |
| `catalogs.admin` | Bereiche, Rollen, Quellen und Zeitangaben pflegen | `planner:catalogs.admin` | privileged |  |  | ✓ | ✓ |
| `completions.write` | Termine und Teilaufgaben als erledigt vermerken | `planner:completions.write` | normal |  | ✓ | ✓ | ✓ |
| `deadlines.write` | Fristen anderer Module melden (Schnittstelle) | `planner:deadlines.write` | normal |  | ✓ | ✓ | ✓ |
| `school_years.write` | Schuljahre, Ferien und freie Tage pflegen | `planner:school_years.write` | normal |  | ✓ | ✓ | ✓ |
| `service_accounts.manage` | Servicekonten und Tokens verwalten | `planner:service_accounts.admin` | privileged |  |  | ✓ | ✓ |
| `settings.write` | Einstellungen ändern | `planner:settings.admin` | privileged |  |  | ✓ | ✓ |
| `users.manage` | Konten anlegen, sperren und Rollen vergeben | `planner:users.admin` | privileged |  |  | ✓ | ✓ |

Schutzklassen: `normal`; `privileged` verlangt den zweiten Faktor; `system` nur Super-Admin.
Super-Admin: alle Rechte ausser besonders schützenswerten (–); dafür braucht auch er eine Rolle (RO3) oder den
protokollierten Notfallzugriff: je Organisation höchstens 60 Minuten, mit Step-up und Grund, Meldung an die Admins (#66).
