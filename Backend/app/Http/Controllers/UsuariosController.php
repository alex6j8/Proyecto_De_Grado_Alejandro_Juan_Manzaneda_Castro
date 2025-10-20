<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\CredencialesEmpleado;
use Illuminate\Support\Facades\DB;

class UsuariosController
{
    /**
     * GET /api/usuarios
     * Filtros opcionales:
     * - estado=1|0 (por defecto: 1 solo activos)
     * - q (busca por nombre_usuario o email)
     */
    public function index(Request $request)
    {
        $q = Usuario::query();

        // Por defecto, solo activos
        $estado = $request->has('estado') ? (int) $request->get('estado') : 1;
        $q->where('estado', $estado);

        if ($search = trim((string) $request->get('q', ''))) {
            $q->where(function ($qq) use ($search) {
                $qq->where('nombre_usuario', 'like', "%{$search}%")
                   ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return response()->json($q->orderBy('usuario_id', 'desc')->get());
    }
     public function indexinactivos(Request $request)
    {
        $q = Usuario::query();

        // Por defecto, solo activos
        $estado = $request->has('estado') ? (int) $request->get('estado') : 0;
        $q->where('estado', $estado);

        if ($search = trim((string) $request->get('q', ''))) {
            $q->where(function ($qq) use ($search) {
                $qq->where('nombre_usuario', 'like', "%{$search}%")
                   ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return response()->json($q->orderBy('usuario_id', 'desc')->get());
    }


    /**
     * GET /api/usuarios/{id}
     */
    public function show($id)
    {
        $usuario = Usuario::find($id);
        if (!$usuario) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }
        return response()->json($usuario);
    }

    /**
     * POST /api/usuarios
     * Crea usuario con contraseña temporal y envía correo.
     */
   public function store(Request $request)
{
    $datos = $request->validate([
        'nombre_usuario' => 'required|string|max:100',
        'email'          => 'required|email|unique:usuarios,email',
        'rol'            => 'required|string|max:50',
        'estado'         => 'nullable|boolean',
    ]);

    $passwordTemporal = \Illuminate\Support\Str::random(12);

    // 1) Guardar PRIMERO (sin email)
    $usuario = \App\Models\Usuario::create([
        'nombre_usuario' => $datos['nombre_usuario'],
        'email'          => $datos['email'],
        'contraseña'     => \Illuminate\Support\Facades\Hash::make($passwordTemporal),
        'rol'            => $datos['rol'],
        'estado'         => $datos['estado'] ?? 1,
        'sesion'         => true,
        'creado_en'      => now(),
        'actualizado_en' => now(),
    ]);

    // 2) Intentar correo APARTE (no tumba la request si falla)
    try {
        \Illuminate\Support\Facades\Mail::to($usuario->email)
            ->send(new \App\Mail\CredencialesEmpleado(
                $usuario->nombre_usuario,
                $usuario->email,
                $passwordTemporal
            ));

        return response()->json([
            'message' => 'Usuario creado y correo enviado.',
            'usuario' => $usuario,
        ], 201);
    } catch (\Throwable $e) {
        \Log::error('Error enviando correo (store): '.$e->getMessage());
        return response()->json([
            'message' => 'Usuario creado. No se pudo enviar el correo (revisa SMTP).',
            'usuario' => $usuario,
        ], 201);
    }
}


    /**
     * PUT /api/usuarios/{id}
     * Editar SIN permitir modificar la contraseña.
     * Si el front manda "contraseña", la rechazamos con "prohibited".
     */
    public function update(Request $request, $id)
    {
        $usuario = Usuario::find($id);
        if (!$usuario) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }

        $datos = $request->validate([
            'nombre_usuario' => 'required|string|max:100',
            'email'          => 'required|email|unique:usuarios,email,'.$usuario->usuario_id.',usuario_id',
            'rol'            => 'required|string|max:50',
            'estado'         => 'required|boolean',
            'contraseña'     => 'prohibited', // <- no se permite cambiar aquí
        ]);

        $datos['actualizado_en'] = now();
        $usuario->update($datos);

        return response()->json([
            'message' => 'Usuario actualizado (sin cambiar contraseña).',
            'usuario' => $usuario,
        ]);
    }

    /**
     * DELETE /api/usuarios/{id}
     * Eliminado lógico: estado=false, revoca tokens, marca sesion=false.
     */
   public function destroy($id)
{
    $usuario = \App\Models\Usuario::find($id);
    if (!$usuario) {
        return response()->json(['message' => 'Usuario no encontrado'], 404);
    }

    if (!$usuario->estado) {
        return response()->json(['message' => 'El usuario ya estaba inactivo.'], 200);
    }

    $usuario->update([
        'estado'         => false,
        'sesion'         => false,
        'actualizado_en' => now(),
    ]);

    // Revocar tokens solo si la tabla existe (evita 500)
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('personal_access_tokens')) {
            $usuario->tokens()->delete();
        }
    } catch (\Throwable $e) {
        \Log::warning('No se pudieron revocar tokens del usuario '.$usuario->usuario_id.': '.$e->getMessage());
    }

    return response()->json(['message' => 'Usuario desactivado (eliminado lógico).']);
}


    /**
     * POST /api/usuarios/{id}/reset-password
     * “Restaurar contraseña”: genera temporal, setea sesion=true y envía email.
     */
   public function resetPassword($id)
{
    $usuario = \App\Models\Usuario::find($id);
    if (!$usuario) {
        return response()->json(['message' => 'Usuario no encontrado'], 404);
    }
    if (!$usuario->estado) {
        return response()->json(['message' => 'No se puede restaurar contraseña de un usuario inactivo.'], 422);
    }

    $passwordTemporal = \Illuminate\Support\Str::random(12);

    // 1) Actualiza primero
    $usuario->update([
        'contraseña'     => \Illuminate\Support\Facades\Hash::make($passwordTemporal),
        'sesion'         => true,
        'actualizado_en' => now(),
    ]);

    // 2) Email aparte
    try {
        \Illuminate\Support\Facades\Mail::to($usuario->email)
            ->send(new \App\Mail\CredencialesEmpleado(
                $usuario->nombre_usuario,
                $usuario->email,
                $passwordTemporal
            ));

        return response()->json(['message' => 'Contraseña restaurada y correo enviado.'], 200);
    } catch (\Throwable $e) {
        \Log::error('Error enviando correo (reset): '.$e->getMessage());
        return response()->json([
            'message' => 'Contraseña restaurada. No se pudo enviar el correo (revisa SMTP).'
        ], 200);
    }
}

}
