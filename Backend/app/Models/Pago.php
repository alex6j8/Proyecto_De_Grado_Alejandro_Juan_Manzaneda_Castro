<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Pago
 * 
 * @property int $pago_id
 * @property int|null $estancia_historial_id
 * @property Carbon $fecha
 * @property string $tipo_movimiento
 * @property float|null $valor_definido
 * @property float $importe
 * @property float $rebaja
 * @property float $total_calculado
 * @property int|null $metodo_pago_id
 * @property string|null $referencia_externa
 * @property int|null $registrado_por_id
 * @property Carbon $creado_en
 * 
 * @property EstanciasHistorial|null $estancias_historial
 * @property MetodosPago|null $metodos_pago
 * @property Usuario|null $usuario
 *
 * @package App\Models
 */
class Pago extends Model
{
	protected $table = 'pagos';
	protected $primaryKey = 'pago_id';
	public $timestamps = false;

    protected $casts = [
        'estancia_historial_id' => 'string',
        'fecha' => 'datetime',
        'valor_definido' => 'float',
        'importe' => 'float',
        'rebaja' => 'float',
        'total_calculado' => 'float',
		'metodo_pago_id' => 'int',
		'registrado_por_id' => 'int',
		'creado_en' => 'datetime'
	];

	protected $fillable = [
		'estancia_historial_id',
		'fecha',
		'tipo_movimiento',
		'valor_definido',
		'importe',
		'rebaja',
		'total_calculado',
		'metodo_pago_id',
		'referencia_externa',
		'registrado_por_id',
		'creado_en'
	];

	public function estancias_historial()
	{
		return $this->belongsTo(EstanciasHistorial::class, 'estancia_historial_id');
	}

	public function metodos_pago()
	{
		return $this->belongsTo(MetodosPago::class, 'metodo_pago_id');
	}

	public function usuario()
	{
		return $this->belongsTo(Usuario::class, 'registrado_por_id');
	}
}
