<?php

namespace App\Actions\Users;

use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

/**
 * Qué puede hacer cada rol (parte 18.1 del plan de mejoras). Se calcula a
 * partir de las rutas, así que la pantalla siempre refleja los permisos
 * reales: "consulta" si el rol solo puede ver la sección y "completo" si
 * también puede crear, modificar o eliminar.
 */
class GetRolePermissionMatrix
{
    /**
     * Roles en el orden en que se muestran.
     *
     * @var array<string, string>
     */
    public const ROLES = [
        'admin' => 'Administrador',
        'coordinador' => 'Coordinador',
        'cajero' => 'Cajero',
        'secretaria' => 'Secretaria',
        'profesor' => 'Teacher',
        'estudiante' => 'Estudiante',
        'titular' => 'Titular',
    ];

    /**
     * Secciones de la plataforma por área, según el prefijo del nombre de
     * sus rutas. Las rutas que no están aquí (perfil, notificaciones, inicio
     * de sesión…) son de todos los usuarios.
     *
     * @var array<string, array<string, list<string>>>
     */
    public const MODULES = [
        'Académico' => [
            'Calendario de clases' => ['calendar'],
            'Clases y horarios' => ['class-sessions', 'class-schedules', 'programming'],
            'Cursos, niveles y temas' => ['courses', 'levels', 'level-topics'],
            'Aulas' => ['classrooms'],
            'Material de clase' => ['class-materials'],
            'Seguimiento académico' => ['academic-tracking'],
            'Planeación de clases' => ['class-plans'],
            'Documentos académicos' => ['teacher-documents'],
        ],
        'Personas' => [
            'Estudiantes' => ['students'],
            'Profesores' => ['teachers'],
            'Matrículas' => ['enrollments'],
            'Firma de contratos' => ['contract-signatures'],
            'Observaciones por área' => ['student-observations'],
            'Acceso de titulares' => ['students.account-holders'],
            'Mensajes' => ['announcements'],
        ],
        'Seguimiento' => [
            'Asistencias' => ['attendance', 'attendance-corrections'],
            'Llamadas por inasistencia' => ['absence-call-tasks'],
            'Evaluaciones y resultados' => ['evaluations', 'evaluation-results'],
            'Recuperaciones' => ['recovery', 'recovery-settings'],
        ],
        'Finanzas' => [
            'Pagos' => ['payments'],
            'Cartera en mora' => ['collections'],
            'Dashboard de cartera' => ['portfolio'],
            'Constancias y certificados' => ['document-requests'],
            'Promociones y referidos' => ['promotions', 'referrals'],
            'Reportes' => ['reports'],
        ],
        'Sistema' => [
            'Usuarios del personal' => ['staff-users'],
            'Restablecer contraseñas' => ['password-resets'],
            'Permisos' => ['role-permissions'],
            'Uso de la plataforma' => ['platform-usage'],
            'Plantillas de contrato' => ['contract-templates'],
            'Checklist del alumno' => ['checklist-items'],
            'Auditoría' => ['audit-logs'],
            'Apariencia y configuración' => ['appearance', 'institution-settings'],
        ],
        'Portal del estudiante' => [
            'Horarios y reservas' => ['student-schedule', 'class-bookings'],
            'Material' => ['student-materials'],
            'Mis temas' => ['student-topics'],
            'Contratos, documentos y certificados' => ['student-contracts', 'student-documents', 'student-certificates'],
            'Estado de cuenta' => ['student-account'],
        ],
        'Portal del titular' => [
            'Cartera e informe académico de sus estudiantes' => ['holder-students'],
        ],
    ];

    public function __construct(protected Router $router) {}

    /**
     * @return list<array{area: string, modules: list<array{label: string, access: array<string, 'completo'|'consulta'|null>}>}>
     */
    public function handle(): array
    {
        $access = $this->accessByPrefix();

        return collect(self::MODULES)
            ->map(fn (array $modules, string $area) => [
                'area' => $area,
                'modules' => collect($modules)
                    ->map(fn (array $prefixes, string $label) => [
                        'label' => $label,
                        'access' => collect(self::ROLES)
                            ->mapWithKeys(fn (string $roleLabel, string $role) => [$role => $this->combine($prefixes, $access, $role)])
                            ->all(),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, array<string, 'completo'|'consulta'>>
     */
    private function accessByPrefix(): array
    {
        $access = [];

        /** @var Route $route */
        foreach ($this->router->getRoutes() as $route) {
            $name = $route->getName();
            $roles = $this->rolesOf($route);

            if (! $name || $roles === []) {
                continue;
            }

            // Se registra con el primer segmento del nombre ("students") y con
            // los dos primeros ("students.account-holders"), para las secciones
            // que viven dentro de otra.
            $segments = explode('.', $name);
            $prefixes = array_unique([$segments[0], implode('.', array_slice($segments, 0, 2))]);
            $level = array_diff($route->methods(), ['GET', 'HEAD']) === [] ? 'consulta' : 'completo';

            foreach ($prefixes as $prefix) {
                foreach ($roles as $role) {
                    if (($access[$prefix][$role] ?? null) !== 'completo') {
                        $access[$prefix][$role] = $level;
                    }
                }
            }
        }

        return $access;
    }

    /**
     * @return list<string>
     */
    private function rolesOf(Route $route): array
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && preg_match('/(?:^role|RoleMiddleware):(.+)$/', $middleware, $matches)) {
                return explode('|', $matches[1]);
            }
        }

        return [];
    }

    /**
     * @param  list<string>  $prefixes
     * @param  array<string, array<string, string>>  $access
     * @return 'completo'|'consulta'|null
     */
    private function combine(array $prefixes, array $access, string $role): ?string
    {
        $levels = collect($prefixes)->map(fn (string $prefix) => $access[$prefix][$role] ?? null)->filter();

        if ($levels->contains('completo')) {
            return 'completo';
        }

        return $levels->isEmpty() ? null : 'consulta';
    }
}
