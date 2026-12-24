<?php

use App\Http\Controllers\Api\DeadlineController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\SchoolYearController;
use Illuminate\Support\Facades\Route;

// Schnittstelle für andere Module: Token eines Servicekontos mit Scope, beschrieben in openapi/planner-v1.json
Route::prefix('v1')->middleware('throttle:api')->group(function (): void {
    Route::middleware('eduksx.service-token:planner:calendar.read')->group(function (): void {
        Route::get('org/calendar-events', [EventController::class, 'index']);
        Route::get('org/calendar-events/export', [EventController::class, 'export']);
        Route::get('org/calendar-events/{calendarEvent}', [EventController::class, 'show'])->whereUuid('calendarEvent')->name('api.calendar-events.show');
        Route::get('org/calendar-occurrences', [EventController::class, 'occurrences']);
        Route::get('org/calendar-catalogs', [SchoolYearController::class, 'catalogs']);
        Route::get('org/school-years', [SchoolYearController::class, 'index']);
        Route::get('org/school-holidays', [SchoolYearController::class, 'holidays']);
        Route::get('org/school-days', [SchoolYearController::class, 'days']);
        Route::get('org/external-deadlines', [DeadlineController::class, 'index']);
    });
    Route::middleware('eduksx.service-token:planner:calendar.write')->group(function (): void {
        Route::post('org/calendar-events', [EventController::class, 'store']);
        Route::patch('org/calendar-events/{calendarEvent}', [EventController::class, 'update'])->whereUuid('calendarEvent');
        Route::delete('org/calendar-events/{calendarEvent}', [EventController::class, 'destroy'])->whereUuid('calendarEvent');
    });
    Route::middleware('eduksx.service-token:planner:completions.write')->group(function (): void {
        Route::put('org/calendar-events/{calendarEvent}/completion', [EventController::class, 'complete'])->whereUuid('calendarEvent');
        Route::delete('org/calendar-events/{calendarEvent}/completion', [EventController::class, 'reopen'])->whereUuid('calendarEvent');
    });
    Route::middleware('eduksx.service-token:planner:deadlines.write')->where(['module' => '[a-z][a-z0-9_]{1,39}', 'reference' => '[A-Za-z0-9._:-]{1,80}'])->group(function (): void {
        Route::put('org/external-deadlines/{module}/{reference}', [DeadlineController::class, 'put']);
        Route::delete('org/external-deadlines/{module}/{reference}', [DeadlineController::class, 'destroy']);
    });
});
