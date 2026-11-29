<?php

namespace Database\Factories;

use App\Models\BusinessProject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test data only. "Sample Cafe, Testpur" is deliberately fictional.
 *
 * @extends Factory<BusinessProject>
 */
class BusinessProjectFactory extends Factory
{
    protected $model = BusinessProject::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'name' => 'Sample Cafe', 'theme_style' => 'classic', 'palette' => 'ember'];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (BusinessProject $p) => $p->profile()->create(['city' => 'Testpur', 'category' => 'restaurant']));
    }
}
