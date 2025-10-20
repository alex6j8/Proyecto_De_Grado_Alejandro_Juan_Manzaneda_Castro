<?php

namespace App\Http\Controllers;

use App\Models\MarcaVehiculo;
use Illuminate\Http\Request;

class MarcaVehiculosController
{
    // Mostrar todas las marcas de vehículos
    public function index()
    {
        // 🔴 Quitamos 'vehiculos' porque ya no hay relación directa
        $marcas = MarcaVehiculo::with(['modelo_vehiculos'])->get();
        return response()->json($marcas);
    }

    // Mostrar una marca de vehículo específica
    public function show($id)
    {
        $marca = MarcaVehiculo::with(['modelo_vehiculos'])->find($id);

        if (!$marca) {
            return response()->json(['message' => 'Marca no encontrada'], 404);
        }

        return response()->json($marca);
    }

    // Crear una nueva marca de vehículo
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string',
            'estado' => 'required|integer',
        ]);

        $marca = MarcaVehiculo::create($request->all());

        return response()->json($marca, 201);
    }

    // Actualizar una marca de vehículo existente
    public function update(Request $request, $id)
    {
        $marca = MarcaVehiculo::find($id);

        if (!$marca) {
            return response()->json(['message' => 'Marca no encontrada'], 404);
        }

        $request->validate([
            'nombre' => 'required|string',
            'estado' => 'required|integer',
        ]);

        $marca->update($request->all());

        return response()->json($marca);
    }

    // Eliminar una marca de vehículo
    public function destroy($id)
    {
        $marca = MarcaVehiculo::find($id);

        if (!$marca) {
            return response()->json(['message' => 'Marca no encontrada'], 404);
        }

        $marca->delete();

        return response()->json(['message' => 'Marca eliminada con éxito']);
    }
}
