<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;

class AuthController
{
    /**
     * POST /api/auth/login
     * Body: { email, contraseña }
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'      => 'required|email',
            'contraseña' => 'required|string',
        ]);

        $usuario = Usuario::where('email', $request->input('email'))->first();

        // Estado + password
        if (
            !$usuario ||
            !$usuario->estado ||
            !Hash::check($request->input('contraseña'), $usuario->contraseña)
        ) {
            return response()->json(['message' => 'Credenciales incorrectas'], 401);
        }

        // Token (Sanctum)
        $token = $usuario->createToken('token-sistema')->plainTextToken;

        return response()->json([
            'usuario' => [
                'usuario_id'     => $usuario->usuario_id,
                'nombre_usuario' => $usuario->nombre_usuario,
                'email'          => $usuario->email,
                'rol'            => $usuario->rol,
                'estado'         => (bool) $usuario->estado,
                'sesion'         => (bool) $usuario->sesion, // “primer inicio”
            ],
            'token' => $token,
        ]);
    }

    /**
     * DELETE /api/auth/logout
     * Header: Authorization: Bearer {token}
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Sesión cerrada']);
    }

    /**
     * GET /api/auth/user
     * Header: Authorization: Bearer {token}
     */
    public function user(Request $request)
    {
        $u = $request->user();

        return response()->json([
            'usuario_id'     => $u->usuario_id,
            'nombre_usuario' => $u->nombre_usuario,
            'email'          => $u->email,
            'rol'            => $u->rol,
            'estado'         => (bool) $u->estado,
            'sesion'         => (bool) $u->sesion,
        ]);
    }

    /**
     * PUT /api/auth/change-password
     * Header: Authorization: Bearer {token}
     * Body:
     *  - contraseña_actual
     *  - nueva_contraseña
     *  - nueva_contraseña_confirmation
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'contraseña_actual'    => 'required|string',
            'nueva_contraseña'     => 'required|string|min:6|confirmed',
        ]);

        /** @var \App\Models\Usuario $u */
        $u = $request->user();

        if (!Hash::check($request->input('contraseña_actual'), $u->contraseña)) {
            return response()->json(['message' => 'La contraseña actual no es correcta'], 422);
        }

        $u->update([
            'contraseña'     => Hash::make($request->input('nueva_contraseña')),
            'sesion'         => false, // apaga flag “primer inicio”
            'actualizado_en' => now(),
        ]);

        // (Opcional) Revocar otros tokens menos el actual
        try {
            $u->tokens()
              ->where('id', '!=', $request->user()->currentAccessToken()->id)
              ->delete();
        } catch (\Throwable $e) {}

        return response()->json(['message' => 'Contraseña actualizada.']);
    }

    public function changePasswordFirst(Request $request)
{
    $request->validate([
        'nueva_contraseña' => 'required|string|min:6|confirmed',
    ]);

    /** @var \App\Models\Usuario $u */
    $u = $request->user();

    // Si quieres forzar que solo se permita cuando efectivamente sea "primer inicio":
    if (!$u->sesion) {
        return response()->json([
            'message' => 'La cuenta no requiere cambio de contraseña en primer inicio.'
        ], 409);
    }

    $u->update([
        'contraseña'     => Hash::make($request->input('nueva_contraseña')),
        'sesion'         => false,     // desactiva el flag de primer inicio
        'actualizado_en' => now(),
    ]);

    // (Opcional) Revocar otros tokens, manteniendo el actual
    try {
        $currentId = $request->user()->currentAccessToken()->id ?? null;
        $u->tokens()->when($currentId, fn($q) => $q->where('id', '!=', $currentId))->delete();
    } catch (\Throwable $e) {}

    return response()->json([
        'message' => 'Contraseña actualizada. Puedes continuar.'
    ]);
}
    /* ============================================================
     * NUEVOS ENDPOINTS: Buscador por email y cambio de contraseña
     * por email (útil para administración).
     * ============================================================
     */

    /**
     * GET /api/auth/usuario/by-email?email=alguien@dominio.com
     * Devuelve UNA sola fila (sin datos sensibles) para editar contraseña.
     * Proteger con middleware 'auth:sanctum' en rutas si corresponde.
     */
    public function findByEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $u = Usuario::where('email', $request->query('email'))->first();

        if (!$u) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }

        return response()->json([
            'usuario' => [
                'usuario_id'     => $u->usuario_id,
                'nombre_usuario' => $u->nombre_usuario,
                'email'          => $u->email,
                'rol'            => $u->rol,
                'estado'         => (bool) $u->estado,
                'sesion'         => (bool) $u->sesion,
            ],
        ]);
    }

    /**
     * PUT /api/auth/usuario/password-by-email
     * Body:
     *  - email
     *  - nueva_contraseña
     *  - nueva_contraseña_confirmation
     *
     * Nota: este endpoint está pensado para que un administrador
     * pueda resetear/editar la contraseña de un usuario sin conocer
     * la contraseña actual. Asegúrate de proteger la ruta con
     * 'auth:sanctum' y tu política de autorización.
     */
    public function updatePasswordByEmail(Request $request)
    {
        $request->validate([
            'email'              => 'required|email',
            'nueva_contraseña'   => 'required|string|min:6|confirmed',
        ]);

        $u = Usuario::where('email', $request->input('email'))->first();

        if (!$u) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }

        $u->update([
            'contraseña'     => Hash::make($request->input('nueva_contraseña')),
            'sesion'         => false, // o true si quieres forzar “primer inicio”
            'actualizado_en' => now(),
        ]);

        // (Opcional) Revocar todos los tokens del usuario al resetear
        try {
            $u->tokens()->delete();
        } catch (\Throwable $e) {}

        return response()->json(['message' => 'Contraseña actualizada para el usuario especificado.']);
    }
public function requestPasswordReset(Request $request)
{
    $request->validate([
        'email' => 'required|email|exists:usuarios,email',
    ]);

    $usuario = Usuario::where('email', $request->input('email'))->first();

    // Código de 6 dígitos
    $codigo = rand(100000, 999999);

    // Guardar en la tabla (se sobreescribe si ya existe el email)
    DB::table('password_reset_tokens')->updateOrInsert(
        ['email' => $usuario->email],
        [
            'token'      => $codigo,
            'created_at' => Carbon::now(),
        ]
    );

    // Enviar email (puedes personalizar vista con Mailable)
    Mail::raw("Tu código de recuperación es: {$codigo}", function ($m) use ($usuario) {
        $m->to($usuario->email)->subject('Recuperación de contraseña');
    });

    return response()->json(['message' => 'Se envió un código a tu correo.']);
}
public function resetPasswordWithCode(Request $request)
{
    $request->validate([
        'email'              => 'required|email|exists:usuarios,email',
        'codigo'             => 'required|string',
        'nueva_contraseña'   => [
            'required',
            'string',
            'min:6',
            'confirmed',
            'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{6,}$/'
        ],
    ]);

    $reset = DB::table('password_reset_tokens')
        ->where('email', $request->input('email'))
        ->where('token', $request->input('codigo'))
        ->first();

    if (!$reset) {
        return response()->json(['message' => 'Código inválido'], 422);
    }

    // Caducidad de 15 min (puedes ajustar)
    if (Carbon::parse($reset->created_at)->addMinutes(15)->isPast()) {
        return response()->json(['message' => 'El código expiró, solicita uno nuevo'], 422);
    }

    $u = Usuario::where('email', $request->input('email'))->first();
    $u->update([
        'contraseña'     => Hash::make($request->input('nueva_contraseña')),
        'sesion'         => false,
        'actualizado_en' => now(),
    ]);

    // Eliminar token usado
    DB::table('password_reset_tokens')->where('email', $request->input('email'))->delete();

    // Revocar tokens activos
    try { $u->tokens()->delete(); } catch (\Throwable $e) {}

    return response()->json(['message' => 'Contraseña restaurada con éxito.']);
}
}
