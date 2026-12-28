<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PlannerSettings;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class SettingsController extends Controller
{
    public function __construct(private readonly Settings $settings) {}

    public function edit(): Response
    {
        return Inertia::render('admin/settings', [
            'settings' => array_map(function (string $key): array {
                $definition = $this->settings->definition($key);

                return [
                    'key' => $key, 'type' => $definition->type, 'label' => $definition->label, 'hint' => $definition->hint, 'group' => $definition->group,
                    'min' => $definition->min, 'max' => $definition->max, 'unit' => $definition->unit, 'value' => $this->settings->get($key), 'locked' => $this->settings->locked($key) !== null,
                ];
            }, array_values(PlannerSettings::EDITABLE)),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $values = array_intersect_key((array) $request->input('values'), array_flip(PlannerSettings::EDITABLE));
        $values = array_filter($values, fn (string $key): bool => $this->settings->locked($key) === null, ARRAY_FILTER_USE_KEY);
        foreach ($values as $key => $value) {
            try {
                $this->settings->definition($key)->validate(is_array($value) ? '' : $value);
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages(["values.{$key}" => $e->getMessage()]);
            }
        }
        $this->settings->set($values, (string) $request->user()?->getAuthIdentifier());

        return redirect()->route('admin.settings.edit')->with('status', 'Einstellungen gespeichert.');
    }
}
