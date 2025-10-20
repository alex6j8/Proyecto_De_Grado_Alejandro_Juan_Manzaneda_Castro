<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class VehiculoPropietario
 *
 * @property int $vehiculo_id
 * @property string $cliente_ci
 * @property Carbon $fecha_inicio
 * @property Carbon|null $fecha_fin
 * @property int $registrado_por_usuario
 * @property int $estado
 * @property Carbon $creado_en
 * @property Carbon $actualizado_en
 *
 * @property Cliente $cliente
 * @property Usuario $usuario
 * @property Vehiculo $vehiculo
 *
 * @package App\Models
 */

class VehiculoPropietario extends Model
{
	protected $table = 'vehiculo_propietario';
	protected $primaryKey = 'id_vehiculo_propietario';
	public $incrementing = true;
	public $timestamps = false;

	protected $casts = [
		'id_vehiculo_propietario' => 'int',
		'vehiculo_id' => 'int',
		'fecha_inicio' => 'datetime',
		'fecha_fin' => 'datetime',
		'registrado_por_usuario' => 'int',
		'estado' => 'bool',
		'creado_en' => 'datetime',
		'actualizado_en' => 'datetime'
	];

	protected $fillable = [
		'vehiculo_id',
		'cliente_ci',
		'fecha_inicio',
		'fecha_fin',
		'registrado_por_usuario',
		'estado',
		'creado_en',
		'actualizado_en'
	];

	public function cliente()
	{
		return $this->belongsTo(Cliente::class, 'cliente_ci', 'CI');
	}

	public function usuario()
	{
		return $this->belongsTo(Usuario::class, 'registrado_por_usuario', 'usuario_id');
	}

	public function vehiculo()
	{
		return $this->belongsTo(Vehiculo::class, 'vehiculo_id', 'vehiculo_id');
	}
}
