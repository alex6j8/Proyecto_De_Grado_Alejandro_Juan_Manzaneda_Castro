<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstanciasHistorial extends Model
{
    protected $table = 'estancias_historial';
    protected $primaryKey = 'estancia_historial_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'estancia_historial_id',
        'vehiculo_id',
        'cliente_id',
        'espacio_id',
        'ingreso',
        'salida',
        'aplica_nocturno',
        'recibido_por_id',
        'despachado_por_id',
        'estado',
    ];

    // Forzar que el ID siempre se serialice como string
    public function getEstanciaHistorialIdAttribute($value)
    {
        return (string) $value;
    }

    // Relaciones
    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id', 'vehiculo_id');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id', 'cliente_id');
    }

    public function espacio()
    {
        return $this->belongsTo(Espacio::class, 'espacio_id', 'espacio_id');
    }

    public function recibidoPor()
    {
        return $this->belongsTo(Usuario::class, 'recibido_por_id', 'usuario_id');
    }

    public function despachadoPor()
    {
        return $this->belongsTo(Usuario::class, 'despachado_por_id', 'usuario_id');
    }
}
