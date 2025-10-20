<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Vehiculo
 *
 * @property int $vehiculo_id
 * @property string $placa
 * @property int $modelo_id
 * @property int $tipo_vehiculo_id
 * @property int|null $color_id
 * @property int $estado
 * @property Carbon $creado_en
 * @property Carbon $actualizado_en
 *
 * @property Colore|null $colore
 * @property ModeloVehiculo $modelo_vehiculo
 * @property TiposVehiculo $tipos_vehiculo
 * @property Collection|EstanciasActiva[] $estancias_activas
 * @property Collection|EstanciasHistorial[] $estancias_historials
 * @property Collection|VehiculoPropietario[] $vehiculo_propietarios
 *
 * @package App\Models
 */
class Vehiculo extends Model
{
	protected $table = 'vehiculos';
	protected $primaryKey = 'vehiculo_id';
	public $timestamps = false;

	protected $casts = [
		'modelo_id' => 'int',
		'tipo_vehiculo_id' => 'int',
		'color_id' => 'int',
		'estado' => 'int',
		'creado_en' => 'datetime',
		'actualizado_en' => 'datetime'
	];

	protected $fillable = [
		'placa',
		'modelo_id',
		'tipo_vehiculo_id',
		'color_id',
		'estado',
		'creado_en',
		'actualizado_en'
	];

	public function colore()
	{
		return $this->belongsTo(Colore::class, 'color_id');
	}

	public function modelo_vehiculo()
	{
		return $this->belongsTo(ModeloVehiculo::class, 'modelo_id');
	}

	public function tipos_vehiculo()
	{
		return $this->belongsTo(TiposVehiculo::class, 'tipo_vehiculo_id');
	}

public function estancias_activas()
{
    // antes: return $this->hasMany(EstanciasActiva::class);
    return $this->hasMany(EstanciasActiva::class, 'vehiculo_id', 'vehiculo_id');
}

public function estancias_historials()
{
    // antes: return $this->hasMany(EstanciasHistorial::class);
    return $this->hasMany(EstanciasHistorial::class, 'vehiculo_id', 'vehiculo_id');
}

public function vehiculo_propietarios()
{
	return $this->hasMany(VehiculoPropietario::class, 'vehiculo_id', 'vehiculo_id');
}

}
