<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Cambia el idioma del portal del usuario (parte 20 del plan de mejoras).
 */
class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in(array_keys(User::PORTAL_LOCALES))],
        ]);

        abort_unless($request->user()->usesPortal(), 403);

        $request->user()->forceFill(['locale' => $validated['locale']])->save();

        return back();
    }
}
