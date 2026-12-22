<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Level;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Códigos de nivel del formato de programación (parte 21 del plan de
 * mejoras): E1, E1B, E1C, E1K, E1V…, A, AV.
 */
class AssignLevelCodesTest extends TestCase
{
    use RefreshDatabase;

    public function test_levels_get_the_programming_code_from_their_name_course_and_intensity(): void
    {
        $english = Course::factory()->create(['name' => 'Inglés', 'program' => 'joven_adulto']);
        $kids = Course::factory()->create(['name' => 'Kids', 'program' => 'kids']);
        $online = Course::factory()->create(['name' => 'Inglés Virtual', 'program' => 'online']);

        $levels = [
            'E1' => Level::factory()->create(['course_id' => $english->id, 'name' => 'Elementary 1 Standard', 'code' => 'NIV-001']),
            'E1B' => Level::factory()->create(['course_id' => $english->id, 'name' => 'Elementary 1 Semi-Intensivo', 'code' => 'NIV-002']),
            'E1C' => Level::factory()->create(['course_id' => $english->id, 'name' => 'Elementary 1 Intensivo', 'code' => 'NIV-003']),
            'I2' => Level::factory()->create(['course_id' => $english->id, 'name' => 'Intermedio 2', 'code' => 'NIV-004']),
            'A' => Level::factory()->create(['course_id' => $english->id, 'name' => 'Advanced', 'code' => 'NIV-005']),
            'E1K' => Level::factory()->create(['course_id' => $kids->id, 'name' => 'Elementary 1', 'code' => 'NIV-006']),
            'AV' => Level::factory()->create(['course_id' => $online->id, 'name' => 'Advanced', 'code' => 'NIV-007']),
        ];
        $unknown = Level::factory()->create(['course_id' => $english->id, 'name' => 'Conversation Club', 'code' => 'CLUB']);
        $duplicateA = Level::factory()->create(['course_id' => $english->id, 'name' => 'Elementary 2', 'code' => 'NIV-008']);
        $duplicateB = Level::factory()->create(['course_id' => $english->id, 'name' => 'Elementary 2 Standard', 'code' => 'NIV-009']);

        $this->artisan('levels:assign-codes')
            ->expectsConfirmation('¿Guardar 7 código(s) nuevo(s)?', 'yes')
            ->expectsOutputToContain('Se asignaron 7 código(s).')
            ->assertSuccessful();

        foreach ($levels as $code => $level) {
            $this->assertSame($code, $level->fresh()->code, $level->name);
        }

        $this->assertSame('CLUB', $unknown->fresh()->code);
        $this->assertSame('NIV-008', $duplicateA->fresh()->code);
        $this->assertSame('NIV-009', $duplicateB->fresh()->code);
    }

    public function test_nothing_is_saved_without_confirmation(): void
    {
        $level = Level::factory()->create(['name' => 'Elementary 1', 'code' => 'NIV-001']);

        $this->artisan('levels:assign-codes')
            ->expectsConfirmation('¿Guardar 1 código(s) nuevo(s)?', 'no')
            ->assertSuccessful();

        $this->assertSame('NIV-001', $level->fresh()->code);
    }
}
