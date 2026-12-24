<?php

namespace App\Http\Controllers\Api;

use App\Calendar\DeadlineStatus;
use App\Http\Controllers\Controller;
use App\Models\ExternalDeadline;
use App\Support\Organization;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Fristen anderer Module (PLN-F-06, F-11, F-14): `flow` meldet offene Schritte, `staffing` seine Fristen. Das Modul führt
 * den Eintrag unter seiner eigenen Kennung; wiederholtes Melden ist ohne Nebenwirkung (PUT).
 */
class DeadlineController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['module' => ['nullable', 'string', 'max:40'], 'calendar_event_id' => ['nullable', 'uuid'], 'limit' => ['nullable', 'integer', 'between:1,200']]);
        $rows = ExternalDeadline::query()
            ->when($data['module'] ?? null, fn (Builder $q, string $module) => $q->where('source_module', $module))
            ->when($data['calendar_event_id'] ?? null, fn (Builder $q, string $id) => $q->where('calendar_event_id', $id));

        return response()->json(CursorPagination::paginate($rows, $request, ['due_on'], 'id', self::resource(...)), headers: ETag::privateHeaders());
    }

    public function put(Request $request, string $module, string $reference): JsonResponse
    {
        $data = validator($request->json()->all(), [
            'title' => ['required', 'string', 'max:200'],
            'due_on' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', Rule::enum(DeadlineStatus::class)],
            'calendar_event_id' => ['nullable', 'uuid', Rule::exists('calendar_events', 'id')->where('organization_id', Organization::id())->whereNull('deleted_at'), 'required_with:occurrence_on'],
            'occurrence_on' => ['nullable', 'date_format:Y-m-d'],
        ])->validate() + ['calendar_event_id' => null, 'occurrence_on' => null];
        [$row, $created] = DB::transaction(function () use ($module, $reference, $data): array {
            $row = ExternalDeadline::query()->where('source_module', $module)->where('source_reference', $reference)->lockForUpdate()->first();
            if ($row !== null) {
                $row->fill($data)->save();

                return [$row, false];
            }

            return [ExternalDeadline::query()->create($data + ['source_module' => $module, 'source_reference' => $reference]), true];
        });

        return response()->json(['data' => self::resource($row)], $created ? 201 : 200, ETag::privateHeaders());
    }

    public function destroy(string $module, string $reference): Response
    {
        ExternalDeadline::query()->where('source_module', $module)->where('source_reference', $reference)->firstOrFail()->delete();

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private static function resource(ExternalDeadline $row): array
    {
        return [
            'id' => $row->id, 'source_module' => $row->source_module, 'source_reference' => $row->source_reference, 'title' => $row->title,
            'due_on' => $row->due_on->toDateString(), 'status' => $row->status->value, 'calendar_event_id' => $row->calendar_event_id, 'occurrence_on' => $row->occurrence_on?->toDateString(),
        ];
    }
}
