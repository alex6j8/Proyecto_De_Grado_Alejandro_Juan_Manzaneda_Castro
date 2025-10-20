<?php

namespace App\Http\Controllers;

use App\Models\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VehiculosController
{
    // GET /vehiculos
    public function index(Request $request)
{
    $perPage = (int) $request->query('per_page', 10);
    $q       = trim((string) $request->query('q', ''));

    $query = Vehiculo::query()
        ->select(['vehiculo_id','placa','modelo_id','tipo_vehiculo_id','color_id','estado','creado_en','actualizado_en'])
        ->with([
            'colore:color_id,nombre',
            'tipos_vehiculo:tipo_vehiculo_id,nombre',
            'modelo_vehiculo:modelo_id,marca_id,nombre',
            'modelo_vehiculo.marca_vehiculo:marca_id,nombre',
        ]);

    if ($q !== '') {
        // Solo sugerir placas que comiencen con el texto ingresado
        $query->where('placa', 'like', "{$q}%");
    }

    $vehiculos = $query->orderBy('vehiculo_id','desc')->paginate($perPage);

    // normaliza respuesta (sin $appends)
    $vehiculos->getCollection()->transform(function ($v) {
        return [
            'vehiculo_id'     => $v->vehiculo_id,
            'placa'           => $v->placa,
            'modelo_id'       => $v->modelo_id,
            'tipo_vehiculo_id'=> $v->tipo_vehiculo_id,
            'color_id'        => $v->color_id,
            'estado'          => $v->estado,
            'creado_en'       => $v->creado_en,
            'actualizado_en'  => $v->actualizado_en,
            'modelo_nombre'   => $v->modelo_vehiculo?->nombre,
            'marca_nombre'    => $v->modelo_vehiculo?->marca_vehiculo?->nombre,
            'tipo_nombre'     => $v->tipos_vehiculo?->nombre,
            'color_nombre'    => $v->colore?->nombre,
        ];
    });

    return response()->json($vehiculos);
}


    // GET /vehiculos/{id}
    public function show(Request $request, $id)
    {
        $includes = collect(explode(',', (string)$request->query('include', '')))
            ->map(fn($s) => trim($s))
            ->filter()
            ->values()
            ->all();

        $vehiculo = Vehiculo::query()
            ->select(['vehiculo_id','placa','modelo_id','tipo_vehiculo_id','color_id','estado','creado_en','actualizado_en'])
            ->when(!empty($includes), fn($qq) => $qq->with($includes))
            ->find($id);

        if (!$vehiculo) {
            return response()->json(['message' => 'Vehículo no encontrado'], 404);
        }

        return response()->json($vehiculo);
    }

    // POST /vehiculos
    public function store(Request $request)
    {
        $data = $request->validate([
            'placa' => ['required','string','max:20','unique:vehiculos,placa'],
            'modelo_id' => ['required','integer','exists:modelo_vehiculo,modelo_id'],
            'tipo_vehiculo_id' => ['required','integer','exists:tipos_vehiculo,tipo_vehiculo_id'],
            'color_id' => ['nullable','integer','exists:colores,color_id'],
            'estado' => ['required','integer','in:0,1'],
        ]);

        $vehiculo = Vehiculo::create($data);

        // si quieres devolver relaciones, permite include también en create
        $includes = collect(explode(',', (string)$request->query('include', '')))
            ->map(fn($s) => trim($s))
            ->filter()
            ->values()
            ->all();
        if (!empty($includes)) {
            $vehiculo->load($includes);
        }

        return response()->json($vehiculo, 201);
    }

    // PUT /vehiculos/{id}
    public function update(Request $request, $id)
    {
        $vehiculo = Vehiculo::find($id);

        if (!$vehiculo) {
            return response()->json(['message' => 'Vehículo no encontrado'], 404);
        }

        $data = $request->validate([
            'placa' => [
                'required','string','max:20',
                Rule::unique('vehiculos','placa')->ignore($vehiculo->vehiculo_id, 'vehiculo_id')
            ],
            'modelo_id' => ['required','integer','exists:modelo_vehiculo,modelo_id'],
            'tipo_vehiculo_id' => ['required','integer','exists:tipos_vehiculo,tipo_vehiculo_id'],
            'color_id' => ['nullable','integer','exists:colores,color_id'],
            'estado' => ['required','integer','in:0,1'],
        ]);

        $vehiculo->update($data);

        $includes = collect(explode(',', (string)$request->query('include', '')))
            ->map(fn($s) => trim($s))
            ->filter()
            ->values()
            ->all();
        if (!empty($includes)) {
            $vehiculo->load($includes);
        }

        return response()->json($vehiculo);
    }

    // DELETE /vehiculos/{id}
    public function destroy($id)
    {
        $vehiculo = Vehiculo::find($id);

        if (!$vehiculo) {
            return response()->json(['message' => 'Vehículo no encontrado'], 404);
        }

        try {
            $vehiculo->delete();
            return response()->json(['message' => 'Vehículo eliminado con éxito']);
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json([
                'message' => 'No se puede eliminar el vehículo porque está relacionado con otros registros.',
                'error' => $e->getMessage()
            ], 409);
        }
    }
    public function estanciaActivaPorEspacio(Request $request)
{
    $espacioId = (int)$request->query('espacio_id', 0);
    if ($espacioId <= 0) return response()->json(['message' => 'espacio_id requerido'], 422);

    $estancia = EstanciasActiva::with(['vehiculo.modelo_vehiculo.marca_vehiculo','vehiculo.colore','vehiculo.tipos_vehiculo','cliente'])
        ->where('espacio_id', $espacioId)
        ->where('estado', 1)
        ->first();
    if (!$estancia) return response()->json(['found' => false]);

    $calc = $this->calcularImporte($estancia->vehiculo->tipo_vehiculo_id, $estancia->ingreso, Carbon::now());

    return response()->json([
        'found' => true,
        'estancia' => $estancia,
        'calculo' => $calc,
    ]);
}

}
