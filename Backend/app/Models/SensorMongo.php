<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class SensorMongo extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'sensores';

    protected $fillable = [
        'sensor_id',
        'ubicacion',
        'estado',
        'distancia', // Distancia detectada por el sensor ultrasónico
        'heartbeat',
        'last_ping',
        'espacio_id', // Relación con espacio
        'piso_id',    // Relación con piso
    ];
}
