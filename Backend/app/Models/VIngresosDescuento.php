<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class VIngresosDescuento
 * 
 * @property Carbon|null $fecha
 * @property float|null $total_ingresos
 * @property float|null $total_descuentos
 * @property float|null $total_neto
 *
 * @package App\Models
 */
class VIngresosDescuento extends Model
{
	protected $table = 'v_ingresos_descuentos';
	public $incrementing = false;
	public $timestamps = false;

	protected $casts = [
		'fecha' => 'datetime',
		'total_ingresos' => 'float',
		'total_descuentos' => 'float',
		'total_neto' => 'float'
	];

	protected $fillable = [
		'fecha',
		'total_ingresos',
		'total_descuentos',
		'total_neto'
	];
}
