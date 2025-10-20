<?php
namespace App\Http\Controllers;

use App\Models\VehiculoPropietario;
use App\Models\Cliente;
use Illuminate\Http\Request;

class VehiculoPropietarioController
{
    // GET /vehiculo-propietario/dueno-actual/{placa}
    public function duenoActual($placa)
    {
        $vehiculo = \App\Models\Vehiculo::where('placa', $placa)->first();
        if (!$vehiculo) {
            return response()->json(['error' => 'Vehículo no encontrado'], 404);
        }
        $prop = VehiculoPropietario::where('vehiculo_id', $vehiculo->vehiculo_id)
            ->where('estado', 1)
            ->orderByDesc('fecha_inicio')
            ->first();
        if (!$prop) {
            return response()->json(['error' => 'Propietario no encontrado'], 404);
        }
        $cliente = Cliente::where('CI', $prop->cliente_ci)->first();
        return response()->json([
            'vehiculo_id' => $vehiculo->vehiculo_id,
            'placa' => $vehiculo->placa,
            'dueno' => $cliente
        ]);
    }

    // GET /clientes/by-ci/{ci}
    public function clientePorCI($ci)
    {
        $cliente = Cliente::where('CI', $ci)->first();
        if (!$cliente) {
            return response()->json(['found' => false]);
        }
        return response()->json(['found' => true, 'cliente' => $cliente]);
    }
    // POST /vehiculo-propietario/cambio-dueno
    public function cambioDueno(Request $request)
    {
        try {
            $request->validate([
                'placa' => 'required|string|exists:vehiculos,placa',
                'nuevo_ci' => 'required|string',
                'nuevo_nombre' => 'required|string',
                'nuevo_apellidos' => 'nullable|string',
                'nuevo_telefono' => 'nullable|string',
            ]);

            $vehiculo = \App\Models\Vehiculo::where('placa', $request->placa)->first();
            if (!$vehiculo) {
                return response()->json(['error' => 'Vehículo no encontrado'], 404);
            }
            $vehiculo_id = $vehiculo->vehiculo_id;
            $nuevo_ci = $request->nuevo_ci;
            $nuevo_nombre = $request->nuevo_nombre;
            $nuevo_apellidos = $request->nuevo_apellidos;
            $nuevo_telefono = $request->nuevo_telefono;

            // Buscar propietario actual activo
            $prop_actual = VehiculoPropietario::where('vehiculo_id', $vehiculo_id)
                ->where('estado', 1)
                ->orderByDesc('fecha_inicio')
                ->first();
            if (!$prop_actual) {
                return response()->json(['error' => 'No se encontró propietario activo para este vehículo'], 404);
            }

            // Buscar o crear cliente nuevo
            $cliente_nuevo = Cliente::where('CI', $nuevo_ci)->first();
            if (!$cliente_nuevo) {
                $cliente_nuevo = Cliente::create([
                    'CI' => $nuevo_ci,
                    'nombre' => $nuevo_nombre,
                    'apellidos' => $nuevo_apellidos,
                    'telefono' => $nuevo_telefono,
                    'cliente_desde' => now(),
                    'estado' => 1,
                    'creado_en' => now(),
                    'actualizado_en' => now(),
                ]);
            }

            // Actualizar propietario anterior
            $prop_actual->fecha_fin = now();
            $prop_actual->estado = 0;
            $prop_actual->actualizado_en = now();
            $prop_actual->save();

            // Crear nuevo propietario
            // Tomar el usuario del request (enviado por el frontend)
            $registradoPor = $request->input('registrado_por_usuario', 1);
            $nuevo_prop = VehiculoPropietario::create([
                'vehiculo_id' => $vehiculo_id,
                'cliente_ci' => $nuevo_ci,
                'fecha_inicio' => now(),
                'fecha_fin' => null,
                'registrado_por_usuario' => $registradoPor,
                'estado' => 1,
                'creado_en' => now(),
                'actualizado_en' => now(),
            ]);

            return response()->json([
                'message' => 'Cambio de dueño realizado correctamente',
                'nuevo_propietario' => $nuevo_prop,
                'cliente_nuevo' => $cliente_nuevo,
            ]);
        } catch (\Throwable $e) {
            \Log::error('Error en cambioDueno: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json([
                'error' => 'Error interno en el cambio de dueño',
                'details' => $e->getMessage(),
            ], 500);
        }
    }
}
