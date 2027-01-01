<?php

namespace App\Http\Controllers\Admin;

use App\Calendar\CalendarReader;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Access\AccountReferences;
use EduKSX\Core\Service\ServiceAccount;
use EduKSX\Core\Service\ServiceAccounts;
use EduKSX\Core\Service\ServiceAccountToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Servicekonten für andere Module (PLN-F-10): Rechte je Konto, Token erscheint nur einmal. */
class ServiceAccountController extends Controller
{
    public function __construct(private readonly ServiceAccounts $accounts) {}

    public function index(Request $request): Response
    {
        return Inertia::render('admin/service-accounts', [
            'accounts' => $this->accounts->visibleFor($this->user($request))->where('organization_id', Organization::id())->with('tokens')->orderBy('name')->get()->map(fn (ServiceAccount $a): array => [
                'id' => $a->id, 'name' => $a->name, 'purpose' => $a->purpose, 'active' => $a->status === 'active',
                // gleiche Regel wie die Systemprüfung «service_accounts» des Core
                'without_responsible' => $a->status === 'active' && ($a->responsible_user_id === null || AccountReferences::isForgotten($a->responsible_user_id)),
                'scopes' => $a->scopes,
                'tokens' => $a->tokens->whereNull('revoked_at')->map(fn (ServiceAccountToken $t): array => [
                    'id' => $t->id, 'name' => $t->name, 'prefix' => $t->prefix, 'expires_on' => CalendarReader::localDate($t->expires_at), 'expired' => $t->expires_at->isPast(), 'last_used_on' => CalendarReader::localDate($t->last_used_at),
                ])->values()->all(),
            ])->all(),
            'scopes' => ServiceAccounts::scopes(),
            'new_token' => $request->session()->get('new_token'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'purpose' => ['required', 'string', 'max:255'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['string', Rule::in(array_keys(ServiceAccounts::scopes()))],
        ], attributes: ['name' => 'Bezeichnung', 'purpose' => 'Zweck', 'scopes' => 'Rechte']);
        $this->accounts->create($this->user($request), $data['name'], $data['purpose'], array_values($data['scopes']), Organization::id());

        return redirect()->route('admin.service-accounts.index')->with('status', 'Servicekonto angelegt. Jetzt ein Token erstellen.');
    }

    public function status(Request $request, string $account): RedirectResponse
    {
        $data = $request->validate(['active' => ['required', 'boolean']]);
        $this->accounts->setStatus($this->user($request), $this->find($account), (bool) $data['active']);

        return redirect()->route('admin.service-accounts.index')->with('status', $data['active'] ? 'Servicekonto aktiviert.' : 'Servicekonto gesperrt.');
    }

    public function token(Request $request, string $account): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'days' => ['required', 'integer', 'between:1,365']], attributes: ['name' => 'Bezeichnung', 'days' => 'Gültigkeit']);
        $model = $this->find($account);
        $created = $this->accounts->createToken($this->user($request), $model, $data['name'], (int) $data['days']);

        return redirect()->route('admin.service-accounts.index')->with('new_token', ['account' => $model->name, 'value' => $created['plain']]);
    }

    public function revoke(Request $request, string $token): RedirectResponse
    {
        $model = ServiceAccountToken::query()->whereHas('account', fn ($q) => $q->where('organization_id', Organization::id()))->findOrFail($token);
        $this->accounts->revokeToken($this->user($request), $model);

        return redirect()->route('admin.service-accounts.index')->with('status', 'Token beendet.');
    }

    private function find(string $id): ServiceAccount
    {
        return ServiceAccount::query()->where('organization_id', Organization::id())->findOrFail($id);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
