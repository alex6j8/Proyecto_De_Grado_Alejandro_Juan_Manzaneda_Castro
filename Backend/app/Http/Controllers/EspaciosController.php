<?php

namespace App\Http\Controllers;

use App\Models\Espacio;
use App\Models\Piso;
use Illuminate\Http\Request;
use Carbon\Carbon;

class EspaciosCanvasController
{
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

    // ⬇⬇⬇ AQUI CAMBIA: valida alta_rotacion 1..4 y escala
    public function store(Request $request)
    {
        $data = $request->validate([
            'piso_id'         => 'required|integer|exists:pisos,piso_id',
            'tipo_espacio_id' => 'required|integer|exists:tipos_vehiculo,tipo_vehiculo_id',
            'pos_x'           => 'required|numeric',
            'pos_y'           => 'required|numeric',
            'alta_rotacion'   => 'nullable|integer|in:1,2,3,4', // 1..4 (arriba,derecha,abajo,izquierda)
            'escala'          => 'nullable|numeric|min:0.5|max:3', // ajusta rangos a tu gusto
        ]);

        $pisoId = (int) $data['piso_id'];

        $e = new Espacio();
        $e->piso_id         = $pisoId;
        $e->tipo_espacio_id = (int) $data['tipo_espacio_id'];
        $e->nro_espacio     = $this->primerNumeroLibre($pisoId); // ← primer hueco libre SOLO activos
        $e->pos_x           = (float) $data['pos_x'];
        $e->pos_y           = (float) $data['pos_y'];
        $e->alta_rotacion   = (int)   ($data['alta_rotacion'] ?? 1);  // default 1 = arriba
        $e->escala          = array_key_exists('escala',$data) ? (float)$data['escala'] : 1.0;
        $e->estado          = 1;
        $e->creado_en       = Carbon::now();
        $e->actualizado_en  = Carbon::now();
        $e->save();

        $e->load(['tipos_vehiculo', 'piso']);
        return response()->json($e, 201);
    }

    // ⬇⬇⬇ AQUI CAMBIA: permitir actualizar también alta_rotacion y escala
    public function update(Request $request, $id)
    {
        $e = Espacio::findOrFail($id);

        $data = $request->validate([
            'pos_x'           => 'nullable|numeric',
            'pos_y'           => 'nullable|numeric',
            'tipo_espacio_id' => 'nullable|integer|exists:tipos_vehiculo,tipo_vehiculo_id',
            'alta_rotacion'   => 'nullable|integer|in:1,2,3,4',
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

    public function destroy($id)
    {
        $e = Espacio::findOrFail($id);
        $e->estado = 0;                // ← eliminado lógico
        $e->actualizado_en = Carbon::now();
        $e->save();

        return response()->json(['deleted' => true], 200);
    }

    private function primerNumeroLibre(int $pisoId): int
    {
        $usados = Espacio::query()
            ->where('piso_id', $pisoId)
            ->where('estado', 1)   // ← SOLO activos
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
