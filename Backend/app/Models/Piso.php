<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Piso
 *
 * @property int $piso_id
 * @property string $nombre
 * @property int $estado
 * @property Carbon $creado_en
 * @property Carbon $actualizado_en
 *
 * @property Collection|Espacio[] $espacios
 *
 * @package App\Models
 */
class Piso extends Model
{
	protected $table = 'pisos';
	protected $primaryKey = 'piso_id';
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

	public function espacios()
	{
		return $this->hasMany(Espacio::class);
	}
}
