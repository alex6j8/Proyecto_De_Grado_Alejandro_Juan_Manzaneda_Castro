<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\EstanciasActiva;
use App\Models\EstanciasHistorial;

class ClientesController
{
    // Mostrar todos los clientes
    public function index()
    {
        $clientes = Cliente::all();
        return response()->json($clientes);
    }

    // Mostrar un cliente específico
    public function show($id)
    {
        $cliente = Cliente::find($id);

        if (!$cliente) {
            return response()->json(['message' => 'Cliente no encontrado'], 404);
        }

        return response()->json($cliente);
    }

public function findByCI($ci)
    {
        $cliente = Cliente::where('CI', $ci)->first();

        if (!$cliente) {
            return response()->json(['message' => 'Cliente no encontrado'], 404);
        }

        return response()->json($cliente);
    }
    // Crear un nuevo cliente
    public function store(Request $request)
    {
        $request->validate([
            'CI' => 'required|string',
            'nombre' => 'required|string',
            'telefono' => 'nullable|string',
            'cliente_desde' => 'nullable|date',
            'estado' => 'required|integer',
        ]);

        $cliente = Cliente::create($request->all());

        return response()->json($cliente, 201);
    }

    // Actualizar un cliente existente
    public function update(Request $request, $id)
    {
        $cliente = Cliente::find($id);

        if (!$cliente) {
            return response()->json(['message' => 'Cliente no encontrado'], 404);
        }

        $request->validate([
            'CI' => 'required|string',
            'nombre' => 'required|string',
            'telefono' => 'nullable|string',
            'cliente_desde' => 'nullable|date',
            'estado' => 'required|integer',
        ]);

        $cliente->update($request->all());

        return response()->json($cliente);
    }

    // Eliminar un cliente
    public function destroy($id)
    {
        $cliente = Cliente::find($id);
        if (!$cliente) {
            return response()->json(['message' => 'Cliente no encontrado'], 404);
        }
        try {
            $cliente->delete();
            return response()->json(['message' => 'Cliente eliminado con éxito']);
        } catch (\Illuminate\Database\QueryException $e) {
            $msg = 'No se puede eliminar este cliente porque tiene registros relacionados en el sistema (por ejemplo, estancias, pagos o vehículos).';
            return response()->json([
                'message' => $msg
            ], 409);
        }
    }
    public function checkoutCustom(Request $request)
{
    $data = $request->validate([
        'espacio_id'      => 'required|integer|exists:espacios,espacio_id',
        'despachado_por_id' => 'required|integer|exists:usuarios,usuario_id',
    ]);

    return DB::transaction(function () use ($data) {
        // Buscar la estancia activa en ese espacio
        $estancia = EstanciasActiva::where('espacio_id', $data['espacio_id'])
            ->where('estado', 1)
            ->first();

        if (!$estancia) {
            return response()->json(['message' => 'No se encontró estancia activa para este espacio'], 404);
        }

        // Crear registro en historial
        $historial = EstanciasHistorial::create([
            'vehiculo_id'      => $estancia->vehiculo_id,
            'cliente_id'       => $estancia->cliente_id,
            'espacio_id'       => $estancia->espacio_id,
            'ingreso'          => $estancia->ingreso,
            'salida'           => Carbon::now(),
            'aplica_nocturno'  => $estancia->aplica_nocturno,
            'recibido_por_id'  => $estancia->recibido_por_id,
            'despachado_por_id'=> $data['despachado_por_id'],
            'estado'           => 1,
        ]);

        // Eliminar la estancia activa (libera el espacio)
        $estancia->delete();

        return response()->json([
            'message'   => 'Salida registrada correctamente',
            'historial' => $historial,
        ]);
    });
}
}

