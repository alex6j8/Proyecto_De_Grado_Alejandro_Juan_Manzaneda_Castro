<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\EstanciasActiva;
use App\Models\Pago;
use App\Models\User;
use Carbon\Carbon;

class ReportesController
{
    // Distribución porcentual de tipos de vehículos registrados
    public function distribucionTiposVehiculo()
    {
        try {
            $tipos = \DB::table('tipos_vehiculo')
                ->select('tipo_vehiculo_id', 'nombre')
                ->where('estado', 1)
                ->get();
            $total = \DB::table('vehiculos')->count();
            $result = [];
            foreach ($tipos as $tipo) {
                $cantidad = \DB::table('vehiculos')
                    ->where('tipo_vehiculo_id', $tipo->tipo_vehiculo_id)
                    ->count();
                $porcentaje = $total > 0 ? round(($cantidad / $total) * 100, 2) : 0;
                $result[] = [
                    'tipo' => $tipo->nombre,
                    'cantidad' => $cantidad,
                    'porcentaje' => $porcentaje
                ];
            }
            return response()->json($result);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    // ...existing code...
    // Ingresos de vehículos por mes en el año
    public function ingresosPorMes(Request $request)
    {
        try {
            $anio = $request->input('anio', date('Y'));
            $raw = \DB::table('estancias_historial')
                ->selectRaw('MONTH(ingreso) as mes, COUNT(*) as ingresos')
                ->whereYear('ingreso', $anio)
                ->groupBy('mes')
                ->orderBy('mes')
                ->get();
            $meses = [
                1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
                7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'
            ];
            $result = [];
            $totales = [];
            foreach ($raw as $r) {
                $totales[(int)$r->mes] = (int)$r->ingresos;
            }
            for ($i = 1; $i <= 12; $i++) {
                $result[] = [
                    'mes' => $meses[$i],
                    'ingresos' => isset($totales[$i]) ? $totales[$i] : 0
                ];
            }
            return response()->json($result);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    // Ganancias por mes de un año
    public function recaudacionMensual(Request $request)
    {
        try {
            $anio = $request->input('anio', date('Y'));
            $desde = $anio . '-01-01 00:00:00';
            $hasta = $anio . '-12-31 23:59:59';
            $raw = \DB::table('pagos')
                ->selectRaw('MONTH(fecha) as mes, SUM(total_calculado) as total')
                ->whereYear('fecha', $anio)
                ->groupBy('mes')
                ->orderBy('mes')
                ->get();

            $meses = [
                1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
                7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'
            ];
            $result = [];
            $totales = [];
            foreach ($raw as $r) {
                $totales[(int)$r->mes] = (float)$r->total;
            }
            for ($i = 1; $i <= 12; $i++) {
                $result[] = [
                    'mes' => $meses[$i],
                    'total' => isset($totales[$i]) ? $totales[$i] : 0
                ];
            }
            return response()->json($result);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    // Reporte de ingresos por rango de fechas
    public function ingresosPorFecha(Request $request)
    {
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $query = EstanciasActiva::whereBetween('ingreso', [$desde, $hasta])->get();
        return response()->json($query);
    }

    // Reporte de salidas por rango de fechas
    public function salidasPorFecha(Request $request)
    {
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $query = EstanciasActiva::whereBetween('salida', [$desde, $hasta])->get();
        return response()->json($query);
    }

    // Reporte de pagos realizados por rango de fechas
    public function pagosPorFecha(Request $request)
    {
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $query = Pago::whereBetween('fecha_pago', [$desde, $hasta])->get();
        return response()->json($query);
    }

    // Reporte de ocupación actual
    public function ocupacionActual()
    {
        try {
            $ocupados = EstanciasActiva::whereNull('salida')->count();
            return response()->json(['ocupados' => $ocupados]);
        } catch (\Throwable $e) {
            \Log::error('Error ocupacionActual: '.$e->getMessage(), ['exception' => $e]);
            return response()->json(['ocupados' => 0, 'error' => $e->getMessage()]);
        }
    }

    // Reporte de ingresos por usuario
    public function ingresosPorUsuario(Request $request)
    {
        $usuario_id = $request->input('usuario_id');
        $query = EstanciasActiva::where('recibido_por_id', $usuario_id)->get();
        return response()->json($query);
    }

    // Clientes más frecuentes (con datos completos)
    public function clientesFrecuentes(Request $request)
    {
        $limit = $request->input('limit', 10);
        $clientes = \DB::table('estancias_historial as eh')
            ->select('eh.cliente_id', \DB::raw('COUNT(*) as cantidad'), 'c.CI', 'c.nombre', 'c.apellidos')
            ->join('clientes as c', 'eh.cliente_id', '=', 'c.cliente_id')
            ->groupBy('eh.cliente_id', 'c.CI', 'c.nombre', 'c.apellidos')
            ->orderByDesc('cantidad')
            ->limit($limit)
            ->get();
        return response()->json($clientes);
    }

    // Vehículos más frecuentes (usando modelo y relación para obtener propietario actual)
    public function vehiculosFrecuentes(Request $request)
    {
        $limit = $request->input('limit', 10);
        $vehiculos = \DB::table('estancias_historial as eh')
            ->select('eh.vehiculo_id', \DB::raw('COUNT(*) as cantidad'))
            ->groupBy('eh.vehiculo_id')
            ->orderByDesc('cantidad')
            ->limit($limit)
            ->get();

        $result = [];
        foreach ($vehiculos as $v) {
            $vehiculo = \App\Models\Vehiculo::find($v->vehiculo_id);
            $prop = $vehiculo ? $vehiculo->vehiculo_propietarios()->where('estado', 1)->first() : null;
            $cliente = $prop ? \App\Models\Cliente::where('CI', $prop->cliente_ci)->first() : null;
            $result[] = [
                'vehiculo_id' => $v->vehiculo_id,
                'placa' => $vehiculo ? $vehiculo->placa : '',
                'cantidad' => $v->cantidad,
                'propietario_CI' => $cliente ? $cliente->CI : '',
                'propietario_nombre' => $cliente ? $cliente->nombre : '',
                'propietario_apellidos' => $cliente ? $cliente->apellidos : '',
            ];
        }
        return response()->json($result);
    }

    // Informe de recaudación flexible: diario, mensual o entre fechas
    public function informeRecaudacion(Request $request)
    {
        $tipo = $request->input('tipo', 'diario'); // 'diario', 'mensual', 'rango'
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $query = \DB::table('pagos');

        if ($tipo === 'mensual') {
            $query = $query
                ->select(\DB::raw('DATE_FORMAT(fecha, "%Y-%m") as periodo'), \DB::raw('SUM(total_calculado) as total'))
                ->groupBy('periodo')
                ->orderBy('periodo');
        } elseif ($tipo === 'rango' && $desde && $hasta) {
            // Si desde y hasta son iguales, incluir todo el día
            if ($desde === $hasta) {
                $desdeCompleto = $desde . ' 00:00:00';
                $hastaCompleto = $hasta . ' 23:59:59';
                $query = $query
                    ->select(\DB::raw('SUM(total_calculado) as total'))
                    ->whereBetween('fecha', [$desdeCompleto, $hastaCompleto]);
            } else {
                $query = $query
                    ->select(\DB::raw('SUM(total_calculado) as total'))
                    ->whereBetween('fecha', [$desde, $hasta]);
            }
        } else { // diario por defecto
            if ($desde && $hasta) {
                $desdeCompleto = $desde . ' 00:00:00';
                $hastaCompleto = $hasta . ' 23:59:59';
                $query = $query
                    ->select(\DB::raw('DATE(fecha) as dia'), \DB::raw('SUM(total_calculado) as total'))
                    ->whereBetween('fecha', [$desdeCompleto, $hastaCompleto])
                    ->groupBy('dia')
                    ->orderBy('dia');
            } else {
                $query = $query
                    ->select(\DB::raw('DATE(fecha) as dia'), \DB::raw('SUM(total_calculado) as total'))
                    ->groupBy('dia')
                    ->orderBy('dia');
            }
        }

        $result = $query->get();
        return response()->json($result);
    }

    // Ocupación por hora
    public function ocupacionPorHora(Request $request)
    {
        $fecha = $request->input('fecha');
        $result = [];
        for ($h = 0; $h < 24; $h++) {
            $inicio = $fecha . ' ' . str_pad($h, 2, '0', STR_PAD_LEFT) . ':00:00';
            $fin = $fecha . ' ' . str_pad($h, 2, '0', STR_PAD_LEFT) . ':59:59';
            $ocupados = \DB::table('estancias_historial')
                ->where('ingreso', '<=', $fin)
                ->where('salida', '>=', $inicio)
                ->count();
            $result[] = ['hora' => $h, 'ocupados' => $ocupados];
        }
        return response()->json($result);
    }

    // Estancias nocturnas vs diurnas
    public function resumenNocturnoDiurno(Request $request)
    {
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $nocturnas = \DB::table('estancias_historial')
            ->where('aplica_nocturno', 1)
            ->whereBetween('ingreso', [$desde, $hasta])
            ->count();
        $diurnas = \DB::table('estancias_historial')
            ->where('aplica_nocturno', 0)
            ->whereBetween('ingreso', [$desde, $hasta])
            ->count();
        return response()->json(['nocturnas' => $nocturnas, 'diurnas' => $diurnas]);
    }

    // Duración promedio de estancia
    public function duracionPromedioEstancia(Request $request)
    {
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $estancias = \DB::table('estancias_historial')
            ->select(\DB::raw('AVG(TIMESTAMPDIFF(MINUTE, ingreso, salida)) as minutos_promedio'))
            ->whereBetween('ingreso', [$desde, $hasta])
            ->whereNotNull('salida')
            ->first();
        return response()->json($estancias);
    }

    // Informe de recaudación detallado
    public function informeRecaudacionDetallado(Request $request)
    {
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $desdeCompleto = $desde . ' 00:00:00';
        $hastaCompleto = $hasta . ' 23:59:59';

        // Paginación
        $page = max(1, (int) $request->input('page', 1));
        $perPage = max(1, min((int) $request->input('per_page', 50), 200));
        $query = \DB::table('pagos as p')
            ->join('estancias_historial as eh', 'p.estancia_historial_id', '=', 'eh.estancia_historial_id')
            ->join('vehiculos as v', 'eh.vehiculo_id', '=', 'v.vehiculo_id')
            ->join('clientes as c', 'eh.cliente_id', '=', 'c.cliente_id')
            ->leftJoin('metodos_pago as mp', 'p.metodo_pago_id', '=', 'mp.metodo_pago_id')
            ->leftJoin('usuarios as u', 'p.registrado_por_id', '=', 'u.usuario_id')
            ->whereBetween('p.fecha', [$desdeCompleto, $hastaCompleto])
            ->select(
                'eh.espacio_id',
                'eh.estancia_historial_id',
                'v.placa',
                'c.CI as cliente_CI',
                \DB::raw("CONCAT(c.nombre, ' ', c.apellidos) as cliente"),
                'p.importe',
                'p.rebaja',
                'p.total_calculado',
                'mp.nombre as metodo_pago',
                'eh.ingreso',
                'eh.salida',
                'u.nombre_usuario as usuario_despacho'
            );
        $total = $query->count();
        $detalles = $query->orderBy('p.fecha')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        // Totales por día
        $totalesPorDia = \DB::table('pagos')
            ->select(\DB::raw('DATE(fecha) as dia'),
                \DB::raw('SUM(importe) as total_importe'),
                \DB::raw('SUM(rebaja) as total_rebaja'),
                \DB::raw('SUM(total_calculado) as total_calculado'))
            ->whereBetween('fecha', [$desdeCompleto, $hastaCompleto])
            ->groupBy('dia')
            ->orderBy('dia')
            ->get();

        // Totales por método de pago
        $totalesPorMetodo = \DB::table('pagos as p')
            ->leftJoin('metodos_pago as mp', 'p.metodo_pago_id', '=', 'mp.metodo_pago_id')
            ->select('mp.nombre as metodo_pago', \DB::raw('SUM(p.total_calculado) as total'))
            ->whereBetween('p.fecha', [$desdeCompleto, $hastaCompleto])
            ->groupBy('mp.nombre')
            ->get();

        return response()->json([
            'detalles' => $detalles,
            'totalesPorDia' => $totalesPorDia,
            'totalesPorMetodo' => $totalesPorMetodo,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage
        ]);
    }
}
