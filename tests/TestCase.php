<?php

namespace Tests;

use App\Auth\TwoFactor;
use App\Models\User;
use App\Support\DatabaseSchema;
use App\Support\Organization;
use EduKSX\Core\Service\ServiceAccounts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected const OTHER_ORGANIZATION = '01937a00-0000-7000-8000-000000000002';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Organization::set(null);
        parent::tearDown();
    }

    /**
     * In Tests laufen die Migrationen ohne das Ereignis der Konsole, das sonst das Schema anlegt.
     *
     * @return array<class-string, class-string>
     */
    protected function setUpTraits(): array
    {
        if (in_array(RefreshDatabase::class, class_uses_recursive(static::class), true)) {
            DatabaseSchema::ensure();
        }

        return parent::setUpTraits();
    }

    /** Angemeldet mit bestätigtem zweitem Faktor (erfundenes Konto). */
    protected function signIn(string $role = 'admin'): User
    {
        $user = User::factory()->role($role)->withTwoFactor()->create();
        $this->actingAs($user)->withSession([TwoFactor::SESSION_CONFIRMED => now()->getTimestamp()]);

        return $user;
    }

    /** @return array<string, string> Kopfzeilen mit dem Token eines Servicekontos */
    protected function serviceToken(string ...$scopes): array
    {
        $admin = User::factory()->role('admin')->create();
        $accounts = app(ServiceAccounts::class);
        $account = $accounts->create($admin, 'Testmodul', 'Test', array_values($scopes), Organization::id());

        return ['Authorization' => 'Bearer '.$accounts->createToken($admin, $account, 'Test', 30)['plain']];
    }
}
