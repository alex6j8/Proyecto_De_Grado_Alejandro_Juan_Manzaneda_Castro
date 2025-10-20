<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Colore
 * 
 * @property int $color_id
 * @property string $nombre
 * @property int $estado
 * @property Carbon $creado_en
 * @property Carbon $actualizado_en
 * 
 * @property Collection|Vehiculo[] $vehiculos
 *
 * @package App\Models
 */
class Colore extends Model
{
	protected $table = 'colores';
	protected $primaryKey = 'color_id';
	public $timestamps = false;

	protected $casts = [
		'estado' => 'boolean',
		'creado_en' => 'datetime',
		'actualizado_en' => 'datetime'
	];

	protected $fillable = [
		'nombre',
		'estado',
		'creado_en',
		'actualizado_en'
	];

	public function vehiculos()
	{
		return $this->hasMany(Vehiculo::class, 'color_id');
	}
}
