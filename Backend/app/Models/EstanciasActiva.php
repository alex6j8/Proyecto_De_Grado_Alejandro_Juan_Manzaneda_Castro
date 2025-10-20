<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstanciasActiva extends Model
{
    // Forzar que estancia_id siempre se serialice como string
    public function getEstanciaIdAttribute($value)
    {
        return (string) $value;
    }
    protected $table = 'estancias_activas';
    protected $primaryKey = 'estancia_id';
    public $timestamps = false;

    protected $fillable = [
        'estancia_id',
        'vehiculo_id',
        'cliente_id',
        'espacio_id',
        'ingreso',
        'aplica_nocturno',
        'recibido_por_id',
        'estado',
    ];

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

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'recibido_por_id', 'usuario_id');
    }
}
