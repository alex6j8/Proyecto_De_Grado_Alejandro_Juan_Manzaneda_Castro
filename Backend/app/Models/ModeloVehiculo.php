<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ModeloVehiculo
 *
 * @property int $modelo_id
 * @property int $marca_id
 * @property string $nombre
 * @property int $estado
 * @property Carbon $creado_en
 * @property Carbon $actualizado_en
 *
 * @property MarcaVehiculo $marca_vehiculo
 * @property Collection|Vehiculo[] $vehiculos
 *
 * @package App\Models
 */
class ModeloVehiculo extends Model
{
	protected $table = 'modelo_vehiculo';
	protected $primaryKey = 'modelo_id';
	public $timestamps = false;

	protected $casts = [
		'marca_id' => 'int',
		'estado' => 'bool',
		'creado_en' => 'datetime',
		'actualizado_en' => 'datetime'
	];

	protected $fillable = [
		'marca_id',
		'nombre',
		'estado',
		'creado_en',
		'actualizado_en'
	];

	public function marca_vehiculo()
	{
		return $this->belongsTo(MarcaVehiculo::class, 'marca_id');
	}

	public function vehiculos()
	{
		return $this->hasMany(Vehiculo::class, 'modelo_id');
	}
}
