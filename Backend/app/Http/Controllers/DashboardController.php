<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\EstanciasActiva;
use App\Models\Vehiculo;
use App\Models\TiposVehiculo;
use App\Models\EstanciasHistorial;
use Carbon\Carbon;

class DashboardController
{
    /**
     * GET /api/dashboard/summary
     * Auth: auth:sanctum
     * Response:
     * {
     *   "ocupados": 10,
     *   "por_tipo": [ { "tipo_id": 1, "nombre": "Auto", "cantidad": 6 }, ... ]
     * }
     */
    public function summary(Request $request)
    {
        try {
            // Usar Eloquent para evitar errores de join si las tablas/columnas cambian.
            // Obtener todas las estancias activas con la relación vehiculo cargada.
            $estancias = EstanciasActiva::with('vehiculo')
                ->where('estado', 1)
                ->get();

            $ocupados = $estancias->count();

            // Contar por tipo_id usando los modelos cargados
            $counts = [];
            foreach ($estancias as $e) {
                $tipoId = null;
                if ($e->relationLoaded('vehiculo') && $e->vehiculo) {
                    $tipoId = $e->vehiculo->tipo_vehiculo_id ?? null;
                }
                $key = $tipoId === null ? 'unknown' : (string) $tipoId;
                if (!isset($counts[$key])) $counts[$key] = 0;
                $counts[$key]++;
            }

            // Obtener nombres de tipos para los ids encontrados (excepto 'unknown')
            $tipoIds = array_values(array_filter(array_unique(array_map(function($k){ return $k === 'unknown' ? null : (int)$k; }, array_keys($counts)))));
            $tipos = TiposVehiculo::whereIn('tipo_vehiculo_id', $tipoIds)->get()->keyBy('tipo_vehiculo_id');

            $porTipo = [];
            foreach ($counts as $k => $v) {
                if ($k === 'unknown') {
                    $porTipo[] = ['tipo_id' => null, 'nombre' => 'Desconocido', 'cantidad' => (int)$v];
                    continue;
                }
                $tid = (int)$k;
                $t = $tipos->get($tid);
                $porTipo[] = ['tipo_id' => $tid, 'nombre' => $t ? $t->nombre : ('Tipo ' . $tid), 'cantidad' => (int)$v];
            }

            return response()->json(['ocupados' => (int)$ocupados, 'por_tipo' => $porTipo]);
        } catch (\Throwable $e) {
            \Log::error('Dashboard summary error: '.$e->getMessage(), ['exception' => $e]);
            // Responder con estructura segura para que el frontend no reciba 500.
            return response()->json(['ocupados' => 0, 'por_tipo' => [], 'error' => $e->getMessage()]);
        }
    }

    /**
     * GET /api/dashboard/hourly
     * Auth: auth:sanctum
     * Response:
     * {
     *   "hourly": [ { "hour": 0, "count": 5 }, ..., { "hour": 23, "count": 2 } ]
     * }
     */
    public function hourly(Request $request)
    {
        try {
            $today = Carbon::today();
            $results = [];

            // Para cada hora del día, contamos estancias activas que estaban presentes
            // a la hora final (inclusive). Como la tabla estancias_activas solo contiene
            // estancias en curso (sin salida), una estancia se considera presente si
            // su ingreso es <= hora_end.
            $currentHour = Carbon::now()->hour;
            for ($h = 0; $h <= 23; $h++) {
                if ($h > $currentHour) {
                    // Horas futuras: aún no hay datos
                    $results[] = ['hour' => $h, 'count' => 0];
                    continue;
                }

                $hourStart = $today->copy()->startOfDay()->addHours($h)->startOfHour();
                $hourEnd = $today->copy()->startOfDay()->addHours($h)->endOfHour();

                // Contar estancias en historial que estuvieron presentes en la franja [hourStart, hourEnd]
                $countHist = EstanciasHistorial::where('ingreso', '<=', $hourEnd->toDateTimeString())
                    ->where(function($q) use ($hourStart) {
                        $q->where('salida', '>=', $hourStart->toDateTimeString())
                          ->orWhereNull('salida');
                    })->count();

                // Contar estancias activas que ya ingresaron antes del fin de la hora
                $countActive = EstanciasActiva::where('estado', 1)
                    ->where('ingreso', '<=', $hourEnd->toDateTimeString())
                    ->count();

                $total = (int)$countHist + (int)$countActive;

                $results[] = ['hour' => $h, 'count' => $total];
            }

            return response()->json(['hourly' => $results]);
        } catch (\Throwable $e) {
            \Log::error('Dashboard hourly error: '.$e->getMessage(), ['exception' => $e]);
            return response()->json(['hourly' => [], 'error' => $e->getMessage()]);
        }
    }

    /**
     * GET /api/dashboard/peaks
     * Devuelve el máximo concurrente de vehículos por cada hora del día (peak simultáneo)
     * Response: { peaks: [ { hour:0, peak: 5 }, ... ] }
     */
    public function peaks(Request $request)
    {
        try {
            $today = Carbon::today();
            $now = Carbon::now();
            $results = [];

            for ($h = 0; $h <= 23; $h++) {
                $hourStart = $today->copy()->startOfDay()->addHours($h)->startOfHour();
                $hourEnd = $today->copy()->startOfDay()->addHours($h)->endOfHour();

                // Pedir intervalos desde historial que intersecten la franja
                $histIntervals = EstanciasHistorial::where('ingreso', '<=', $hourEnd->toDateTimeString())
                    ->where(function($q) use ($hourStart) {
                        $q->where('salida', '>=', $hourStart->toDateTimeString())
                          ->orWhereNull('salida');
                    })->get(['ingreso','salida']);

                // Activas: consideramos salida = now (o null) si aún no han salido
                $activeIntervals = EstanciasActiva::where('estado', 1)
                    ->where('ingreso', '<=', $hourEnd->toDateTimeString())
                    ->get(['ingreso'])->map(function($a) use ($now) {
                        return (object)['ingreso' => $a->ingreso, 'salida' => $now->toDateTimeString()];
                    });

                // Unir ambos conjuntos
                $intervals = collect($histIntervals)->merge($activeIntervals);

                // Construir eventos +1 en ingreso y -1 en salida, limitados a la franja
                $events = [];
                foreach ($intervals as $iv) {
                    $start = Carbon::parse($iv->ingreso);
                    $end = $iv->salida ? Carbon::parse($iv->salida) : $now;

                    // Ajustar a la ventana
                    if ($end->lt($hourStart) || $start->gt($hourEnd)) continue;
                    $s = $start->lt($hourStart) ? $hourStart : $start;
                    $e = $end->gt($hourEnd) ? $hourEnd : $end;

                    $events[] = ['t' => $s->timestamp, 'delta' => 1];
                    // sumar microsegundo para asegurar orden cuando ingreso==salida
                    $events[] = ['t' => $e->timestamp + 0.1, 'delta' => -1];
                }

                // Ordenar eventos por tiempo
                usort($events, function($a,$b){ if ($a['t']==$b['t']) return $b['delta'] - $a['delta']; return $a['t'] <=> $b['t']; });

                $concurrent = 0; $peak = 0;
                foreach ($events as $ev) {
                    $concurrent += $ev['delta'];
                    if ($concurrent > $peak) $peak = $concurrent;
                }

                $results[] = ['hour' => $h, 'peak' => (int)$peak];
            }

            return response()->json(['peaks' => $results]);
        } catch (\Throwable $e) {
            \Log::error('Dashboard peaks error: '.$e->getMessage(), ['exception' => $e]);
            return response()->json(['peaks' => [], 'error' => $e->getMessage()]);
        }
    }

        /**
         * GET /api/dashboard/heatmap
         * Params: piso_id (optional)
         * Returns JSON: { heatmap: [ { espacio_id, avg (0..1), pos_x, pos_y, escala, nro_espacio } ] }
         */
        public function heatmap(Request $request)
        {
            try {
                $pisoId = $request->query('piso_id');
                // Últimos 30 días
                $end = Carbon::now();
                $start = $end->copy()->subDays(30);

                // Obtener espacios del piso (usamos el controlador de canvas/espacios directamente via modelo)
                $espacios = \DB::table('espacios')
                    ->when($pisoId, function($q) use ($pisoId){ return $q->where('piso_id', $pisoId); })
                    ->get(['espacio_id','pos_x','pos_y','escala','nro_espacio']);

                // Para cada espacio, calculamos la cantidad de horas ocupadas en el periodo y la normalizamos
                $totalHours = $start->diffInHours($end);
                $heat = [];

                foreach ($espacios as $esp) {
                    // Contar horas en las que hubo una estancia (historial o activa) que tocó este espacio
                    // Asumimos campo espacio_id en estancias_historal/activa
                    $count = 0;

                    // Historial
                    $hist = EstanciasHistorial::where('espacio_id', $esp->espacio_id)
                        ->where(function($q) use ($start, $end) {
                            $q->whereBetween('ingreso', [$start->toDateTimeString(), $end->toDateTimeString()])
                              ->orWhereBetween('salida', [$start->toDateTimeString(), $end->toDateTimeString()])
                              ->orWhere(function($q2) use ($start, $end) {
                                  $q2->where('ingreso', '<=', $start->toDateTimeString())->where('salida', '>=', $end->toDateTimeString());
                              });
                        })->get(['ingreso','salida']);

                    // Aproximamos horas ocupadas sumando la intersección con el periodo
                    $hours = 0;
                    foreach ($hist as $h) {
                        $s = Carbon::parse($h->ingreso)->lt($start) ? $start : Carbon::parse($h->ingreso);
                        $e = $h->salida ? Carbon::parse($h->salida) : $end;
                        if ($e->lt($start) || $s->gt($end)) continue;
                        $e = $e->gt($end) ? $end : $e;
                        $hours += max(0, $s->diffInHours($e));
                    }

                    // Activas que intersecten
                    $act = EstanciasActiva::where('espacio_id', $esp->espacio_id)
                        ->where('ingreso', '<=', $end->toDateTimeString())
                        ->get(['ingreso']);
                    foreach ($act as $a) {
                        $s = Carbon::parse($a->ingreso)->lt($start) ? $start : Carbon::parse($a->ingreso);
                        $e = $end;
                        if ($e->lt($start) || $s->gt($end)) continue;
                        $hours += max(0, $s->diffInHours($e));
                    }

                    $avg = $totalHours > 0 ? ($hours / $totalHours) : 0;
                    $heat[] = [
                        'espacio_id' => $esp->espacio_id,
                        'avg' => round($avg, 4),
                        'pos_x' => $esp->pos_x,
                        'pos_y' => $esp->pos_y,
                        'escala' => $esp->escala,
                        'nro_espacio' => $esp->nro_espacio
                    ];
                }

                return response()->json(['heatmap' => $heat]);
            } catch (\Throwable $e) {
                \Log::error('Dashboard heatmap error: '.$e->getMessage(), ['exception' => $e]);
                return response()->json(['heatmap' => [], 'error' => $e->getMessage()]);
            }
        }
}
