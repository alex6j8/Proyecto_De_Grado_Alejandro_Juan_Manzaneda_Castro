<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Cliente
 *
 * @property int $cliente_id
 * @property string $CI
 * @property string $nombre
 * @property string|null $apellidos
 * @property string|null $telefono
 * @property Carbon|null $cliente_desde
 * @property int $estado
 * @property Carbon $creado_en
 * @property Carbon $actualizado_en
 *
 * @property Collection|EstanciasActiva[] $estancias_activas
 * @property Collection|EstanciasHistorial[] $estancias_historials
 * @property Collection|VehiculoPropietario[] $vehiculo_propietarios
 *
 * @package App\Models
 */
class Cliente extends Model
{
	protected $table = 'clientes';
	protected $primaryKey = 'cliente_id';
	public $timestamps = false;

	protected $casts = [
		'cliente_desde' => 'datetime',
		'estado' => 'boolean',
		'creado_en' => 'datetime',
		'actualizado_en' => 'datetime'
	];

	protected $fillable = [
		'CI',
		'nombre',
		'apellidos',
		'telefono',
		'cliente_desde',
		'estado',
		'creado_en',
		'actualizado_en'
	];

	public function estancias_activas()
	{
		return $this->hasMany(EstanciasActiva::class);
	}

	public function estancias_historials()
	{
		return $this->hasMany(EstanciasHistorial::class);
	}

	public function vehiculo_propietarios()
	{
		return $this->hasMany(VehiculoPropietario::class, 'cliente_ci', 'CI');
	}
}
