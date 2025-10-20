<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class HeartbeatMongo extends Model
{
	protected $connection = 'mongodb';
	protected $collection = 'heartbeats';

	protected $fillable = [
		'sensor_id',
		'distancia',
		'estado',
		'ubicacion',
		'timestamp',
	];
}
