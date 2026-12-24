<?php

namespace App\Http\Controllers;

use App\Calendar\CalendarFilter;
use App\Calendar\CalendarPresenter;
use App\Calendar\CalendarReader;
use App\Calendar\IcsExport;
use App\Models\CalendarSubscription;
use App\Models\User;
use App\Planner\Dates;
use App\Support\Organization;
use App\Support\PlannerSettings;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Kalender-Abos je Rolle (PLN-F-07): jede Person führt ihre eigenen; die Adresse erscheint nur einmal. */
class SubscriptionController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('subscriptions/index', [
            'subscriptions' => CalendarSubscription::query()->with('role')->where('created_by_id', $request->user()?->getAuthIdentifier())->whereNull('revoked_at')->orderByDesc('created_at')->get()
                ->map(fn (CalendarSubscription $s): array => [
                    'id' => $s->id, 'name' => $s->name, 'role' => $s->role?->name, 'created_on' => CalendarReader::localDate($s->created_at), 'last_used_on' => $s->last_used_on?->toDateString(),
                ])->all(),
            'roles' => CalendarPresenter::catalogs()['roles'],
            'new_url' => $request->session()->get('subscription_url'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'calendar_role_id' => ['nullable', 'uuid', Rule::exists('calendar_roles', 'id')->where('organization_id', Organization::id())],
        ], attributes: ['name' => 'Bezeichnung', 'calendar_role_id' => 'Rolle']);
        $token = bin2hex(random_bytes(24));
        CalendarSubscription::query()->create($data + ['token_hash' => hash('sha256', $token)]);

        return redirect()->route('subscriptions.index')->with('subscription_url', route('subscriptions.feed', $token));
    }

    public function destroy(Request $request, CalendarSubscription $subscription): RedirectResponse
    {
        abort_unless($subscription->created_by_id === $request->user()?->getAuthIdentifier(), 404);
        $subscription->forceFill(['revoked_at' => now()])->save();

        return redirect()->route('subscriptions.index')->with('status', 'Abo beendet. Die Adresse funktioniert nicht mehr.');
    }

    /** Abruf durch das Kalenderprogramm, ohne Anmeldung: das Token bestimmt Abo und Organisation. */
    public function feed(string $token): HttpResponse
    {
        $subscription = CalendarSubscription::query()->acrossOrganizations()->where('token_hash', hash('sha256', $token))->whereNull('revoked_at')->first();
        // endet auch, wenn das Konto dahinter gesperrt oder gelöscht ist
        $active = $subscription !== null && User::query()->acrossOrganizations()->whereKey($subscription->created_by_id)->whereNull('disabled_at')->exists();
        if ($subscription === null || ! $active) {
            abort(404);
        }

        return Organization::run($subscription->organization_id, function () use ($subscription): HttpResponse {
            $today = CalendarReader::today();
            if ($subscription->last_used_on?->toDateString() !== $today) {
                CalendarSubscription::query()->whereKey($subscription->id)->toBase()->update(['last_used_on' => $today]);
            }
            $reader = app(CalendarReader::class);
            $items = $reader->items($reader->events(new CalendarFilter(roleId: $subscription->calendar_role_id)), Dates::addDays($today, -92), Dates::addDays($today, 550));

            return response(IcsExport::render($items, app(Settings::class)->string(PlannerSettings::SCHOOL_NAME)), 200, [
                'Content-Type' => 'text/calendar; charset=utf-8',
                'Cache-Control' => 'private, no-store',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        });
    }
}
