<?php

namespace App\Http\Controllers;

use App\Actions\Users\GetRolePermissionMatrix;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Permisos" (parte 18.1 del plan de mejoras): qué puede hacer cada rol y
 * dónde se asigna el rol de cada persona.
 */
class RolePermissionController extends Controller
{
    public function index(GetRolePermissionMatrix $getMatrix): Response
    {
        return Inertia::render('RolePermissions/Index', [
            'roles' => GetRolePermissionMatrix::ROLES,
            'areas' => $getMatrix->handle(),
        ]);
    }
}
