<?php

namespace Database\Factories;

use App\Models\Game;
use Illuminate\Database\Eloquent\Factories\Factory;

class GameFactory extends Factory
{
    protected $model = Game::class;
    
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->slug(2),
            'display_name' => $this->faker->words(3, true),
            'description' => $this->faker->sentence(),
            'total_levels' => $this->faker->numberBetween(5, 20),
        ];
    }
}
