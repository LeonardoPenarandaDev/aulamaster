<?php

namespace Database\Factories;

use App\Models\AbsenceNotice;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AbsenceNotice>
 */
class AbsenceNoticeFactory extends Factory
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
            'week_start' => now()->subWeek()->startOfWeek()->toDateString(),
            'absences_count' => 2,
            'recipients' => [],
        ];
    }
}
