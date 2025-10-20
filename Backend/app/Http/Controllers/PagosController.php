<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use Illuminate\Http\Request;

class PagosController
{
    // Mostrar todos los pagos
    public function index()
    {
        $pagos = Pago::with(['estancias_historial', 'metodos_pago', 'usuario'])->get();
        return response()->json($pagos);
    }

    // Mostrar un pago específico
    public function show($id)
    {
        $pago = Pago::with(['estancias_historial', 'metodos_pago', 'usuario'])->find($id);

        if (!$pago) {
            return response()->json(['message' => 'Pago no encontrado'], 404);
        }

        return response()->json($pago);
    }

    // Crear un nuevo pago
    public function store(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date',
            'tipo_movimiento' => 'required|string',
            'valor_definido' => 'nullable|numeric',
            'importe' => 'required|numeric',
            'rebaja' => 'required|numeric',
            'total_calculado' => 'required|numeric',
            'metodo_pago_id' => 'required|integer',
            'referencia_externa' => 'nullable|string',
            'registrado_por_id' => 'required|integer',
        ]);

        $pago = Pago::create($request->all());

        return response()->json($pago, 201);
    }

    // Actualizar un pago existente
    public function update(Request $request, $id)
    {
        $pago = Pago::find($id);

        if (!$pago) {
            return response()->json(['message' => 'Pago no encontrado'], 404);
        }

        $request->validate([
            'fecha' => 'required|date',
            'tipo_movimiento' => 'required|string',
            'valor_definido' => 'nullable|numeric',
            'importe' => 'required|numeric',
            'rebaja' => 'required|numeric',
            'total_calculado' => 'required|numeric',
            'metodo_pago_id' => 'required|integer',
            'referencia_externa' => 'nullable|string',
            'registrado_por_id' => 'required|integer',
        ]);

        $pago->update($request->all());

        return response()->json($pago);
    }

    // Eliminar un pago
    public function destroy($id)
    {
        $pago = Pago::find($id);

        if (!$pago) {
            return response()->json(['message' => 'Pago no encontrado'], 404);
        }

        $pago->delete();

        return response()->json(['message' => 'Pago eliminado con éxito']);
    }
}
