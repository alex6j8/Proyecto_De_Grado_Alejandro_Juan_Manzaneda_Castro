<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Espacio;
use App\Models\Cliente;
use App\Models\Vehiculo;
use App\Models\VehiculoPropietario;
use App\Models\EstanciasActiva;
use App\Models\EstanciasHistorial;
use App\Models\Tarifa;
use App\Models\Pago;

class IngresosController
{
    /**
     * GET /api/ingresos/espacios?piso_id=XX
     * Devuelve los espacios del piso con un flag "ocupado" (si hay estancia activa).
     */
    public function espacios(Request $request)
    {
        $pisoId = (int) $request->query('piso_id', 0);
        if ($pisoId <= 0) {
            return response()->json(['message' => 'piso_id requerido'], 422);
        }

        $rows = Espacio::query()
            ->with(['tipos_vehiculo'])
            ->where('piso_id', $pisoId)
            ->where('estado', 1)
            ->get()
            ->map(function ($e) {
                $ocupada = EstanciasActiva::where('espacio_id', $e->espacio_id)
                    ->where('estado', 1)
                    ->exists();
                return [
                    'espacio_id'     => $e->espacio_id,
                    'piso_id'        => $e->piso_id,
                    'nro_espacio'    => $e->nro_espacio,
                    'tipo_espacio_id'=> $e->tipo_espacio_id,
                    'pos_x'          => $e->pos_x,
                    'pos_y'          => $e->pos_y,
                    'alta_rotacion'  => $e->alta_rotacion,
                    'escala'         => $e->escala,
                    'estado'         => $e->estado,
                    'tipos_vehiculo' => $e->relationLoaded('tipos_vehiculo') ? $e->tipos_vehiculo : null,
                    'ocupado'        => $ocupada,
                ];
            })->values();

        return response()->json($rows);
    }

    /**
     * GET /api/ingresos/vehiculo-por-placa?placa=XXXX
     * Devuelve datos del vehículo y su propietario ACTIVO (vehiculo_propietario.estado=1 y fecha_fin null).
     */
    public function vehiculoPorPlaca(Request $request)
    {
        $placa = trim((string)$request->query('placa', ''));
        if ($placa === '') {
            return response()->json(['message' => 'placa requerida'], 422);
        }

        $vehiculo = Vehiculo::query()
            ->with(['modelo_vehiculo.marca_vehiculo','colore','tipos_vehiculo'])
            ->where('placa', $placa)
            ->first();

        if (!$vehiculo) {
            return response()->json(['found' => false]);
        }

        // Propietario activo por estado=1 y fecha_fin null
        $vp = VehiculoPropietario::query()
            ->with('cliente')
            ->where('vehiculo_id', $vehiculo->vehiculo_id)
            ->where('estado', 1)
            ->whereNull('fecha_fin')
            ->orderByDesc('fecha_inicio')
            ->first();
        // Listado completo para posibles decisiones del front
        $propietarios = VehiculoPropietario::query()
            ->with('cliente')
            ->where('vehiculo_id', $vehiculo->vehiculo_id)
            ->orderByDesc('fecha_inicio')
            ->get();

        // bandera si ya tiene una estancia activa
        $activa = EstanciasActiva::where('vehiculo_id', $vehiculo->vehiculo_id)
            ->where('estado', 1)
            ->first();
        if ($activa) {
            $activa->estancia_id = (string) $activa->estancia_id;
        }
        return response()->json([
            'found' => true,
            'vehiculo' => $vehiculo,
            'propietario' => $vp?->cliente,
            'propietarios' => $propietarios,
            'tiene_estancia_activa' => (bool) $activa,
            'estancia_activa' => $activa,
        ]);
    }

    /**
     * POST /api/ingresos
     * Crea (o reusa) cliente/vehículo y registra EstanciasActiva en un espacio libre.
     * Body esperado (flexible):
     * {
     *   espacio_id: number,
     *   aplica_nocturno?: boolean,
     *   ingreso?: datetime,
     *   recibido_por_id: number,
     *   // Cliente (nuevo o existente)
     *   cliente_id?: number,
     *   CI?: string,
     *   nombre?: string,
     *   apellidos?: string,
     *   telefono?: string,
     *   // Vehículo (nuevo o existente)
     *   vehiculo_id?: number,
     *   placa?: string,
     *   modelo_id?: number,
     *   tipo_vehiculo_id?: number,
     *   color_id?: number
     * }
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'estancia_id'       => 'nullable|string|unique:estancias_activas,estancia_id',
            'espacio_id'        => 'required|integer|exists:espacios,espacio_id',
            'aplica_nocturno'   => 'nullable|boolean',
            'ingreso'           => 'nullable|date',
            'recibido_por_id'   => 'required|integer|exists:usuarios,usuario_id',

            // Cliente
            'cliente_id'        => 'nullable|integer|exists:clientes,cliente_id',
            'CI'                => 'nullable|string',
            'nombre'            => 'nullable|string',
            'apellidos'         => 'nullable|string',
            'telefono'          => 'nullable|string',

            // Vehículo
            'vehiculo_id'       => 'nullable|integer|exists:vehiculos,vehiculo_id',
            'placa'             => 'nullable|string',
            'modelo_id'         => 'nullable|integer|exists:modelo_vehiculo,modelo_id',
            'tipo_vehiculo_id'  => 'nullable|integer|exists:tipos_vehiculo,tipo_vehiculo_id',
            'color_id'          => 'nullable|integer|exists:colores,color_id',
        ]);

        // Verificar que el espacio no esté ocupado
        $ocupado = EstanciasActiva::where('espacio_id', $data['espacio_id'])
            ->where('estado', 1)
            ->exists();
        if ($ocupado) {
            return response()->json(['message' => 'El espacio está ocupado'], 422);
        }

        // Transacción para consistencia
        $resultado = DB::transaction(function () use ($data) {
            // 1) Cliente: buscar por id o CI; crear si es nuevo
            $cliente = null;
            if (!empty($data['cliente_id'])) {
                $cliente = Cliente::find($data['cliente_id']);
            } elseif (!empty($data['CI'])) {
                $cliente = Cliente::where('CI', $data['CI'])->first();
            }
            if (!$cliente) {
                // Crear nuevo cliente si tenemos datos mínimos
                if (!empty($data['CI']) && !empty($data['nombre'])) {
                    $cliente = Cliente::create([
                        'CI'            => $data['CI'],
                        'nombre'        => $data['nombre'],
                        'apellidos'     => $data['apellidos'] ?? null,
                        'telefono'      => $data['telefono'] ?? null,
                        'cliente_desde' => Carbon::now(),
                        'estado'        => 1,
                        'creado_en'     => Carbon::now(),
                        'actualizado_en'=> Carbon::now(),
                    ]);
                } else {
                    abort(422, 'Datos insuficientes para crear cliente');
                }
            }

            // 2) Vehículo: por id o placa; crear si es nuevo
            $vehiculo = null;
            if (!empty($data['vehiculo_id'])) {
                $vehiculo = Vehiculo::find($data['vehiculo_id']);
            } elseif (!empty($data['placa'])) {
                $vehiculo = Vehiculo::where('placa', $data['placa'])->first();
            }
            if (!$vehiculo) {
                if (!empty($data['placa']) && !empty($data['modelo_id']) && !empty($data['tipo_vehiculo_id'])) {
                    $vehiculo = Vehiculo::create([
                        'placa'            => $data['placa'],
                        'modelo_id'        => $data['modelo_id'],
                        'tipo_vehiculo_id' => $data['tipo_vehiculo_id'],
                        'color_id'         => $data['color_id'] ?? null,
                        'estado'           => 1,
                        'creado_en'        => Carbon::now(),
                        'actualizado_en'   => Carbon::now(),
                    ]);
                } else {
                    abort(422, 'Datos insuficientes para crear vehículo');
                }
            } else {
                // Si llegó info de modelo/tipo/color, opcionalmente actualizar
                $payload = [];
                if (!empty($data['modelo_id'])) $payload['modelo_id'] = (int)$data['modelo_id'];
                if (!empty($data['tipo_vehiculo_id'])) $payload['tipo_vehiculo_id'] = (int)$data['tipo_vehiculo_id'];
                if (array_key_exists('color_id', $data)) $payload['color_id'] = $data['color_id'];
                if (!empty($payload)) {
                    $payload['actualizado_en'] = Carbon::now();
                    $vehiculo->update($payload);
                }
            }

            // 3) Bloquear si el vehiculo ya tiene estancia activa
            $yaActiva = EstanciasActiva::where('vehiculo_id', $vehiculo->vehiculo_id)
                ->where('estado', 1)
                ->exists();
            if ($yaActiva) {
                abort(422, 'El vehículo ya tiene una estancia activa');
            }

            // 4) Vincular propietario actual si no existe (vehiculo_propietario)
            $vp = VehiculoPropietario::where('vehiculo_id', $vehiculo->vehiculo_id)
                ->where('cliente_ci', $cliente->CI)
                ->whereNull('fecha_fin')
                ->where('estado', 1)
                ->first();
            if (!$vp) {
                $vp = VehiculoPropietario::create([
                    'vehiculo_id' => $vehiculo->vehiculo_id,
                    'cliente_ci' => $cliente->CI,
                    'fecha_inicio' => Carbon::now(),
                    'registrado_por_usuario' => (int)$data['recibido_por_id'],
                    'estado' => 1,
                    'creado_en' => Carbon::now(),
                    'actualizado_en' => Carbon::now(),
                ]);
            }

            // 5) Crear EstanciasActiva
            $estanciaPayload = [
                'vehiculo_id'     => $vehiculo->vehiculo_id,
                'cliente_id'      => $cliente->cliente_id,
                'espacio_id'      => (int)$data['espacio_id'],
                'ingreso'         => !empty($data['ingreso']) ? Carbon::parse($data['ingreso']) : Carbon::now(),
                'aplica_nocturno' => (bool)($data['aplica_nocturno'] ?? false),
                'recibido_por_id' => (int)$data['recibido_por_id'],
                'estado'          => 1,
                'creado_en'       => Carbon::now(),
                'actualizado_en'  => Carbon::now(),
            ];
            if (!empty($data['estancia_id'])) {
                $estanciaPayload['estancia_id'] = $data['estancia_id'];
            }
            $estancia = EstanciasActiva::create($estanciaPayload);

            return $estancia->load(['cliente','vehiculo','espacio']);
        });

        return response()->json($resultado, 201);
    }

    /**
     * GET /api/ingresos/estancia-activa-por-espacio?espacio_id=XX
     * Devuelve la estancia activa del espacio con cálculo de importe según tarifa vigente.
     */
public function estanciaActivaPorEspacio(Request $request)
{
    $espacioId = (int) $request->query('espacio_id', 0);
    if ($espacioId <= 0) {
        return response()->json(['message' => 'espacio_id requerido'], 422);
    }

    $estancia = EstanciasActiva::with([
        'vehiculo.modelo_vehiculo.marca_vehiculo',
        'vehiculo.colore',
        'vehiculo.tipos_vehiculo',
        'cliente',
        'espacio',
        'usuario'
    ])
    ->where('espacio_id', $espacioId)
    ->where('estado', 1)
    ->first();

    if (!$estancia) {
        return response()->json(['found' => false]);
    }

    // Forzar estancia_id como string
    $estancia->estancia_id = (string) $estancia->estancia_id;

    $calc = $this->calcularImporte(
        $estancia->vehiculo->tipo_vehiculo_id,
        $estancia->ingreso,
        now()
    );

    return response()->json([
        'found' => true,
        'estancia' => $estancia,
        'calculo' => $calc,
    ]);
}


    /**
     * POST /api/ingresos/checkout
     * Body: { estancia_id, metodo_pago_id, rebaja?, recibido_por_id }
     * Mueve a historial, crea pago y libera el espacio (elimina la estancia activa).
     */
    public function checkout(Request $request)
    {
        $data = $request->validate([
            'estancia_id'     => 'required|integer|exists:estancias_activas,estancia_id',
            'metodo_pago_id'  => 'required|integer|exists:metodos_pago,metodo_pago_id',
            'rebaja'          => 'nullable|numeric|min:0',
            'recibido_por_id' => 'required|integer|exists:usuarios,usuario_id',
        ]);

        $resultado = DB::transaction(function () use ($data) {
            $activa = EstanciasActiva::with(['vehiculo'])->findOrFail($data['estancia_id']);
            // Calcular importe
            $now   = Carbon::now();
            $calc  = $this->calcularImporte($activa->vehiculo->tipo_vehiculo_id, $activa->ingreso, $now);
            $importe = $calc['importe'];
            $rebaja  = max(0.0, (float)($data['rebaja'] ?? 0));
            $total   = max(0.0, round($importe - $rebaja, 2));

            // Mover a historial
            $hist = EstanciasHistorial::create([
                'estancia_historial_id' => (string) $activa->estancia_id,
                'vehiculo_id'     => $activa->vehiculo_id,
                'cliente_id'      => $activa->cliente_id,
                'espacio_id'      => $activa->espacio_id,
                'ingreso'         => $activa->ingreso,
                'salida'          => $now,
                'aplica_nocturno' => $activa->aplica_nocturno,
                'recibido_por_id' => $data['recibido_por_id'],
                'estado'          => 1,
                'creado_en'       => Carbon::now(),
                'actualizado_en'  => Carbon::now(),
            ]);

            // Crear pago
            $pago = Pago::create([
                'estancia_historial_id' => $hist->estancia_historial_id,
                'fecha'            => $now,
                'tipo_movimiento'  => 'PAGO',
                'valor_definido'   => $calc['precio_hora'] ?? null,
                'importe'          => $importe,
                'rebaja'           => $rebaja,
                'total_calculado'  => $total,
                'metodo_pago_id'   => (int)$data['metodo_pago_id'],
                'referencia_externa' => null,
                'registrado_por_id'  => (int)$data['recibido_por_id'],
                'creado_en'        => Carbon::now(),
            ]);

            // Eliminar estancia activa (libera espacio)
            $activa->delete();

            return [
                'historial' => $hist,
                'pago'      => $pago,
                'calculo'   => $calc,
            ];
        });

        return response()->json($resultado, 201);
    }

    private function calcularImporte(int $tipoVehiculoId, $ingreso, $salida): array
    {
        $ing = Carbon::parse($ingreso);
        $out = Carbon::parse($salida);
        if ($out->lte($ing)) {
            return [
                'minutos'        => 0,
                'tramos_15m'     => 0,
                'precio_hora'    => 0,
                'precio_15m'     => 0,
                'importe'        => 0,
                'ingreso'        => $ing,
                'salida'         => $out,
            ];
        }

        // Tarifa vigente para el tipo
        $tarifa = Tarifa::where('tipo_vehiculo_id', $tipoVehiculoId)
            ->where('estado', 1)
            ->orderByDesc('fecha_inicio')
            ->first();
        $precioHora = (float)($tarifa?->precio_por_hora ?? 4.0);
        $precioNoct = (float)($tarifa?->precio_nocturno ?? 0.0);
        $precio15   = $precioHora / 4.0;

        // Acumuladores: segundos facturables por bloques + total nocturno (flat)
        $secsBloques = 0;
        $totalNoct   = 0.0;

        $cursor = $ing->copy();
        while ($cursor->lt($out)) {
            $dayStart  = $cursor->copy()->startOfDay();
            $nextDay   = $dayStart->copy()->addDay();
            $from      = $cursor->gt($dayStart) ? $cursor->copy() : $dayStart->copy();
            $to        = $out->lt($nextDay) ? $out->copy() : $nextDay->copy();

            // Diurno: 08:00 - 21:00
            $diStart   = $dayStart->copy()->setTime(8, 0, 0);
            $diEnd     = $dayStart->copy()->setTime(21, 0, 0);
            $diFrom    = $from->gt($diStart) ? $from->copy() : $diStart->copy();
            $diTo      = $to->lt($diEnd) ? $to->copy() : $diEnd->copy();
            if ($diTo->gt($diFrom)) {
                $secsBloques += $diFrom->diffInSeconds($diTo);
            }

            // Nocturno: 21:00 - 08:00 (día siguiente)
            $noctStart = $dayStart->copy()->setTime(21, 0, 0);
            $noct03    = $nextDay->copy()->setTime(3, 0, 0);
            $noctEnd   = $nextDay->copy()->setTime(8, 0, 0);
            $nFrom     = $from->gt($noctStart) ? $from->copy() : $noctStart->copy();
            $nTo       = $to->lt($noctEnd) ? $to->copy() : $noctEnd->copy();
            if ($nTo->gt($nFrom)) {
                // Aplica tarifa nocturna solo si estuvo desde 21:00 hasta 03:00
                if ($ing->lte($noctStart) && $out->gte($noct03)) {
                    $totalNoct += $precioNoct;
                } else {
                    // De lo contrario, sigue cobrando por bloques también en la noche
                    $secsBloques += $nFrom->diffInSeconds($nTo);
                }
            }

            $cursor = $nextDay; // avanzar al siguiente día
        }

        // Bloques de 15 min continuos en todo el período diurno + nocturno no elegible
        $tramos = $secsBloques <= 0 ? 0 : (int) (floor($secsBloques / (15 * 60)) + 1);
        $importeBloques = (int) ceil($tramos * $precio15);
        $importe = (int) ceil($importeBloques + $totalNoct);

        return [
            'minutos'        => (int) floor($secsBloques / 60),
            'tramos_15m'     => $tramos,
            'precio_hora'    => $precioHora,
            'precio_15m'     => $precio15,
            'importe'        => $importe,
            'ingreso'        => $ing,
            'salida'         => $out,
        ];
    }
    public function checkoutCustom(Request $request)
{
    $data = $request->validate([
        'espacio_id'        => 'required|integer|exists:espacios,espacio_id',
        'despachado_por_id' => 'required|integer|exists:usuarios,usuario_id',
        'metodo_pago_id'    => 'required|integer|exists:metodos_pago,metodo_pago_id',
        'rebaja'            => 'nullable|numeric|min:0',
    ]);

    return DB::transaction(function () use ($data) {
        // Buscar la estancia activa en ese espacio
        $estancia = EstanciasActiva::where('espacio_id', $data['espacio_id'])
            ->where('estado', 1)
            ->first();

        if (!$estancia) {
            return response()->json(['message' => 'No se encontró estancia activa para este espacio'], 404);
        }

        $now = Carbon::now();
        // Calcular importe y totales
        $estancia = EstanciasActiva::with('vehiculo')->where('espacio_id', $data['espacio_id'])->where('estado',1)->first();
        $calc = $this->calcularImporte((int)$estancia->vehiculo->tipo_vehiculo_id, $estancia->ingreso, $now);
        $importe = $calc['importe'];
        $rebaja  = max(0.0, (float)($data['rebaja'] ?? 0));
        $total   = max(0.0, round($importe - $rebaja, 2));

        // Crear registro en historial
        $historial = EstanciasHistorial::create([
            'estancia_historial_id' => (string) $estancia->estancia_id,
            'vehiculo_id'      => $estancia->vehiculo_id,
            'cliente_id'       => $estancia->cliente_id,
            'espacio_id'       => $estancia->espacio_id,
            'ingreso'          => $estancia->ingreso,
            'salida'           => $now,
            'aplica_nocturno'  => $estancia->aplica_nocturno,
            'recibido_por_id'  => $estancia->recibido_por_id,
            'despachado_por_id'=> $data['despachado_por_id'],
            'estado'           => 1,
        ]);

        // Crear pago
        $pago = Pago::create([
            'estancia_historial_id' => $historial->estancia_historial_id,
            'fecha'            => $now,
            'tipo_movimiento'  => 'PAGO',
            'valor_definido'   => $calc['precio_hora'] ?? null,
            'importe'          => $importe,
            'rebaja'           => $rebaja,
            'total_calculado'  => $total,
            'metodo_pago_id'   => (int)$data['metodo_pago_id'],
            'referencia_externa' => null,
            'registrado_por_id'  => (int)$data['despachado_por_id'],
            'creado_en'        => Carbon::now(),
        ]);

        // Eliminar la estancia activa (libera el espacio)
        $estancia->delete();

        return response()->json([
            'message'   => 'Salida registrada correctamente',
            'historial' => $historial,
            'pago'      => $pago,
            'calculo'   => $calc,
        ]);
    });
}
}
