<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\ServiceAccountController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasskeyController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\SchoolYearController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

// Öffentliche Seiten der Fusszeile (KONZEPT-MODULVORLAGE), ohne Anmeldung und ohne Angaben zur Schule
Route::get('hilfe', [InfoController::class, 'page'])->defaults('page', 'hilfe')->name('info.help');
Route::get('datenschutz', [InfoController::class, 'page'])->defaults('page', 'datenschutz')->name('info.privacy');
Route::get('barrierefreiheit', [InfoController::class, 'page'])->defaults('page', 'barrierefreiheit')->name('info.accessibility');
Route::get('ki-hinweise', [InfoController::class, 'page'])->defaults('page', 'ki-hinweise')->name('info.ai');
Route::get('entwickler', [InfoController::class, 'page'])->defaults('page', 'entwickler')->name('info.developers');
Route::get('rechtliches', [InfoController::class, 'page'])->defaults('page', 'rechtliches')->name('info.legal');
Route::get('impressum', [InfoController::class, 'imprint'])->name('info.imprint');
Route::get('versionen', [InfoController::class, 'versions'])->name('info.versions');
Route::get('lizenzen', [InfoController::class, 'licenses'])->name('info.licenses');
Route::get('api/docs', [InfoController::class, 'api'])->name('info.api');
Route::get('openapi/planner-v1.json', [InfoController::class, 'openapi'])->name('info.openapi');
// Hinweis «Neue Version verfügbar» (EduKSX-UI) fragt alle 5 Minuten; darum ohne Sitzung.
Route::get('version.json', [InfoController::class, 'version'])->withoutMiddleware('web')->name('info.version');
Route::get('sitemap', [InfoController::class, 'sitemap'])->name('info.sitemap');

// Abruf eines Kalender-Abos durch das Kalenderprogramm
Route::get('ical/{token}.ics', [SubscriptionController::class, 'feed'])->where('token', '[0-9a-f]{48}')->middleware('throttle:subscription')->withoutMiddleware('web')->name('subscriptions.feed');

Route::middleware('guest')->group(function (): void {
    Route::get('anmelden', [LoginController::class, 'create'])->name('login');
    Route::post('anmelden', [LoginController::class, 'store'])->name('login.store');
    // block(): zwei gleichzeitige Anfragen dürfen nicht dieselbe Aufgabe lesen
    Route::middleware('throttle:passkey')->group(function (): void {
        Route::post('anmelden/passkey/optionen', [PasskeyController::class, 'loginOptions'])->block()->name('passkey.options');
        Route::post('anmelden/passkey', [PasskeyController::class, 'login'])->block()->name('passkey.login');
    });
    Route::get('anmelden/code', [TwoFactorController::class, 'challenge'])->name('login.code');
    Route::post('anmelden/code', [TwoFactorController::class, 'verify'])->name('login.verify');
    Route::post('anmelden/abbrechen', [TwoFactorController::class, 'cancel'])->name('login.cancel');
    Route::get('anmelden/einrichten', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('anmelden/einrichten', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
});

Route::middleware(['auth', 'two-factor'])->group(function (): void {
    Route::post('abmelden', [LoginController::class, 'destroy'])->name('logout');
    Route::get('konto', [AccountController::class, 'show'])->name('account.show');
    Route::put('konto/passwort', [AccountController::class, 'update'])->name('account.password');
    Route::post('konto/passkeys/optionen', [PasskeyController::class, 'options'])->middleware('throttle:passkey')->block()->name('passkeys.options');
    Route::post('konto/passkeys', [PasskeyController::class, 'store'])->middleware('throttle:passkey')->block()->name('passkeys.store');
    Route::delete('konto/passkeys/{passkey}', [PasskeyController::class, 'destroy'])->whereUuid('passkey')->name('passkeys.destroy');
    Route::get('konto/codes', [TwoFactorController::class, 'codes'])->name('account.codes');

    Route::middleware('can:calendar.read')->group(function (): void {
        Route::get('/', [CalendarController::class, 'home'])->name('home');
        Route::get('kalender', [CalendarController::class, 'index'])->name('calendar.index');
        Route::get('kalender/export', [CalendarController::class, 'export'])->name('calendar.export');
        Route::get('termine/{event}', [EventController::class, 'show'])->whereUuid('event')->name('events.show');
        Route::get('schuljahre', [SchoolYearController::class, 'index'])->name('school-years.index');
        Route::get('schuljahre/{schoolYear}', [SchoolYearController::class, 'show'])->whereUuid('schoolYear')->name('school-years.show');
        Route::get('abos', [SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('abos', [SubscriptionController::class, 'store'])->name('subscriptions.store');
        Route::delete('abos/{subscription}', [SubscriptionController::class, 'destroy'])->whereUuid('subscription')->name('subscriptions.destroy');
    });
    Route::post('termine/{event}/erledigt', [EventController::class, 'complete'])->whereUuid('event')->middleware('can:completions.write')->name('events.complete');
    Route::middleware('can:calendar.write')->whereUuid('event')->group(function (): void {
        Route::get('termine/neu', [EventController::class, 'create'])->name('events.create');
        Route::post('termine', [EventController::class, 'store'])->name('events.store');
        Route::post('termine/vorschau', [EventController::class, 'preview'])->name('events.preview');
        Route::get('termine/papierkorb', [EventController::class, 'trash'])->name('events.trash');
        Route::post('termine/{event}/wiederherstellen', [EventController::class, 'restore'])->name('events.restore');
        Route::get('termine/{event}/bearbeiten', [EventController::class, 'edit'])->name('events.edit');
        Route::put('termine/{event}', [EventController::class, 'update'])->name('events.update');
        Route::delete('termine/{event}', [EventController::class, 'destroy'])->name('events.destroy');
    });
    Route::middleware('can:school_years.write')->whereUuid('schoolYear')->group(function (): void {
        Route::get('schuljahre/neu', [SchoolYearController::class, 'create'])->name('school-years.create');
        Route::post('schuljahre', [SchoolYearController::class, 'store'])->name('school-years.store');
        Route::get('schuljahre/{schoolYear}/bearbeiten', [SchoolYearController::class, 'edit'])->name('school-years.edit');
        Route::put('schuljahre/{schoolYear}', [SchoolYearController::class, 'update'])->name('school-years.update');
        Route::delete('schuljahre/{schoolYear}', [SchoolYearController::class, 'destroy'])->name('school-years.destroy');
    });

    Route::prefix('admin')->middleware('can:administration.access')->name('admin.')->group(function (): void {
        Route::redirect('/', '/admin/kataloge')->name('index');
        Route::middleware('can:catalogs.admin')->group(function (): void {
            Route::get('kataloge/{catalog?}', [CatalogController::class, 'index'])->name('catalogs.index');
            Route::post('kataloge/{catalog}', [CatalogController::class, 'store'])->name('catalogs.store');
            Route::put('kataloge/{catalog}/{id}', [CatalogController::class, 'update'])->whereUuid('id')->name('catalogs.update');
            Route::delete('kataloge/{catalog}/{id}', [CatalogController::class, 'destroy'])->whereUuid('id')->name('catalogs.destroy');
        });
        Route::middleware('can:users.manage')->group(function (): void {
            Route::get('benutzer', [UserController::class, 'index'])->name('users.index');
            Route::post('benutzer', [UserController::class, 'store'])->name('users.store');
            Route::put('benutzer/{user}', [UserController::class, 'update'])->whereUuid('user')->name('users.update');
            Route::post('benutzer/{user}/zuruecksetzen', [UserController::class, 'reset'])->whereUuid('user')->name('users.reset');
            Route::delete('benutzer/{user}', [UserController::class, 'destroy'])->whereUuid('user')->name('users.destroy');
            Route::post('benutzer/{user}/wiederherstellen', [UserController::class, 'restore'])->whereUuid('user')->name('users.restore');
            Route::delete('benutzer/{user}/endgueltig', [UserController::class, 'erase'])->whereUuid('user')->name('users.erase');
        });
        Route::middleware('can:service_accounts.manage')->group(function (): void {
            Route::get('servicekonten', [ServiceAccountController::class, 'index'])->name('service-accounts.index');
            Route::post('servicekonten', [ServiceAccountController::class, 'store'])->name('service-accounts.store');
            Route::put('servicekonten/{account}', [ServiceAccountController::class, 'status'])->whereUuid('account')->name('service-accounts.status');
            Route::post('servicekonten/{account}/tokens', [ServiceAccountController::class, 'token'])->whereUuid('account')->name('service-accounts.token');
            Route::delete('servicekonten/tokens/{token}', [ServiceAccountController::class, 'revoke'])->whereUuid('token')->name('service-accounts.revoke');
        });
        Route::middleware('can:settings.write')->group(function (): void {
            Route::get('einstellungen', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('einstellungen', [SettingsController::class, 'update'])->name('settings.update');
        });
    });
});

Route::fallback(fn () => abort(404));
