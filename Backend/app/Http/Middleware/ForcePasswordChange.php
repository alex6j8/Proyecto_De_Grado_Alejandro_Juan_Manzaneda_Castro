<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ForcePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // Si no hay usuario (no autenticado), sigue el flujo normal
        if (!$user) return $next($request);

        // Si el usuario DEBE cambiar la contraseña, bloquea TODO excepto:
        // - ver su info
        // - cambiar contraseña
        // - cerrar sesión
        // Ajusta a tus nombres de ruta si difieren
        if ($user->sesion === true
            && !$request->routeIs('auth.user', 'auth.change-password', 'auth.logout')) {
            // 428 Precondition Required es perfecto para este caso
            return response()->json([
                'message' => 'Debes cambiar tu contraseña antes de continuar.',
                'code'    => 'password_change_required',
            ], 428);
        }

        return $next($request);
    }
}
