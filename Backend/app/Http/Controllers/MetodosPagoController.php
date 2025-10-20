<?php

namespace App\Http\Controllers;

use App\Models\MetodosPago;
use Illuminate\Http\Request;

class MetodosPagoController
{
    // Mostrar todos los métodos de pago
    public function index()
    {
        $metodos = MetodosPago::with('pagos')->get();
        return response()->json($metodos);
    }

    // Mostrar un método de pago específico
    public function show($id)
    {
        $metodo = MetodosPago::with('pagos')->find($id);

        if (!$metodo) {
            return response()->json(['message' => 'Método de pago no encontrado'], 404);
        }

        return response()->json($metodo);
    }

    // Crear un nuevo método de pago
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string',
            'estado' => 'required|integer',
        ]);

        $metodo = MetodosPago::create($request->all());

        return response()->json($metodo, 201);
    }

    // Actualizar un método de pago existente
    public function update(Request $request, $id)
    {
        $metodo = MetodosPago::find($id);

        if (!$metodo) {
            return response()->json(['message' => 'Método de pago no encontrado'], 404);
        }

        $request->validate([
            'nombre' => 'required|string',
            'estado' => 'required|integer',
        ]);

        $metodo->update($request->all());

        return response()->json($metodo);
    }

    // Eliminar un método de pago
    public function destroy($id)
    {
        $metodo = MetodosPago::find($id);

        if (!$metodo) {
            return response()->json(['message' => 'Método de pago no encontrado'], 404);
        }

        $metodo->delete();

        return response()->json(['message' => 'Método de pago eliminado con éxito']);
    }
}
