<?php

namespace Database\Factories;

use App\Models\ClassPlan;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassPlan>
 */
class ClassPlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teacher_id' => Teacher::factory(),
            'date' => now()->toDateString(),
            'title' => fake()->sentence(3),
            'objectives' => fake()->sentence(),
        ];
    }
}
