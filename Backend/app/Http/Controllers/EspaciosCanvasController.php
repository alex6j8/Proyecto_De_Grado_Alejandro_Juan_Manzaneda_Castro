<?php

namespace App\Http\Controllers;

use App\Models\Espacio;
use App\Models\Piso;
use Illuminate\Http\Request;
use Carbon\Carbon;

class EspaciosCanvasController
{
    /**
     * GET /api/canvas/espacios?piso_id=XX&include=tipos_vehiculo
     * - Muestra los espacios del piso elegido (por defecto solo activos).
     * - ?show_inactive=1 para incluir inactivos.
     */
    public function index(Request $request)
    {
        $pisoId = (int) $request->query('piso_id', 0);
        if ($pisoId <= 0 || !Piso::where('piso_id', $pisoId)->exists()) {
            return response()->json(['message' => 'piso_id requerido o inválido'], 422);
        }

        $showInactive = filter_var($request->query('show_inactive', false), FILTER_VALIDATE_BOOLEAN);
        $includes = collect(explode(',', (string) $request->get('include', '')))
            ->map(fn($s) => trim($s))
            ->filter()
            ->intersect(['piso','tipos_vehiculo'])
            ->values()
            ->all();

        $q = Espacio::query()->where('piso_id', $pisoId);
        if (!$showInactive) $q->where('estado', 1);
        if (!empty($includes)) $q->with($includes);

        return $q->orderBy('nro_espacio')->get();
    }

    /**
     * POST /api/canvas/espacios
     * Crea un espacio en el piso (estado=1) con nro_espacio = primer hueco libre (1,2,3,...).
     * Body: { piso_id, tipo_espacio_id, pos_x, pos_y, alta_rotacion(1..4)?, escala(0.5..3)? }
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'piso_id'         => 'required|integer|exists:pisos,piso_id',
            'tipo_espacio_id' => 'required|integer|exists:tipos_vehiculo,tipo_vehiculo_id',
            'pos_x'           => 'required|numeric',
            'pos_y'           => 'required|numeric',
            // Usamos alta_rotacion como orientación: 1=arriba,2=derecha,3=abajo,4=izquierda
            'alta_rotacion'   => 'nullable|integer|in:1,2,3,4',
            // Escala visual del ítem en el lienzo
            'escala'          => 'nullable|numeric|min:0.5|max:3',
        ]);

        $pisoId = (int) $data['piso_id'];
        // Reusar número libre si ya existe un registro inactivo con ese nro_espacio (evita choque de índice único)
        $nroLibre = $this->primerNumeroLibre($pisoId);
        $reutilizable = Espacio::where('piso_id', $pisoId)->where('nro_espacio', $nroLibre)->first();
        if ($reutilizable) {
            $reutilizable->tipo_espacio_id = (int) $data['tipo_espacio_id'];
            $reutilizable->pos_x           = (float) $data['pos_x'];
            $reutilizable->pos_y           = (float) $data['pos_y'];
            $reutilizable->alta_rotacion   = (int)  ($data['alta_rotacion'] ?? 1);
            if (array_key_exists('escala', $data)) {
                $reutilizable->escala      = (float) $data['escala'];
            }
            $reutilizable->estado          = 1;
            $reutilizable->actualizado_en  = Carbon::now();
            $reutilizable->save();

            $reutilizable->load(['tipos_vehiculo', 'piso']);
            return response()->json($reutilizable, 201);
        }

        $e = new Espacio();
        $e->piso_id         = $pisoId;
        $e->tipo_espacio_id = (int) $data['tipo_espacio_id'];
        $e->nro_espacio     = $this->primerNumeroLibre($pisoId); // 👈 numeración automática
        $e->pos_x           = (float) $data['pos_x'];
        $e->pos_y           = (float) $data['pos_y'];
        $e->alta_rotacion   = (int)  ($data['alta_rotacion'] ?? 1); // orientación por defecto: arriba
        if (array_key_exists('escala', $data)) {
            $e->escala      = (float) $data['escala'];
        }
        $e->estado          = 1; // activo
        $e->creado_en       = Carbon::now();
        $e->actualizado_en  = Carbon::now();
        $e->save();

        // devolver con relación para que el front pinte imagen/nombre
        $e->load(['tipos_vehiculo', 'piso']);

        return response()->json($e, 201);
    }

    /**
     * PUT /api/canvas/espacios/{id}
     * Actualiza posición (pos_x,pos_y) y/o tipo_espacio_id, alta_rotacion, estado (si lo envías).
     */
    public function update(Request $request, $id)
    {
        $e = Espacio::findOrFail($id);

        $data = $request->validate([
            'pos_x'           => 'nullable|numeric',
            'pos_y'           => 'nullable|numeric',
            'tipo_espacio_id' => 'nullable|integer|exists:tipos_vehiculo,tipo_vehiculo_id',
            // orientación 1..4
            'alta_rotacion'   => 'nullable|integer|in:1,2,3,4',
            // escala 0.5..3
            'escala'          => 'nullable|numeric|min:0.5|max:3',
            'estado'          => 'nullable|integer|in:0,1',
        ]);

        if (array_key_exists('pos_x', $data))           $e->pos_x = $data['pos_x'] !== null ? (float)$data['pos_x'] : $e->pos_x;
        if (array_key_exists('pos_y', $data))           $e->pos_y = $data['pos_y'] !== null ? (float)$data['pos_y'] : $e->pos_y;
        if (array_key_exists('tipo_espacio_id', $data)) $e->tipo_espacio_id = (int)$data['tipo_espacio_id'];
        if (array_key_exists('alta_rotacion', $data))   $e->alta_rotacion   = (int)$data['alta_rotacion'];
        if (array_key_exists('escala', $data))          $e->escala          = (float)$data['escala'];
        if (array_key_exists('estado', $data))          $e->estado          = (int)$data['estado'];

        $e->actualizado_en = Carbon::now();
        $e->save();

        $e->load(['tipos_vehiculo', 'piso']);
        return response()->json($e, 200);
    }

    /**
     * DELETE (lógico) /api/canvas/espacios/{id}
     * Marca como inactivo (estado=0).
     */
    public function destroy($id)
    {
        $e = Espacio::findOrFail($id);
        $e->estado = 0;
        $e->actualizado_en = Carbon::now();
        $e->save();

        return response()->json(['deleted' => true], 200);
    }

    /**
     * Calcula el primer número libre (1..N) para el piso dado,
     * considerando SOLO espacios activos (estado=1).
     */
    private function primerNumeroLibre(int $pisoId): int
    {
        $usados = Espacio::query()
            ->where('piso_id', $pisoId)
            ->where('estado', 1)
            ->pluck('nro_espacio')
            ->map(fn($v) => (int)$v)
            ->sort()
            ->values()
            ->all();

        $i = 1;
        foreach ($usados as $n) {
            if ($n > $i) break;
            if ($n === $i) $i++;
        }
        return $i;
    }
}
