<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return ['name' => fake()->name(), 'email' => fake()->unique()->safeEmail(), 'password' => 'rahasia-123', 'roles' => ['kontributor'], 'work_days' => [1, 2, 3, 4, 5], 'start_date' => '2026-01-01', 'active' => true];
    }
}
