<?php

namespace Database\Factories;

use App\Models\DocumentRequest;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentRequest>
 */
class DocumentRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'student_id' => fn (array $attributes) => Enrollment::find($attributes['enrollment_id'])->student_id,
            'type' => 'constancia',
            'status' => 'solicitado',
        ];
    }

    public function certificate(): static
    {
        return $this->state(fn () => ['type' => 'certificado']);
    }

    public function validated(): static
    {
        return $this->state(fn () => ['status' => 'validado', 'reviewed_at' => now()]);
    }
}
