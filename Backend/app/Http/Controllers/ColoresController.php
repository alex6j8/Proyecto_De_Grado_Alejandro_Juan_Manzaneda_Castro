<?php

namespace App\Http\Controllers;

use App\Models\Colore;
use Illuminate\Http\Request;

class ColoresController
{
    // Mostrar todos los colores
    public function index()
    {
        $colores = Colore::all();
        return response()->json($colores);
    }

    // Mostrar un color específico
    public function show($id)
    {
        $color = Colore::find($id);

        if (!$color) {
            return response()->json(['message' => 'Color no encontrado'], 404);
        }

        return response()->json($color);
    }

    // Crear un nuevo color
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:120',
            // el estado no se pide, siempre inicia en 1
        ]);

        $color = Colore::create([
            'nombre'        => $request->nombre,
            'estado'        => 1, // activo por defecto
            'creado_en'     => now(),
            'actualizado_en'=> now(),
        ]);

        return response()->json($color, 201);
    }

    // Actualizar un color existente
    public function update(Request $request, $id)
    {
        $color = Colore::find($id);

        if (!$color) {
            return response()->json(['message' => 'Color no encontrado'], 404);
        }

        $request->validate([
            'nombre' => 'required|string|max:120',
            'estado' => 'required|integer|in:0,1',
        ]);

        $color->update([
            'nombre'        => $request->nombre,
            'estado'        => $request->estado,
            'actualizado_en'=> now(),
        ]);

        return response()->json($color);
    }

    // Eliminar un color
    public function destroy($id)
    {
        $color = Colore::find($id);

        if (!$color) {
            return response()->json(['message' => 'Color no encontrado'], 404);
        }

        $color->delete();

        return response()->json(['message' => 'Color eliminado con éxito']);
    }
}
