<?php

namespace App\Http\Controllers;

use App\Models\SensorMongo;
use App\Models\HeartbeatMongo;
use Illuminate\Http\Request;

class SensorController
{
    // Guarda o actualiza el estado actual y almacena el heartbeat histórico
    public function heartbeat(Request $request)
    {
        // Construir el payload sin sobreescribir asignaciones cuando no se envían
        $data = [
            'ubicacion' => $request->ubicacion,
            'estado'    => $request->estado,
            'distancia' => $request->distancia,
            'heartbeat' => now(),
            'last_ping' => now(),
        ];
        if ($request->has('espacio_id')) {
            $data['espacio_id'] = $request->espacio_id;
        }
        if ($request->has('piso_id')) {
            $data['piso_id'] = $request->piso_id;
        }

        // Actualiza o crea el estado del sensor sin borrar asignaciones existentes
        $sensor = SensorMongo::updateOrCreate(
            ['sensor_id' => $request->sensor_id],
            $data
        );

        // Guarda el registro histórico en MongoDB
        HeartbeatMongo::create([
            'sensor_id' => $request->sensor_id,
            'ubicacion' => $request->ubicacion,
            'estado'    => $request->estado,
            'distancia' => $request->distancia,
            'timestamp' => now(),
        ]);

        return response()->json($sensor);
    }

    // Consulta todos los sensores
    public function index()
    {
        $sensores = SensorMongo::all();
        $ahora = strtotime(now());
        foreach ($sensores as $sensor) {
            // Considerar last_ping si existe, con ventana de 15s (~3 heartbeats de 5s)
            $marca = $sensor->last_ping ?? $sensor->heartbeat;
            $ts = $marca ? strtotime($marca) : 0;
            $sensor->isActivo = ($ts && ($ahora - $ts) < 15);
        }
        return response()->json($sensores);
    }

    // Consulta el historial de heartbeats de un sensor
    public function historial($sensor_id)
    {
        $historial = HeartbeatMongo::where('sensor_id', $sensor_id)
            ->orderBy('timestamp', 'desc')
            ->limit(1000)
            ->get();
        return response()->json($historial);
    }

    // Asignar espacio y piso a un sensor
    public function asignarEspacio(Request $request, $sensor_id)
    {
        $sensor = SensorMongo::where('sensor_id', $sensor_id)->first();
        if (!$sensor) {
            return response()->json(['error' => 'Sensor no encontrado'], 404);
        }
        $sensor->espacio_id = $request->input('espacio_id');
        $sensor->piso_id = $request->input('piso_id');
        $sensor->save();
        return response()->json($sensor);
    }
}
