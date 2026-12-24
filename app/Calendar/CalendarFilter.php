<?php

namespace App\Calendar;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Filter der Ansichten (PLN-F-05), aus der Adresse gelesen; unbekannte Werte gelten als nicht gesetzt. */
final readonly class CalendarFilter
{
    public const RULE_GROUPS = ['yearly' => 'einmal im Jahr', 'school_year' => 'nach Schuljahr und Ferien', 'recurring' => 'wiederkehrend'];

    public function __construct(
        public ?string $areaId = null,
        public ?string $roleId = null,
        public ?string $sourceId = null,
        public ?EventType $type = null,
        public ?string $ruleGroup = null,
        public string $search = '',
        public bool $onlyOpen = false,
        public bool $onlyWithFlow = false,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $uuid = function (string $key) use ($request): ?string {
            $value = $request->query($key);

            return is_string($value) && Str::isUuid($value) ? $value : null;
        };
        $text = function (string $key) use ($request): string {
            $value = $request->query($key);

            return is_string($value) ? trim($value) : '';
        };

        return new self(
            areaId: $uuid('bereich'),
            roleId: $uuid('rolle'),
            sourceId: $uuid('quelle'),
            type: EventType::tryFrom($text('art')),
            ruleGroup: isset(self::RULE_GROUPS[$text('regel')]) ? $text('regel') : null,
            search: Str::limit($text('suche'), 100, ''),
            onlyOpen: $request->boolean('offen'),
            onlyWithFlow: $request->boolean('ablauf'),
        );
    }

    /** @return array<string, string|bool|null> Werte unter den Namen der Adresse */
    public function toArray(): array
    {
        return [
            'bereich' => $this->areaId,
            'rolle' => $this->roleId,
            'quelle' => $this->sourceId,
            'art' => $this->type?->value,
            'regel' => $this->ruleGroup,
            'suche' => $this->search,
            'offen' => $this->onlyOpen,
            'ablauf' => $this->onlyWithFlow,
        ];
    }
}
