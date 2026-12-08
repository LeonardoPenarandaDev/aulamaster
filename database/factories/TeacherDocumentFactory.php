<?php

namespace Database\Factories;

use App\Models\TeacherDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeacherDocument>
 */
class TeacherDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uploaded_by_id' => User::factory(),
            'title' => fake()->sentence(3),
            'file_path' => 'teacher-documents/'.fake()->uuid().'.pdf',
            'file_name' => 'documento.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
        ];
    }
}
