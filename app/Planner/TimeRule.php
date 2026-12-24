<?php

namespace App\Planner;

use InvalidArgumentException;

/**
 * Zeitregel eines Termins (PLN-F-02), gespeichert als JSON in `calendar_events.time_rule`. Einzige Stelle, die eine
 * Regel prüft und in Worte fasst. Formen:
 *
 * - einmal im Jahr: `{"type":"quarter","quarter":1}`, `{"type":"week","week":5}`, `{"type":"date","date":"02-15"}`,
 *   `{"type":"range","from":"03-01","until":"05-31"}` (Ende vor Beginn = über den Jahreswechsel)
 * - Schuljahr und Ferien: `{"type":"anchor","anchor":"school_year_end","offset":-2,"unit":"months"}`
 * - Abschnitte: `{"type":"section","section":"semester","at":"start|end|whole","offset":-14}` (Tage)
 * - wiederkehrend: `{"type":"monthly","day":15}` (oder `"last"`), `{"type":"weekly","weekday":1}`,
 *   `{"type":"daily|weekdays|weekend|workdays|school_days"}`
 */
final readonly class TimeRule
{
    public const YEARLY = ['date', 'range', 'week', 'quarter'];

    /** Viele Vorkommen je Jahr: in Liste und Zeitleiste nur das nächste zeigen. */
    public const SERIES = ['weekly', 'daily', 'weekdays', 'weekend', 'workdays', 'school_days'];

    public const DAILY = ['daily', 'weekdays', 'weekend', 'workdays', 'school_days'];

    public const TYPES = [
        'date' => 'Datum',
        'range' => 'Zeitraum',
        'week' => 'Kalenderwoche',
        'quarter' => 'Quartal',
        'anchor' => 'Bezug auf Schuljahr oder Ferien',
        'section' => 'Semester, Quartal oder Trimester',
        'monthly' => 'monatlich',
        'weekly' => 'wöchentlich',
        'daily' => 'täglich',
        'weekdays' => 'Wochentage (Mo–Fr)',
        'weekend' => 'Wochenende (Sa–So)',
        'workdays' => 'Arbeitstage',
        'school_days' => 'Schultage',
    ];

    public const HOLIDAY_ANCHORS = [
        'autumn_holidays' => 'Herbstferien',
        'christmas_holidays' => 'Weihnachtsferien',
        'sports_holidays' => 'Sportferien',
        'spring_holidays' => 'Frühlingsferien',
        'summer_holidays' => 'Sommerferien',
    ];

    public const ANCHORS = [
        'school_year_changeover' => 'Schuljahreswechsel',
        'school_year_start' => 'Schuljahresbeginn (1. Schultag)',
        'first_semester_end' => 'Semesterende (1. Semester)',
        'second_semester_start' => 'Semesterwechsel (Beginn 2. Semester)',
        'semester_end' => 'Semesterende (beide Semester)',
        'school_year_end' => 'Schuljahresende (letzter Schultag)',
        'autumn_holidays_start' => 'Beginn Herbstferien',
        'autumn_holidays_end' => 'Ende Herbstferien (letzter Ferientag)',
        'christmas_holidays_start' => 'Beginn Weihnachtsferien',
        'christmas_holidays_end' => 'Ende Weihnachtsferien (letzter Ferientag)',
        'sports_holidays_start' => 'Beginn Sportferien',
        'sports_holidays_end' => 'Ende Sportferien (letzter Ferientag)',
        'spring_holidays_start' => 'Beginn Frühlingsferien',
        'spring_holidays_end' => 'Ende Frühlingsferien (letzter Ferientag)',
        'summer_holidays_start' => 'Beginn Sommerferien',
        'summer_holidays_end' => 'Ende Sommerferien (letzter Ferientag)',
    ];

    public const SECTIONS = ['semester' => 'Semester', 'quarter' => 'Quartal', 'trimester' => 'Trimester'];

    public const UNITS = ['days' => ['Tag', 'Tage'], 'weeks' => ['Woche', 'Wochen'], 'months' => ['Monat', 'Monate']];

    public const WEEKDAYS = [1 => 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'];

    private const QUARTERS = [1 => 'Januar–März', 'April–Juni', 'Juli–September', 'Oktober–Dezember'];

    private const EDGES = [
        'semester' => ['Semesterbeginn', 'Semesterende'],
        'quarter' => ['Quartalsbeginn', 'Quartalsende'],
        'trimester' => ['Trimesterbeginn', 'Trimesterende'],
    ];

    private const MAX_OFFSET = 730;

    /** @param  array<string, int|string>  $data  geprüft und auf die Felder der Art beschränkt */
    private function __construct(public string $type, private array $data) {}

    /**
     * @param  array<array-key, mixed>  $rule
     *
     * @throws InvalidArgumentException mit einer Meldung für die Oberfläche
     */
    public static function from(array $rule): self
    {
        $type = $rule['type'] ?? null;
        if (! is_string($type) || ! isset(self::TYPES[$type])) {
            throw new InvalidArgumentException('Bitte eine Zeitregel wählen.');
        }
        $data = match ($type) {
            'date' => ['date' => self::monthDay($rule['date'] ?? null, 'Bitte Tag und Monat angeben.')],
            'range' => [
                'from' => self::monthDay($rule['from'] ?? null, 'Bitte den Beginn des Zeitraums angeben.'),
                'until' => self::monthDay($rule['until'] ?? null, 'Bitte das Ende des Zeitraums angeben.'),
            ],
            'week' => ['week' => self::integer($rule['week'] ?? null, 1, 53, 'Die Kalenderwoche liegt zwischen 1 und 53.')],
            'quarter' => ['quarter' => self::integer($rule['quarter'] ?? null, 1, 4, 'Das Quartal liegt zwischen 1 und 4.')],
            'anchor' => [
                'anchor' => self::choice($rule['anchor'] ?? null, self::ANCHORS, 'Bitte einen Zeitpunkt wählen.'),
                'offset' => self::integer($rule['offset'] ?? 0, -self::MAX_OFFSET, self::MAX_OFFSET, 'Der Versatz ist zu gross.'),
                'unit' => self::choice($rule['unit'] ?? 'days', self::UNITS, 'Bitte Tage, Wochen oder Monate wählen.'),
            ],
            'section' => [
                'section' => self::choice($rule['section'] ?? null, self::SECTIONS, 'Bitte einen Abschnitt wählen.'),
                'at' => self::choice($rule['at'] ?? null, ['start' => 1, 'end' => 1, 'whole' => 1], 'Bitte Beginn, Ende oder ganz wählen.'),
                'offset' => ($rule['at'] ?? null) === 'whole' ? 0 : self::integer($rule['offset'] ?? 0, -self::MAX_OFFSET, self::MAX_OFFSET, 'Der Versatz ist zu gross.'),
            ],
            'monthly' => ['day' => ($rule['day'] ?? null) === 'last' ? 'last' : self::integer($rule['day'] ?? null, 1, 31, 'Der Tag liegt zwischen 1 und 31.')],
            'weekly' => ['weekday' => self::integer($rule['weekday'] ?? null, 1, 7, 'Bitte einen Wochentag wählen.')],
            default => [],
        };
        // «offset» 730 gilt für Tage; Monate und Wochen entsprechend begrenzen (höchstens rund zwei Jahre)
        $limit = ['days' => self::MAX_OFFSET, 'weeks' => 104, 'months' => 24][$data['unit'] ?? 'days'];
        if (abs((int) ($data['offset'] ?? 0)) > $limit) {
            throw new InvalidArgumentException('Der Versatz ist zu gross (höchstens zwei Jahre).');
        }

        return new self($type, $data);
    }

    /** @return array<string, int|string> kanonische Form für die Datenbank und die API */
    public function toArray(): array
    {
        return ['type' => $this->type] + $this->data;
    }

    public function int(string $key): int
    {
        return (int) ($this->data[$key] ?? 0);
    }

    public function string(string $key): string
    {
        return (string) ($this->data[$key] ?? '');
    }

    public function isYearly(): bool
    {
        return in_array($this->type, self::YEARLY, true);
    }

    public function isSeries(): bool
    {
        return in_array($this->type, self::SERIES, true);
    }

    /** Gruppe für den Filter «Regel»: yearly, school_year oder recurring */
    public function group(): string
    {
        return $this->isYearly() ? 'yearly' : ($this->type === 'anchor' ? 'school_year' : 'recurring');
    }

    /** Regel in Worten, z. B. «2 Monate vor Schuljahresende (letzter Schultag)». */
    public function describe(?int $onlyYear = null, ?int $everyYears = null, ?int $cycleStart = null): string
    {
        $cycle = $everyYears !== null && $everyYears > 1 ? "alle {$everyYears} Jahre ab {$cycleStart}" : null;
        if ($this->isYearly()) {
            $when = $onlyYear !== null ? "nur {$onlyYear}" : ($cycle ?? 'jährlich');

            return $when.', '.match ($this->type) {
                'quarter' => 'Quartal '.$this->int('quarter').' ('.self::QUARTERS[$this->int('quarter')].')',
                'week' => 'Kalenderwoche '.$this->int('week'),
                'date' => 'am '.self::dayMonth($this->string('date')),
                default => self::dayMonth($this->string('from')).'–'.self::dayMonth($this->string('until')),
            };
        }
        $offset = $this->int('offset');
        $text = match ($this->type) {
            'anchor' => ($offset === 0 ? 'am ' : self::offsetText($offset, $this->string('unit'))).self::ANCHORS[$this->string('anchor')],
            'section' => 'jedes '.self::SECTIONS[$this->string('section')].match ($this->string('at')) {
                'whole' => ' (ganzer Abschnitt)',
                default => ': '.($offset === 0 ? 'am ' : self::offsetText($offset, 'days')).self::EDGES[$this->string('section')][$this->string('at') === 'end' ? 1 : 0],
            },
            'monthly' => 'monatlich am '.($this->string('day') === 'last' ? 'letzten Tag' : $this->int('day').'.'),
            'weekly' => 'wöchentlich am '.self::WEEKDAYS[$this->int('weekday')],
            'daily' => 'täglich',
            'weekdays' => 'alle Wochentage (Montag–Freitag)',
            'weekend' => 'jedes Wochenende (Samstag–Sonntag)',
            'workdays' => 'alle Arbeitstage (Mo–Fr ohne Feiertage)',
            default => 'alle Schultage (ohne Ferien, freie Tage und Feiertage)',
        };
        $limit = $onlyYear !== null ? "nur {$onlyYear}" : $cycle;

        return $limit === null ? $text : "{$limit}: {$text}";
    }

    private static function offsetText(int $offset, string $unit): string
    {
        $count = abs($offset);

        return $count.' '.self::UNITS[$unit][$count === 1 ? 0 : 1].($offset < 0 ? ' vor ' : ' nach ');
    }

    private static function dayMonth(string $monthDay): string
    {
        return substr($monthDay, 3, 2).'.'.substr($monthDay, 0, 2).'.';
    }

    private static function monthDay(mixed $value, string $message): string
    {
        // 2024 ist ein Schaltjahr: der 29. Februar ist erlaubt (in anderen Jahren gilt der 28.)
        if (! is_string($value) || ! Dates::isValid('2024-'.$value)) {
            throw new InvalidArgumentException($message);
        }

        return $value;
    }

    private static function integer(mixed $value, int $min, int $max, string $message): int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);
        if ($number === false || is_bool($value) || $number < $min || $number > $max) {
            throw new InvalidArgumentException($message);
        }

        return $number;
    }

    /** @param  array<string, mixed>  $options */
    private static function choice(mixed $value, array $options, string $message): string
    {
        if (! is_string($value) || ! isset($options[$value])) {
            throw new InvalidArgumentException($message);
        }

        return $value;
    }
}
