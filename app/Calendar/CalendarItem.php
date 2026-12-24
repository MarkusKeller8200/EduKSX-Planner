<?php

namespace App\Calendar;

use App\Models\CalendarEvent;
use App\Planner\Occurrence;

/** Ein Vorkommen eines Termins mit seinem Stand, wie es Ansichten, Export und Schnittstelle brauchen. */
final readonly class CalendarItem
{
    /**
     * @param  list<string>  $doneTaskIds
     * @param  int  $seriesCount  Vorkommen im Zeitraum, wenn von einer Serie nur eines gezeigt wird; sonst 1
     */
    public function __construct(
        public CalendarEvent $event,
        public Occurrence $occurrence,
        public OccurrenceStatus $status,
        public ?string $completedOn,
        public array $doneTaskIds,
        public int $seriesCount = 1,
    ) {}

    public function withSeriesCount(int $count): self
    {
        return new self($this->event, $this->occurrence, $this->status, $this->completedOn, $this->doneTaskIds, $count);
    }
}
