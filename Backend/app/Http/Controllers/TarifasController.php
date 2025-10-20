<?php

namespace App\Http\Controllers;

use App\Models\Tarifa;
use Illuminate\Http\Request;

class TarifasController
{
    // Listar todas las tarifas (con relación)
    public function index()
    {
        $tarifas = Tarifa::with('tipos_vehiculo')->get();
        return response()->json($tarifas);
    }

    // Mostrar una tarifa específica
    public function show($id)
    {
        $tarifa = Tarifa::with('tipos_vehiculo')->find($id);

        if (!$tarifa) {
            return response()->json(['message' => 'Tarifa no encontrada'], 404);
        }

        return response()->json($tarifa);
    }

    // Crear una nueva tarifa
    public function store(Request $request)
    {
        $data = $request->validate([
            'tipo_vehiculo_id' => ['required', 'integer', 'exists:tipos_vehiculo,tipo_vehiculo_id'],
            'precio_por_hora'  => ['required', 'numeric', 'min:0'],          // DECIMAL(10,2)
            'precio_nocturno'  => ['required', 'numeric', 'min:0'],          // DECIMAL(20,6)
            'fecha_inicio'     => ['nullable', 'date'],
            'fecha_fin'        => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'estado'           => ['required', 'boolean'],
        ]);

        $tarifa = Tarifa::create($request->only([
            'tipo_vehiculo_id',
            'precio_por_hora',
            'precio_nocturno',
            'fecha_inicio',
            'fecha_fin',
            'estado',
        ]));

        return response()->json($tarifa->load('tipos_vehiculo'), 201);
    }

    // Actualizar una tarifa existente
    public function update(Request $request, $id)
    {
        $tarifa = Tarifa::find($id);

        if (!$tarifa) {
            return response()->json(['message' => 'Tarifa no encontrada'], 404);
        }

        $data = $request->validate([
            'tipo_vehiculo_id' => ['required', 'integer', 'exists:tipos_vehiculo,tipo_vehiculo_id'],
            'precio_por_hora'  => ['required', 'numeric', 'min:0'],
            'precio_nocturno'  => ['required', 'numeric', 'min:0'],
            'fecha_inicio'     => ['nullable', 'date'],
            'fecha_fin'        => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'estado'           => ['required', 'boolean'],
        ]);

        $tarifa->update($request->only([
            'tipo_vehiculo_id',
            'precio_por_hora',
            'precio_nocturno',
            'fecha_inicio',
            'fecha_fin',
            'estado',
        ]));

        return response()->json($tarifa->load('tipos_vehiculo'));
    }

    // Eliminar una tarifa
    public function destroy($id)
    {
        $tarifa = Tarifa::find($id);

        if (!$tarifa) {
            return response()->json(['message' => 'Tarifa no encontrada'], 404);
        }

        $tarifa->delete();

        return response()->json(['message' => 'Tarifa eliminada con éxito']);
    }

    // Buscar tarifa por tipo_vehiculo_id
    public function findByTipoVehiculo($tipo_vehiculo_id)
    {
        $tarifa = Tarifa::with('tipos_vehiculo')->where('tipo_vehiculo_id', $tipo_vehiculo_id)->first();
        if (!$tarifa) {
            return response()->json(['message' => 'Tarifa no encontrada para ese tipo de vehículo'], 404);
        }
        return response()->json($tarifa);
    }
}
