<?php

namespace App\Http\Controllers;

use App\Models\TiposVehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile ;
class TiposVehiculosController // <-- extiende Controller
{
    public function index(Request $request)
    {
        $q = TiposVehiculo::query();

        // búsqueda opcional
        if ($search = trim((string) $request->get('q', ''))) {
            $q->where(function ($qq) use ($search) {
                $qq->where('nombre', 'like', "%{$search}%")
                   ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }

        // paginación opcional (default 50, tope 100)
        $perPage = (int) ($request->get('per_page', 50));
        $perPage = max(1, min($perPage, 100));

        return $q->orderBy('nombre')->paginate($perPage);
    }

    public function show($id)
    {
        $tv = TiposVehiculo::findOrFail($id);
        return response()->json($tv, 200);
    }
private function optimizarYGuardarImagen(\Illuminate\Http\UploadedFile $uploadedFile): string
{
    // Parámetros ajustables
    $MAX_LADO = 1600;   // px máximo por lado
    $MAX_KB   = 1200;   // si el original pesa más, bajamos más la calidad
    $QUALITY  = 85;     // calidad base para JPG/WEBP (PNG usa compresión 0-9)

    $originalExt = strtolower($uploadedFile->getClientOriginalExtension());
    $targetExt   = $originalExt === 'jpeg' ? 'jpg' : $originalExt;

    $fecha = \Carbon\Carbon::now()->format('dmy'); // p.ej. 150925
    $seq   = $this->nextSecuencia();               // 1000, 1001, ...
    $filename   = "imagen{$seq}{$fecha}.{$targetExt}";
    $diskPath   = "public/tipos_vehiculo/{$filename}";
    $publicPath = "storage/tipos_vehiculo/{$filename}";

    // Si es AVIF (o formato no soportado por tu extensión de imágenes), guarda directo sin procesar
    if ($targetExt === 'avif') {
        $uploadedFile->storeAs('public/tipos_vehiculo', $filename);
        return $publicPath;
    }

    try {
        // Requiere: composer require intervention/image
        // y en el controlador: use Intervention\Image\ImageManagerStatic as Image;
        $img = \Intervention\Image\ImageManagerStatic::make($uploadedFile->getRealPath())->orientate();

        // Redimensionar si excede el lado máximo
        if ($img->width() > $MAX_LADO || $img->height() > $MAX_LADO) {
            $img->resize($MAX_LADO, $MAX_LADO, function ($c) {
                $c->aspectRatio();
                $c->upsize();
            });
        }

        // Ajustar calidad si el archivo original es pesado
        $quality = ($uploadedFile->getSize() > $MAX_KB * 1024) ? 75 : $QUALITY;

        // Encode según formato
        if ($targetExt === 'png') {
            // Para PNG la “calidad” es nivel de compresión 0-9 (más alto = más comprimido)
            $img->encode('png', 8);
        } else {
            // jpg / webp, etc.
            $img->encode($targetExt, $quality);
        }

        // Guardar en disco 'public'
        \Illuminate\Support\Facades\Storage::put($diskPath, (string) $img);

        return $publicPath;
    } catch (\Throwable $e) {
        // Si algo falla al optimizar, guardar tal cual
        $uploadedFile->storeAs('public/tipos_vehiculo', $filename);
        return $publicPath;
    }
}


    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre'      => 'required|string|max:150',
            'descripcion' => 'nullable|string',
            'estado'      => 'nullable|boolean',
            'imagen'      => 'nullable|image|mimes:jpg,jpeg,png,webp,avif|max:4096',
        ]);

        $tv = new TiposVehiculo();
        $tv->nombre         = $data['nombre'];
        $tv->descripcion    = $data['descripcion'] ?? null;
        $tv->estado         = $data['estado'] ?? true;
        $tv->creado_en      = Carbon::now();
        $tv->actualizado_en = Carbon::now();

      if ($request->hasFile('imagen')) {
    // ↓ Usa tu función que reduce/optimiza y renombra antes de guardar
    $tv->imagen = $this->optimizarYGuardarImagen($request->file('imagen'));
}

        $tv->save();

        return response()->json($tv, 201);
    }

    public function update(Request $request, $id)
    {
        $tv = TiposVehiculo::findOrFail($id);

        $data = $request->validate([
            'nombre'      => 'sometimes|required|string|max:150',
            'descripcion' => 'nullable|string',
            'estado'      => 'nullable|boolean',
            'imagen'      => 'nullable|image|mimes:jpg,jpeg,png,webp,avif|max:4096',
        ]);

        if (array_key_exists('nombre', $data))      $tv->nombre      = $data['nombre'];
        if (array_key_exists('descripcion', $data)) $tv->descripcion = $data['descripcion'];
        if (array_key_exists('estado', $data))      $tv->estado      = $data['estado'];
        $tv->actualizado_en = Carbon::now();

    if ($request->hasFile('imagen')) {
    // ↓ No borra la anterior; solo guarda una nueva optimizada y actualiza la ruta
    $tv->imagen = $this->optimizarYGuardarImagen($request->file('imagen'));
}


        $tv->save();

        return response()->json($tv, 200);
    }

    private function guardarImagenRenombrada($uploadedFile): string
    {
        $ext   = strtolower($uploadedFile->getClientOriginalExtension());
        $fecha = Carbon::now()->format('dmy'); // p.ej. 150925
        $seq   = $this->nextSecuencia();       // 1000, 1001, 1002, ...

        $filename = "imagen{$seq}{$fecha}.{$ext}";
        $path = $uploadedFile->storeAs('public/tipos_vehiculo', $filename);

        return Str::replaceFirst('public/', 'storage/', $path);
    }

    private function nextSecuencia(): int
    {
        $max = 999;

        $rutas = TiposVehiculo::query()->whereNotNull('imagen')->pluck('imagen');
        foreach ($rutas as $ruta) {
            $base = basename($ruta);
            if (preg_match('/^imagen(\d+)\d{6}\.[a-z0-9]+$/i', $base, $m)) {
                $num = intval($m[1]);
                if ($num > $max) $max = $num;
            }
        }

        return $max + 1;
    }
}
