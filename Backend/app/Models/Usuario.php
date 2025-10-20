<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable; // <- correcto
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Auth\Passwords\CanResetPassword as CanResetPasswordTrait;

class Usuario extends Authenticatable implements CanResetPasswordContract
{
    use HasApiTokens, Notifiable, CanResetPasswordTrait;

    protected $table = 'usuarios';
    protected $primaryKey = 'usuario_id';
    public $timestamps = false;

    protected $casts = [
        'estado'         => 'boolean',
        'sesion'         => 'boolean',   // <- NUEVO: campo de sesión (bool)
        'creado_en'      => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    protected $fillable = [
        'nombre_usuario',
        'contraseña',   // tu columna real de password
        'rol',          // 'admin','operador','supervisor'
        'email',
        'estado',
        'sesion',       // <- NUEVO: fillable para poder asignarlo en create/update
        'creado_en',
        'actualizado_en',
    ];

    protected $hidden = [
        'contraseña',
        'remember_token',
    ];

    /**
     * Laravel espera "password". Mapeamos a tu columna "contraseña".
     */
    public function getAuthPassword()
    {
        return $this->contraseña;
    }

    /**
     * Hashea automáticamente al asignar "contraseña" si no viene ya hasheada.
     * (Si ya siempre guardas hash, también sirve porque detecta $2y$...)
     */
    protected function contraseña(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => $value
                ? (str_starts_with((string)$value, '$2y$') ? $value : bcrypt($value))
                : $value
        );
    }

    // ===== Helpers de rol (opcionales) =====
    public function isAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->rol, $roles, true);
    }

    // ===== Relaciones (tal como las tenías) =====
    public function estancias_activas()
    {
        return $this->hasMany(EstanciasActiva::class, 'recibido_por_id');
    }

    public function estancias_historials()
    {
        return $this->hasMany(EstanciasHistorial::class, 'recibido_por_id');
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class, 'registrado_por_id');
    }

    public function vehiculo_propietarios()
    {
        return $this->hasMany(VehiculoPropietario::class, 'registrado_por_usuario', 'usuario_id');
    }
}
