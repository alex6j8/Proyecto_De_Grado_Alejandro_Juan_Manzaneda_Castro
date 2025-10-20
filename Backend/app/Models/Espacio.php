<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

/**
 * App\Models\Espacio
 *
 * @property int $espacio_id
 * @property int $piso_id
 * @property int $nro_espacio
 * @property int $tipo_espacio_id
 * @property string|null $pos_x
 * @property string|null $pos_y
 * @property int|null $escala
 * @property bool $alta_rotacion
 * @property int $estado
 * @property Carbon $creado_en
 * @property Carbon $actualizado_en
 *
 * @property-read Piso $piso
 * @property-read TiposVehiculo $tipos_vehiculo
 */
class Espacio extends Model
{
    protected $table = 'espacios';
    protected $primaryKey = 'espacio_id';
    public $timestamps = false; // La BD ya maneja CURRENT_TIMESTAMP y ON UPDATE

    protected $casts = [
        'piso_id'         => 'int',
        'nro_espacio'     => 'int',
        'tipo_espacio_id' => 'int',
        'pos_x'           => 'decimal:2',
        'pos_y'           => 'decimal:2',
        'escala'          => 'decimal:2',
        'alta_rotacion'   => 'int',
        'estado'          => 'boolean',
        'creado_en'       => 'datetime',
        'actualizado_en'  => 'datetime',
    ];

    protected $fillable = [
        'piso_id',
        'nro_espacio',
        'tipo_espacio_id',
        'pos_x',
        'pos_y',
        'escala',
        'alta_rotacion',
        'estado',
        'creado_en',
        'actualizado_en',
    ];

    // Opcional: defaults por si creas desde app sin pasar valores
    protected $attributes = [
        'alta_rotacion' => 0,
        'estado'        => 1,
    ];

    // Relaciones
    public function piso(): BelongsTo
    {
        // FK local: piso_id ; ownerKey en Piso: piso_id
        return $this->belongsTo(Piso::class, 'piso_id', 'piso_id');
    }

    public function tipos_vehiculo(): BelongsTo
    {
        // FK local: tipo_espacio_id ; ownerKey en TiposVehiculo: tipo_vehiculo_id
        return $this->belongsTo(TiposVehiculo::class, 'tipo_espacio_id', 'tipo_vehiculo_id');
    }

    public function estancias_activas(): HasMany
    {
        // Asumiendo que la tabla tiene columna espacio_id que apunta a este modelo
        return $this->hasMany(EstanciasActiva::class, 'espacio_id', 'espacio_id');
    }

    public function estancias_historials(): HasMany
    {
        return $this->hasMany(EstanciasHistorial::class, 'espacio_id', 'espacio_id');
    }

    // Scopes útiles
    public function scopeActivos($q)
    {
        return $q->where('estado', 1);
    }

    public function scopeAltaRotacion($q)
    {
        return $q->where('alta_rotacion', 1);
    }
}
