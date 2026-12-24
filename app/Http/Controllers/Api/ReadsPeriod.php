<?php

namespace App\Http\Controllers\Api;

use App\Planner\Dates;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

trait ReadsPeriod
{
    /** @return array{string, string} */
    private function requirePeriod(Request $request, int $maxDays): array
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d', 'after:1999-12-31'],
            'until' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before:2101-01-01'],
        ]);
        if (Dates::number($data['until']) - Dates::number($data['from']) >= $maxDays) {
            throw ValidationException::withMessages(['until' => "Der Zeitraum umfasst höchstens {$maxDays} Tage."]);
        }

        return [$data['from'], $data['until']];
    }
}
