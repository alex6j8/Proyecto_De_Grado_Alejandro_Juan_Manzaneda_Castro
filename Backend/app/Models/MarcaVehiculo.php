<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class MarcaVehiculo
 *
 * @property int $marca_id
 * @property string $nombre
 * @property int $estado
 * @property Carbon $creado_en
 * @property Carbon $actualizado_en
 *
 * @property Collection|ModeloVehiculo[] $modelo_vehiculos
 *
 * @package App\Models
 */
class MarcaVehiculo extends Model
{
	protected $table = 'marca_vehiculo';
	protected $primaryKey = 'marca_id';
	public $timestamps = false;

	protected $casts = [
		'estado' => 'bool',
		'creado_en' => 'datetime',
		'actualizado_en' => 'datetime'
	];

	protected $fillable = [
		'nombre',
		'estado',
		'creado_en',
		'actualizado_en'
	];

	public function modelo_vehiculos()
	{
		return $this->hasMany(ModeloVehiculo::class, 'marca_id');
	}
}
