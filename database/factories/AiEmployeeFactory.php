<?php

namespace Database\Factories;

use App\Models\AiEmployee;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AiEmployee>
 */
class AiEmployeeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->jobTitle();

        return [
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 999),
            'name' => fake()->firstName(),
            'title' => $title,
            'avatar' => 'bot',
            'system_prompt' => 'You are an autonomous AI specialist working in Kantor AI.',
            'checklist_json' => ['Follow BLUEPRINT.md standards', 'Produce verifiable artifacts'],
            'sort_order' => 1,
            'is_active' => true,
            'floor' => 1,
        ];
    }
}
