<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentObservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentObservation>
 */
class StudentObservationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'user_id' => User::factory(),
            'area' => fake()->randomElement(array_keys(StudentObservation::AREAS)),
            'body' => fake()->sentence(),
        ];
    }
}
