<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Tarifa
 *
 * @property int $tarifa_id
 * @property int $tipo_vehiculo_id
 * @property string $precio_por_hora   // DECIMAL(10,2) - se maneja como string con 2 decimales
 * @property string $precio_nocturno   // DECIMAL(20,6) - se maneja como string con 6 decimales
 * @property Carbon|null $fecha_inicio // DATE nullable
 * @property Carbon|null $fecha_fin    // DATE nullable
 * @property bool $estado
 * @property Carbon $creado_en
 * @property Carbon $actualizado_en
 *
 * @property TiposVehiculo $tipos_vehiculo
 *
 * @package App\Models
 */
class Tarifa extends Model
{
    protected $table = 'tarifas';
    protected $primaryKey = 'tarifa_id';

    /**
     * Usamos los timestamps de Eloquent pero con nombres de columnas personalizados.
     */
    public $timestamps = true;
    public const CREATED_AT = 'creado_en';
    public const UPDATED_AT = 'actualizado_en';

    /**
     * Casts:
     * - Usamos 'decimal:2' y 'decimal:6' para que salgan como string con precisión fija (evita problemas de float).
     * - Las fechas de la BD son DATE, así que se castean a 'date'.
     */
    protected $casts = [
        'tipo_vehiculo_id' => 'int',
        'precio_por_hora'  => 'decimal:2',
        'precio_nocturno'  => 'decimal:6',
        'fecha_inicio'     => 'date',
        'fecha_fin'        => 'date',
        'estado'           => 'bool',
        'creado_en'        => 'datetime',
        'actualizado_en'   => 'datetime',
    ];

    /**
     * Mass assignment.
     * No incluimos creado_en/actualizado_en porque los maneja Eloquent automáticamente.
     */
    protected $fillable = [
        'tipo_vehiculo_id',
        'precio_por_hora',
        'precio_nocturno',
        'fecha_inicio',
        'fecha_fin',
        'estado',
    ];

    public function tipos_vehiculo()
    {
        return $this->belongsTo(TiposVehiculo::class, 'tipo_vehiculo_id');
    }
}
