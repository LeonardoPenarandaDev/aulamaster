<?php

namespace Database\Factories;

use App\Models\AbsenceCallTask;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AbsenceCallTask>
 */
class AbsenceCallTaskFactory extends Factory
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
            'notices_count' => 2,
            'status' => 'pendiente',
        ];
    }
}
