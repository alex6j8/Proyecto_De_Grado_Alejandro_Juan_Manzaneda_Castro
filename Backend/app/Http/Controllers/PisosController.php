<?php

namespace App\Http\Controllers;

use App\Models\Piso;
use Illuminate\Http\Request;

class PisosController
{
    // GET /pisos  (con paginación + búsqueda por q)
    public function index(Request $request)
    {
        $perPage = max(1, (int) $request->input('per_page', 50));
        $page    = max(1, (int) $request->input('page', 1));
        $q       = trim((string) $request->input('q', ''));

        $query = Piso::query();

        if ($q !== '') {
            $query->where(function ($qq) use ($q) {
                $qq->where('nombre', 'like', $q.'%')
                   ->orWhere('piso_id', $q);
            });
        }

        $total = $query->count();

        $data = $query->orderBy('piso_id', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        return response()->json([
            'data'     => $data,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
        ]);
    }

    // GET /pisos/{id}
    public function show($id)
    {
        $piso = Piso::find($id);
        if (!$piso) {
            return response()->json(['message' => 'Piso no encontrado'], 404);
        }
        return response()->json($piso);
    }

    // POST /pisos
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'estado' => ['nullable', 'integer', 'in:0,1'],
        ]);

        // estado por defecto = 1 (activo)
        $payload = [
            'nombre'         => $validated['nombre'],
            'estado'         => array_key_exists('estado', $validated) ? (int)$validated['estado'] : 1,
            'creado_en'      => now(),
            'actualizado_en' => now(),
        ];

        $piso = Piso::create($payload);

        return response()->json($piso, 201);
    }

    // PUT /pisos/{id}
    public function update(Request $request, $id)
    {
        $piso = Piso::find($id);
        if (!$piso) {
            return response()->json(['message' => 'Piso no encontrado'], 404);
        }

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'estado' => ['required', 'integer', 'in:0,1'],
        ]);

        $piso->update([
            'nombre'         => $validated['nombre'],
            'estado'         => (int)$validated['estado'],
            'actualizado_en' => now(),
        ]);

        return response()->json($piso);
    }

    // DELETE /pisos/{id}
    public function destroy($id)
    {
        $piso = Piso::find($id);
        if (!$piso) {
            return response()->json(['message' => 'Piso no encontrado'], 404);
        }

        $piso->delete();

        return response()->json(['message' => 'Piso eliminado con éxito']);
    }
}
