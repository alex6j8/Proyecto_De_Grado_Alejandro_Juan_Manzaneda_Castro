<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
  public function boot(): void
    {
        // Generar URL del email de reseteo apuntando al frontend (SPA)
        ResetPassword::createUrlUsing(function ($notifiable, string $token) {
            $frontend = config('app.frontend_url', 'http://localhost:3000');
            $email = urlencode($notifiable->email ?? '');
            return rtrim($frontend, '/') . "/restablecer?token={$token}&email={$email}";
        });

        // Solo cuando exista DBAL (dev) y la conexión sea MySQL
        try {
            $conn = DB::connection(); // conexión por defecto
            $platform = $conn->getDoctrineSchemaManager()->getDatabasePlatform();

            // Mapea tipos nativos de MySQL que DBAL no conoce por defecto
            $platform->registerDoctrineTypeMapping('enum', 'string');
            $platform->registerDoctrineTypeMapping('set', 'string'); // opcional, por si acaso
        } catch (\Throwable $e) {
            // Ignora en producción si no está DBAL instalado
        }
    }
}
