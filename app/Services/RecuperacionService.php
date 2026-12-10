<?php

require_once __DIR__ . '/../Security/Mailer.php';

class RecuperacionService
{
    private const MINUTOS_EXPIRACION = 15;
    private const ESPERA_SEGUNDOS = 60;
    private const MAX_POR_CORREO_HORA = 5;
    private const MAX_POR_IP_HORA = 15;
    private const MENSAJE_GENERICO_SOLICITUD = "Le enviamos un correo. Llegara en menos de 5 minutos; revise tambien la carpeta de correo no deseado. Si hay una cuenta con ese correo, incluye un codigo de 6 digitos valido por 15 minutos";
    private const MENSAJE_CODIGO_INVALIDO = "Codigo invalido o expirado";

    private UsuarioRepository $usuarios;
    private RecuperacionRepository $tokens;
    private RecuperacionValidator $validator;

    public function __construct(UsuarioRepository $usuarios, RecuperacionRepository $tokens, RecuperacionValidator $validator)
    {
        $this->usuarios = $usuarios;
        $this->tokens = $tokens;
        $this->validator = $validator;
    }

    public function solicitarCodigo(string $correo): array
    {
        $error = $this->validator->validarSolicitud($correo);
        if ($error !== null) {
            return ["status" => "error", "message" => $error];
        }

        // Siempre se envia un correo, exista o no la cuenta, y la respuesta es identica
        // (asi no se revela que correos estan registrados).
        $correoHash = hash('sha256', strtolower($correo));
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $espera = $this->tokens->segundosDesdeUltimoEnvio($correoHash);
        if ($espera !== null && $espera < self::ESPERA_SEGUNDOS) {
            return ["status" => "success", "message" => self::MENSAJE_GENERICO_SOLICITUD, "espera" => self::ESPERA_SEGUNDOS - $espera];
        }
        $enviados = $this->tokens->contarEnviosUltimaHora($correoHash, $ip);
        if ($enviados['correo'] >= self::MAX_POR_CORREO_HORA || $enviados['ip'] >= self::MAX_POR_IP_HORA) {
            return ["status" => "success", "message" => self::MENSAJE_GENERICO_SOLICITUD, "espera" => 600];
        }
        $this->tokens->registrarEnvio($correoHash, $ip);

        $usuario = $this->usuarios->buscarPorCorreo($correo);
        $codigoDev = null;

        if ($usuario !== null) {
            $codigo = str_pad((string) random_int(0, 999999), 6, "0", STR_PAD_LEFT);
            $tokenHash = hash('sha256', $codigo);
            $expiraEn = (new DateTime())->modify('+' . self::MINUTOS_EXPIRACION . ' minutes')->format('Y-m-d H:i:s');

            // Un solo token activo por usuario: cualquier codigo anterior sin usar queda invalidado.
            $this->tokens->invalidarActivosPorUsuario((int) $usuario['id']);
            $this->tokens->crearToken((int) $usuario['id'], $tokenHash, $expiraEn);

            if (!$this->enviarCorreo($usuario['correo'], $usuario['nombre'], $codigo)) {
                if (Mailer::modoDesarrollo()) {
                    // Equipo local sin servidor de correo: el codigo se muestra en pantalla (nunca en un servidor real).
                    $codigoDev = $codigo;
                } else {
                    // No dejar activo un codigo que el usuario no pudo recibir.
                    $this->tokens->invalidarActivosPorUsuario((int) $usuario['id']);
                }
            }
        } else {
            $this->enviarAvisoSinCuenta($correo);
        }

        $respuesta = ["status" => "success", "message" => self::MENSAJE_GENERICO_SOLICITUD, "espera" => self::ESPERA_SEGUNDOS];
        if ($codigoDev !== null) {
            $respuesta['codigo_dev'] = $codigoDev;
            $respuesta['message'] = 'Modo desarrollo: este equipo no tiene servidor de correo configurado, asi que el codigo se muestra aqui.';
        }
        return $respuesta;
    }

    public function confirmarNuevaContrasena(string $correo, string $codigo, string $nuevaContrasena): array
    {
        $error = $this->validator->validarConfirmacion($correo, $codigo, $nuevaContrasena);
        if ($error !== null) {
            return ["status" => "error", "message" => $error];
        }

        $usuario = $this->usuarios->buscarPorCorreo($correo);
        if ($usuario === null) {
            return ["status" => "error", "message" => self::MENSAJE_CODIGO_INVALIDO];
        }

        $tokenHash = hash('sha256', $codigo);
        $token = $this->tokens->buscarTokenValido((int) $usuario['id'], $tokenHash);
        if ($token === null) {
            return ["status" => "error", "message" => self::MENSAJE_CODIGO_INVALIDO];
        }

        $nuevoHash = password_hash($nuevaContrasena, PASSWORD_DEFAULT);
        $this->usuarios->actualizarContrasena((int) $usuario['id'], $nuevoHash);
        // Uso unico: el token queda marcado como usado inmediatamente despues del cambio exitoso.
        $this->tokens->marcarUsado((int) $token['id']);

        return ["status" => "success", "message" => "Contrasena actualizada correctamente"];
    }

    private function enviarAvisoSinCuenta(string $correo): void
    {
        $cuerpo = "Hola,\n\n"
            . "Alguien solicito recuperar una contrasena de DACHI con este correo, pero no existe una cuenta asociada a el.\n\n"
            . "Si fuiste tu, intenta con el correo con el que te registraste o crea una cuenta nueva en DACHI.\n"
            . "Si no fuiste tu, ignora este mensaje: nadie puede acceder a nada con el.";
        Mailer::enviar($correo, "Recuperacion de contrasena DACHI", $cuerpo);
    }

    private function enviarCorreo(string $correo, string $nombre, string $codigo): bool
    {
        $asunto = "Codigo de recuperacion DACHI";
        $cuerpo = "Hola " . $nombre . ",\n\n"
            . "Tu codigo de recuperacion es: " . $codigo . "\n"
            . "Este codigo vence en " . self::MINUTOS_EXPIRACION . " minutos y solo se puede usar una vez.\n\n"
            . "Si no solicitaste este cambio, ignora este mensaje.";

        return Mailer::enviar($correo, $asunto, $cuerpo);
    }
}
