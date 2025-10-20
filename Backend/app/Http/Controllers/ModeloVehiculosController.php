<?php

namespace App\Http\Controllers;

use App\Models\ModeloVehiculo;
use App\Models\MarcaVehiculo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;

class ModeloVehiculosController
{
    public function index()
    {
        $modelos = ModeloVehiculo::with('marca_vehiculo', 'vehiculos')->get();
        return response()->json($modelos);
    }

    public function show($id)
    {
        $modelo = ModeloVehiculo::with('marca_vehiculo', 'vehiculos')->find($id);
        if (!$modelo) {
            return response()->json(['message' => 'Modelo de vehículo no encontrado'], 404);
        }
        return response()->json($modelo);
    }

    public function store(Request $request)
    {
        $marcaTable = (new MarcaVehiculo)->getTable(); // <-- usa el nombre real de la tabla
        $validated = $request->validate([
            'marca_id' => ['required','integer', Rule::exists($marcaTable, 'marca_id')],
            'nombre'   => ['required','string'],
            'estado'   => ['required','integer'],
        ]);

        // Si tu tabla 'modelo_vehiculos' TIENE columnas creado_en/actualizado_en, déjalas;
        // si NO las tiene, quita estas dos líneas.
        $validated['creado_en']     = now();
        $validated['actualizado_en']= now();

        try {
            $modelo = ModeloVehiculo::create([
                'marca_id'       => $validated['marca_id'],
                'nombre'         => $validated['nombre'],
                'estado'         => $validated['estado'],
                'creado_en'      => $validated['creado_en'] ?? null,
                'actualizado_en' => $validated['actualizado_en'] ?? null,
            ]);
            return response()->json($modelo, 201);
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Error al crear el modelo',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $modelo = ModeloVehiculo::find($id);
        if (!$modelo) {
            return response()->json(['message' => 'Modelo de vehículo no encontrado'], 404);
        }

        $marcaTable = (new MarcaVehiculo)->getTable();
        $validated = $request->validate([
            'marca_id' => ['required','integer', Rule::exists($marcaTable, 'marca_id')],
            'nombre'   => ['required','string'],
            'estado'   => ['required','integer'],
        ]);

        $payload = [
            'marca_id'       => $validated['marca_id'],
            'nombre'         => $validated['nombre'],
            'estado'         => $validated['estado'],
            'actualizado_en' => now(), // quita si la columna no existe
        ];

        try {
            $modelo->update($payload);
            return response()->json($modelo);
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Error al actualizar el modelo',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy($id)
    {
        $modelo = ModeloVehiculo::find($id);
        if (!$modelo) {
            return response()->json(['message' => 'Modelo de vehículo no encontrado'], 404);
        }

        try {
            $modelo->delete();
            return response()->json(['message' => 'Modelo de vehículo eliminado con éxito']);
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Error al eliminar el modelo',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
