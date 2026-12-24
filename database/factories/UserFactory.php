<?php

namespace Database\Factories;

use App\Models\User;
use EduKSX\Core\Auth\Totp;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public const PASSWORD = 'ein-langes-Testpasswort-42';

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => 'Testperson '.fake()->unique()->numberBetween(1, 99999), 'email' => fake()->unique()->userName().'@schule.example', 'password' => self::PASSWORD, 'role' => 'reader'];
    }

    public function role(string $role): static
    {
        return $this->state(['role' => $role]);
    }

    public function withTwoFactor(): static
    {
        return $this->afterMaking(fn (User $user) => $user->forceFill(['two_factor_secret' => Totp::secret(), 'two_factor_confirmed_at' => now()]));
    }
}
