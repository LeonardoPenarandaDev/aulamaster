<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Uso de la plataforma (parte 18.4 del plan de mejoras): cuántos
 * estudiantes la usan, cuántos dejaron de entrar y cuántos nunca han
 * ingresado, con el último inicio de sesión de cada uno.
 */
class PlatformUsageController extends Controller
{
    /**
     * Días sin entrar a partir de los cuales el estudiante cuenta como
     * inactivo en la plataforma.
     */
    public const INACTIVE_AFTER_DAYS = 30;

    /**
     * @var array<string, string>
     */
    public const USAGE = [
        'activo' => 'Activos en la plataforma',
        'inactivo' => 'Sin entrar hace más de '.self::INACTIVE_AFTER_DAYS.' días',
        'nunca' => 'Nunca han ingresado',
        'sin_cuenta' => 'Sin acceso a la plataforma',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'usage' => ['nullable', Rule::in(array_keys(self::USAGE))],
            'status' => ['nullable', Rule::in(['activo', 'inactivo'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? 'activo';

        $students = Student::query()
            ->where('status', $status)
            ->leftJoin('users', 'users.id', '=', 'students.user_id')
            ->select(['students.id', 'students.code', 'students.name', 'students.status', 'users.id as account_id', 'users.last_login_at', 'users.is_active']);

        $counts = collect(array_keys(self::USAGE))
            ->mapWithKeys(fn (string $usage) => [$usage => $this->whereUsage(clone $students, $usage)->count()]);

        $rows = $this->whereUsage($students, $filters['usage'] ?? null)
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->where('students.name', 'like', "%{$search}%")
                ->orWhere('students.code', 'like', "%{$search}%")))
            ->orderByRaw('users.last_login_at is null')
            ->orderByDesc('users.last_login_at')
            ->orderBy('students.name')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (Student $student) => [
                'id' => $student->id,
                'code' => $student->code,
                'name' => $student->name,
                'has_account' => $student->account_id !== null,
                'account_active' => (bool) $student->is_active,
                'last_login_at' => $student->last_login_at ? Carbon::parse($student->last_login_at)->format('Y-m-d H:i') : null,
                'days_since_login' => $student->last_login_at ? (int) Carbon::parse($student->last_login_at)->diffInDays(now()) : null,
            ]);

        return Inertia::render('PlatformUsage/Index', [
            'students' => $rows,
            'counts' => $counts,
            'usageLabels' => self::USAGE,
            'filters' => ['usage' => $filters['usage'] ?? '', 'status' => $status, 'search' => $filters['search'] ?? ''],
        ]);
    }

    private function whereUsage(Builder $query, ?string $usage): Builder
    {
        $since = now()->subDays(self::INACTIVE_AFTER_DAYS);

        return match ($usage) {
            'activo' => $query->where('users.last_login_at', '>=', $since),
            'inactivo' => $query->where('users.last_login_at', '<', $since),
            'nunca' => $query->whereNotNull('users.id')->whereNull('users.last_login_at'),
            'sin_cuenta' => $query->whereNull('users.id'),
            default => $query,
        };
    }
}
