<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CredencialesEmpleado extends Mailable
{
    use Queueable, SerializesModels;

    private string $nombre;
    private string $emailUsuario;
    private string $passwordTemporal;

    public function __construct(string $nombre, string $emailUsuario, string $passwordTemporal)
    {
        $this->nombre = $nombre;
        $this->emailUsuario = $emailUsuario;
        $this->passwordTemporal = $passwordTemporal;
    }

    public function build()
    {
        // HTML inline (sin Blade)
        $html = <<<HTML
<!doctype html>
<html>
  <body style="font-family: Arial, sans-serif; line-height:1.5;">
    <h2>¡Bienvenido, {$this->nombre}!</h2>
    <p>Tu cuenta ha sido creada/restaurada.</p>
    <p><strong>Usuario:</strong> {$this->emailUsuario}</p>
    <p><strong>Contraseña temporal:</strong> <code>{$this->passwordTemporal}</code></p>
    <p>Por seguridad, cámbiala en tu primer inicio de sesión.</p>
  </body>
</html>
HTML;

        // Parte de texto plano como fallback (sin Blade)
        $text = "Bienvenido, {$this->nombre}\n"
              . "Usuario: {$this->emailUsuario}\n"
              . "Contraseña temporal: {$this->passwordTemporal}\n"
              . "Cámbiala en tu primer inicio de sesión.";

        return $this->subject('Tus credenciales de acceso')
            ->html($html)
            ->withSymfonyMessage(function ($message) use ($text) {
                // Adjunta alternativa de solo texto sin requerir una vista
                $message->text($text);
            });
    }
}
