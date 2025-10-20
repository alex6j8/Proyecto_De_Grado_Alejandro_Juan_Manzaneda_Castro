<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class MetodosPago
 *
 * @property int $metodo_pago_id
 * @property string $nombre
 * @property int $estado
 * @property Carbon $creado_en
 * @property Carbon $actualizado_en
 *
 * @property Collection|Pago[] $pagos
 *
 * @package App\Models
 */
class MetodosPago extends Model
{
	protected $table = 'metodos_pago';
	protected $primaryKey = 'metodo_pago_id';
	public $timestamps = false;

	protected $casts = [
		'estado' => 'int',
		'creado_en' => 'datetime',
		'actualizado_en' => 'datetime'
	];

	protected $fillable = [
		'nombre',
		'estado' => 'bool',
		'creado_en',
		'actualizado_en'
	];

	public function pagos()
	{
		return $this->hasMany(Pago::class, 'metodo_pago_id');
	}
}
