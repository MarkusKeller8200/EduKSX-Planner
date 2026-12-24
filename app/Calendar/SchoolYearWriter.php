<?php

namespace App\Calendar;

use App\Models\SchoolHoliday;
use App\Models\SchoolYear;
use App\Outbox\Outbox;
use Illuminate\Support\Facades\DB;

final class SchoolYearWriter
{
    /** @param  array<string, mixed>  $data  aus SchoolYearInput::validate() */
    public function save(SchoolYear $year, array $data): SchoolYear
    {
        return DB::transaction(function () use ($year, $data): SchoolYear {
            $verb = $year->exists ? 'updated' : 'created';
            $year->fill(array_intersect_key($data, array_flip(['name', ...SchoolYearInput::DATES])));
            if ($year->exists) {
                $year->updated_at = now()->max($year->updated_at?->copy()->addSecond());
            }
            $year->save();

            $existing = $year->holidays()->get()->keyBy('id');
            $rows = [];
            foreach ((array) $data['holidays'] as $holiday) {
                $rows[] = [isset($holiday['id']) ? $existing->pull($holiday['id']) : null, $holiday];
            }
            // zuerst löschen und Anker lösen: ein Anker kommt je Schuljahr höchstens einmal vor
            $existing->each(fn (SchoolHoliday $holiday) => $holiday->delete());
            foreach ($rows as [$row, $holiday]) {
                if ($row !== null && $row->anchor !== null && $row->anchor !== ($holiday['anchor'] ?? null)) {
                    $row->fill(['anchor' => null])->save();
                }
            }
            foreach ($rows as [$row, $holiday]) {
                unset($holiday['id']);
                $row !== null ? $row->fill($holiday + ['anchor' => null])->save() : $year->holidays()->create($holiday);
            }
            Outbox::record("planner.school_year.{$verb}", $year->organization_id, $year->id, ['school_year_id' => $year->id, 'school_year_platform_id' => $year->platform_id]);

            return $year->unsetRelations();
        });
    }

    public function delete(SchoolYear $year): void
    {
        DB::transaction(function () use ($year): void {
            Outbox::record('planner.school_year.deleted', $year->organization_id, $year->id, ['school_year_id' => $year->id, 'school_year_platform_id' => $year->platform_id]);
            $year->holidays()->get()->each(fn (SchoolHoliday $holiday) => $holiday->delete());
            $year->delete();
        });
    }
}
