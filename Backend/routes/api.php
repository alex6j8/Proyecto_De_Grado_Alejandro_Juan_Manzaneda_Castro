<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClientesController;
use App\Http\Controllers\EstanciasController;
use App\Http\Controllers\EspaciosController;
use App\Http\Controllers\VehiculosController;
use App\Http\Controllers\TarifasController;
use App\Http\Controllers\TiposVehiculosController;
use App\Http\Controllers\MetodosPagoController;
use App\Http\Controllers\MarcaVehiculosController;
use App\Http\Controllers\ModeloVehiculosController;
use App\Http\Controllers\EstanciasHistorialController;
use App\Http\Controllers\EstanciasActivasController;
use App\Http\Controllers\UsuariosController;
use App\Http\Controllers\ColoresController;
use App\Http\Controllers\PisosController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\EspaciosCanvasController;
use App\Http\Controllers\IngresosController;
use App\Http\Controllers\ReportesController;
use App\Http\Controllers\VehiculoPropietarioController;
use App\Http\Controllers\SensorController;
use App\Http\Controllers\DashboardController;
use Illuminate\Routing\Middleware\ThrottleRequests;

use Illuminate\Support\Facades\Mail;
use App\Mail\CredencialesEmpleado;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/



Route::post('reportes/ingresos-por-fecha', [ReportesController::class, 'ingresosPorFecha']);
Route::post('reportes/salidas-por-fecha', [ReportesController::class, 'salidasPorFecha']);
Route::post('reportes/pagos-por-fecha', [ReportesController::class, 'pagosPorFecha']);
Route::get('reportes/ocupacion-actual', [ReportesController::class, 'ocupacionActual']);
Route::post('reportes/ingresos-por-usuario', [ReportesController::class, 'ingresosPorUsuario']);

Route::get('reportes/clientes-frecuentes', [ReportesController::class, 'clientesFrecuentes']);
Route::get('reportes/vehiculos-frecuentes', [ReportesController::class, 'vehiculosFrecuentes']);
Route::post('reportes/recaudacion-diaria', [ReportesController::class, 'recaudacionDiaria']);
Route::post('reportes/ocupacion-por-hora', [ReportesController::class, 'ocupacionPorHora']);
Route::post('reportes/resumen-nocturno-diurno', [ReportesController::class, 'resumenNocturnoDiurno']);
Route::post('reportes/duracion-promedio-estancia', [ReportesController::class, 'duracionPromedioEstancia']);
Route::post('reportes/informe-recaudacion', [ReportesController::class, 'informeRecaudacion']);
Route::post('reportes/recaudacion-detallado', [ReportesController::class, 'informeRecaudacionDetallado']);
Route::post('reportes/recaudacion-mensual', [ReportesController::class, 'recaudacionMensual']);
Route::post('reportes/ingresos-por-mes', [ReportesController::class, 'ingresosPorMes']);
Route::get('reportes/distribucion-tipos-vehiculo', [ReportesController::class, 'distribucionTiposVehiculo']);


Route::get('/health/mail', function () {
    try {
        Mail::raw('ping', fn($m) => $m->to('manzaneda098@gmail.com')->subject('Ping SMTP'));
        return 'OK';
    } catch (\Throwable $e) {
        return response('MAIL ERROR: '.$e->getMessage(), 500);
    }
});
Route::post('/ingresos/checkout-custom', [IngresosController::class, 'checkoutCustom']);

Route::get('/ingresos/estancia-activa-por-espacio', [IngresosController::class, 'estanciaActivaPorEspacio']);
Route::post('/login',  [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->get('/user',   [AuthController::class, 'user']);
Route::middleware('auth:sanctum')->post('/logout',[AuthController::class, 'logout']);

// --- Nuevos (buscador por email y cambio de contraseña por email) ---
Route::middleware('auth:sanctum')->get('/usuario/by-email', [AuthController::class, 'findByEmail']);
Route::post('/verify-mfa', [AuthController::class, 'verifyMfa']);
// Si prefieres POST (coherente con tu /logout), usa POST:
Route::middleware('auth:sanctum')->post('/usuario/password-by-email', [AuthController::class, 'updatePasswordByEmail']);

// (opcional) Si además quieres permitir al propio usuario cambiar su password:
Route::middleware('auth:sanctum')->post('/change-password', [AuthController::class, 'changePassword']);
Route::middleware('auth:sanctum')->post('/change-password-first', [AuthController::class, 'changePasswordFirst']);
// Password reset (token por correo)
Route::post('/password/forgot', [PasswordResetController::class, 'sendResetLink']);
Route::post('/password/reset', [PasswordResetController::class, 'reset']);


Route::apiResource('pisos', PisosController::class)->only([
    'index','show','store','update','destroy'
]);
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::post('/usuarios', [UsuariosController::class, 'store']);
    Route::delete('/usuarios/{id}', [UsuariosController::class, 'destroy']);
});

Route::prefix('canvas')->group(function () {
    Route::get('espacios',        [EspaciosCanvasController::class, 'index']);
    Route::post('espacios',       [EspaciosCanvasController::class, 'store']);
    Route::put('espacios/{id}',   [EspaciosCanvasController::class, 'update']);
    Route::delete('espacios/{id}',[EspaciosCanvasController::class, 'destroy']);
});



Route::prefix('usuarios')->group(function () {
    Route::get('/',            [UsuariosController::class, 'index']);
    Route::get('/{id}',        [UsuariosController::class, 'show']);
    Route::post('/',           [UsuariosController::class, 'store']);
    Route::put('/{id}',        [UsuariosController::class, 'update']);
    Route::delete('/{id}',     [UsuariosController::class, 'destroy']); // eliminado lógico
    Route::post('/{id}/reset-password', [UsuariosController::class, 'resetPassword']); // restaurar contraseña
});
Route::get('/usuarios/inactivos', [UsuariosController::class, 'indexinactivos']); // usuarios inactivos

// Cliente Routes
Route::get('/clientes',[ClientesController::class, 'index']);
Route::post('/clientes',       [ClientesController::class, 'store']);
Route::get('/clientes/{id}',   [ClientesController::class, 'show']);
Route::get('/clientesci/{id}',   [ClientesController::class, 'findByCI']);

Route::put('/clientes/{id}',   [ClientesController::class, 'update']);
Route::delete('/clientes/{id}',[ClientesController::class, 'destroy']);
//Route::apiResource('clientes', ClientesController::class);
// Estancia Routes
Route::get('/estancias', [EstanciasController::class, 'index']);
Route::post('/estancias', [EstanciasController::class, 'store']);
Route::get('/estancias/{id}', [EstanciasController::class, 'show']);
Route::put('/estancias/{id}', [EstanciasController::class, 'update']);
Route::delete('/estancias/{id}', [EstanciasController::class, 'destroy']);

// Espacio Routes
Route::get('/espacios', [EspaciosController::class, 'index']);
Route::post('/espacios', [EspaciosController::class, 'store']);
Route::get('/espacios/{id}', [EspaciosController::class, 'show']);
Route::put('/espacios/{id}', [EspaciosController::class, 'update']);
Route::delete('/espacios/{id}', [EspaciosController::class, 'destroy']);

// Vehiculo Routes
Route::get('/vehiculos',        [VehiculosController::class, 'index']);
Route::post('/vehiculos',       [VehiculosController::class, 'store']);
Route::get('/vehiculos/{id}',   [VehiculosController::class, 'show']);
Route::put('/vehiculos/{id}',   [VehiculosController::class, 'update']);
Route::delete('/vehiculos/{id}',[VehiculosController::class, 'destroy']);

// Tarifa Routes
Route::get('/tarifas',              [TarifasController::class, 'index']);
Route::post('/tarifas',             [TarifasController::class, 'store']);
Route::get('/tarifas/{id}',         [TarifasController::class, 'show']);
Route::put('/tarifas/{id}',         [TarifasController::class, 'update']);
Route::delete('/tarifas/{id}',      [TarifasController::class, 'destroy']);
Route::get('/tarifastipo/{id}',         [TarifasController::class, 'findByTipoVehiculo']);


// TiposVehiculo Routes
Route::get('/tipos-vehiculos',        [TiposVehiculosController::class, 'index']);
Route::post('/tipos-vehiculos',       [TiposVehiculosController::class, 'store']);
Route::get('/tipos-vehiculos/{id}',   [TiposVehiculosController::class, 'show']);
Route::put('/tipos-vehiculos/{id}',   [TiposVehiculosController::class, 'update']);
Route::delete('/tipos-vehiculos/{id}',[TiposVehiculosController::class, 'destroy']);
// Colores
Route::get('/colores', [ColoresController::class, 'index']);
Route::get('/colores/{id}', [ColoresController::class, 'show']);
Route::post('/colores', [ColoresController::class, 'store']);
Route::put('/colores/{id}', [ColoresController::class, 'update']);
Route::delete('/colores/{id}', [ColoresController::class, 'destroy']);
// MetodosPago Routes
Route::get('/metodos-pago',        [MetodosPagoController::class, 'index']);
Route::post('/metodos-pago',       [MetodosPagoController::class, 'store']);
Route::get('/metodos-pago/{id}',   [MetodosPagoController::class, 'show']);
Route::put('/metodos-pago/{id}',   [MetodosPagoController::class, 'update']);
Route::delete('/metodos-pago/{id}',[MetodosPagoController::class, 'destroy']);

// MarcaVehiculos Routes
Route::get('/marca-vehiculos',        [MarcaVehiculosController::class, 'index']);
Route::post('/marca-vehiculos',       [MarcaVehiculosController::class, 'store']);
Route::get('/marca-vehiculos/{id}',   [MarcaVehiculosController::class, 'show']);
Route::put('/marca-vehiculos/{id}',   [MarcaVehiculosController::class, 'update']);
Route::delete('/marca-vehiculos/{id}',[MarcaVehiculosController::class, 'destroy']);

// ModeloVehiculos Routes
Route::get('/modelo-vehiculos',        [ModeloVehiculosController::class, 'index']);
Route::post('/modelo-vehiculos',       [ModeloVehiculosController::class, 'store']);
Route::get('/modelo-vehiculos/{id}',   [ModeloVehiculosController::class, 'show']);
Route::put('/modelo-vehiculos/{id}',   [ModeloVehiculosController::class, 'update']);
Route::delete('/modelo-vehiculos/{id}',[ModeloVehiculosController::class, 'destroy']);

// EstanciasHistorial Routes
Route::get('/estancias-historial',        [EstanciasHistorialController::class, 'index']);
Route::post('/estancias-historial',       [EstanciasHistorialController::class, 'store']);
Route::get('/estancias-historial/{id}',   [EstanciasHistorialController::class, 'show']);
Route::put('/estancias-historial/{id}',   [EstanciasHistorialController::class, 'update']);
Route::delete('/estancias-historial/{id}',[EstanciasHistorialController::class, 'destroy']);

// EstanciasActivas Routes
Route::get('/estancias-activas',        [EstanciasActivasController::class, 'index']);
Route::post('/estancias-activas',       [EstanciasActivasController::class, 'store']);
Route::get('/estancias-activas/{id}',   [EstanciasActivasController::class, 'show']);
Route::put('/estancias-activas/{id}',   [EstanciasActivasController::class, 'update']);
Route::delete('/estancias-activas/{id}',[EstanciasActivasController::class, 'destroy']);

// Ingresos (orquestación: cliente/vehículo + estancia activa)
Route::get('/ingresos/espacios', [IngresosController::class, 'espacios']);
Route::post('/ingresos',          [IngresosController::class, 'store']);
Route::get('/ingresos/vehiculo-por-placa', [IngresosController::class, 'vehiculoPorPlaca']);
Route::get('/ingresos/estancia-activa-por-espacio', [IngresosController::class, 'estanciaActivaPorEspacio']);
Route::post('/ingresos/checkout', [IngresosController::class, 'checkout']);
Route::post('/vehiculo-propietario/cambio-dueno', [VehiculoPropietarioController::class, 'cambioDueno']);
Route::get('/vehiculo-propietario/dueno-actual/{placa}', [VehiculoPropietarioController::class, 'duenoActual']);
Route::get('/clientes/by-ci/{ci}', [VehiculoPropietarioController::class, 'clientePorCI']);

// Sensores: throttle personalizado para alto volumen (sin throttle:api por defecto)
Route::middleware('sensores')
    ->withoutMiddleware([ThrottleRequests::class])
    ->group(function () {
    Route::post('sensores/heartbeat', [SensorController::class, 'heartbeat']);
    Route::get('sensores', [SensorController::class, 'index']);
    Route::get('sensores/historial/{sensor_id}', [SensorController::class, 'historial']);
});

// Asignar espacio a sensor
Route::put('sensores/{sensor_id}/asignar', [SensorController::class, 'asignarEspacio']);



Route::middleware('auth:sanctum')->get('/dashboard/summary',[DashboardController::class, 'summary']);
Route::middleware('auth:sanctum')->get('/dashboard/hourly',[DashboardController::class, 'hourly']);
Route::middleware('auth:sanctum')->get('/dashboard/peaks',[DashboardController::class, 'peaks']);
Route::middleware('auth:sanctum')->get('/dashboard/heatmap',[DashboardController::class, 'heatmap']);

