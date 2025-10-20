<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class TiposVehiculo
 *
 * @property int $tipo_vehiculo_id
 * @property string $nombre
 * @property string|null $descripcion
 * @property string|null $imagen
 * @property bool $estado
 * @property Carbon $creado_en
 * @property Carbon $actualizado_en
 *
 * @property Collection|Espacio[] $espacios
 * @property Collection|Tarifa[] $tarifas
 * @property Collection|Vehiculo[] $vehiculos
 *
 * @package App\Models
 */
class TiposVehiculo extends Model
{
	protected $table = 'tipos_vehiculo';
	protected $primaryKey = 'tipo_vehiculo_id';
	public $timestamps = false;

	protected $casts = [
		'estado' => 'bool',
		'creado_en' => 'datetime',
		'actualizado_en' => 'datetime'
	];

	protected $fillable = [
		'nombre',
		'descripcion',
		'imagen',      // ✅ nuevo campo agregado
		'estado',
		'creado_en',
		'actualizado_en'
	];

	public function espacios()
	{
		return $this->hasMany(Espacio::class, 'tipo_espacio_id');
	}

	public function tarifas()
	{
		return $this->hasMany(Tarifa::class, 'tipo_vehiculo_id');
	}

	public function vehiculos()
	{
		return $this->hasMany(Vehiculo::class, 'tipo_vehiculo_id');
	}
}
