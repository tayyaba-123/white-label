<?php

namespace Database\Factories;

use App\Enums\CentralRole;
use App\Models\CentralAdmin;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CentralAdmin>
 */
class CentralAdminFactory extends Factory
{
    protected $model = CentralAdmin::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => CentralRole::Support,
            'remember_token' => Str::random(10),
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => ['role' => CentralRole::SuperAdmin]);
    }

    public function support(): static
    {
        return $this->state(fn () => ['role' => CentralRole::Support]);
    }
}
