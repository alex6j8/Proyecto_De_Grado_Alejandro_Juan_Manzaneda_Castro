<?php

namespace App\Http\Controllers;

use App\Models\EstanciasHistorial;
use Illuminate\Http\Request;

class EstanciasHistorialController
{
    // Mostrar todas las estancias en historial
    public function index()
    {
        $estancias = EstanciasHistorial::with(['cliente', 'espacio', 'usuario', 'vehiculo', 'pagos'])->get();
        return response()->json($estancias);
    }

    // Mostrar una estancia en historial específica
    public function show($id)
    {
        $estancia = EstanciasHistorial::with(['cliente', 'espacio', 'usuario', 'vehiculo', 'pagos'])->find($id);

        if (!$estancia) {
            return response()->json(['message' => 'Estancia no encontrada'], 404);
        }

        return response()->json($estancia);
    }

    // Crear una nueva estancia en historial
    public function store(Request $request)
    {
        $request->validate([
            'vehiculo_id' => 'required|integer',
            'cliente_id' => 'required|integer',
            'espacio_id' => 'required|integer',
            'ingreso' => 'required|date',
            'salida' => 'nullable|date',
            'aplica_nocturno' => 'required|boolean',
            'recibido_por_id' => 'required|integer',
            'estado' => 'required|integer',
        ]);

        $estancia = EstanciasHistorial::create($request->all());

        return response()->json($estancia, 201);
    }

    // Actualizar una estancia en historial existente
    public function update(Request $request, $id)
    {
        $estancia = EstanciasHistorial::find($id);

        if (!$estancia) {
            return response()->json(['message' => 'Estancia no encontrada'], 404);
        }

        $request->validate([
            'vehiculo_id' => 'required|integer',
            'cliente_id' => 'required|integer',
            'espacio_id' => 'required|integer',
            'ingreso' => 'required|date',
            'salida' => 'nullable|date',
            'aplica_nocturno' => 'required|boolean',
            'recibido_por_id' => 'required|integer',
            'estado' => 'required|integer',
        ]);

        $estancia->update($request->all());

        return response()->json($estancia);
    }

    // Eliminar una estancia en historial
    public function destroy($id)
    {
        $estancia = EstanciasHistorial::find($id);

        if (!$estancia) {
            return response()->json(['message' => 'Estancia no encontrada'], 404);
        }

        $estancia->delete();

        return response()->json(['message' => 'Estancia eliminada con éxito']);
    }
}
