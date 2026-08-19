<?php

require_once __DIR__ . '/../Repositories/SecurityRepository.php';
require_once __DIR__ . '/Bootstrap.php';

/**
 * Fase 2 - Proteccion de login: rate limiting y lockout escalonado.
 *
 * Doble bucket en login_attempts (uno por cuenta y otro por IP) con
 * bloqueo temporal y CAPTCHA adaptativo. No modifica la logica de negocio:
 * AuthService guarda el mismo contrato; este servicio lo envuelve desde
 * el punto de entrada (index.php).
 *
 * Flujo por intento:
 *   $p = new LoginProtector();
 *   $previo = $p->revisarAntes($correo);      // 1) bloquear antes de gastar trabajo
 *   if (!$previo['permitido']) { respondemejado; }
 *   $resp = AuthController::handle([...]);      // 2) logica de negocio intacta
 *   $resp = $p->procesarResultado($resp, $correo); // 3) contabilizar exito/fallo
 */
class LoginProtector
{
    private SecurityRepository $repo;
    private array $config;
    private string $ip;

    public function __construct()
    {
        $this->repo = new SecurityRepository();
        $this->config = SecurityBootstrap::config()['login'];
        $this->ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    // ---------------------------------------------------------------
    // 1) Antes de intentar el login
    // ---------------------------------------------------------------

    public function revisarAntes(string $correo): array
    {
        try {
            $ventana = (int) $this->config['window_minutes'] * 60;
            $max = (int) $this->config['max_attempts'];

            $fallosCuenta = $this->repo->intentosContar($this->bucketCuenta($correo), $ventana);
            $fallosIp = $this->repo->intentosContar($this->bucketIp(), $ventana);
            $total = max($fallosCuenta, $fallosIp);

            return [
                'permitido' => $total < $max,
                'captcha' => $total >= (int) $this->config['captcha_after_failures'],
                'retry_after' => $total >= $max ? $this->calcularEspera($total) : 0,
                'message' => $total >= $max
                    ? $this->mensajeEspera($this->calcularEspera($total))
                    : null,
            ];
        } catch (\Throwable $e) {
            // Si la base no responde no bloqueamos el login por defecto.
            return ['permitido' => true, 'captcha' => false, 'retry_after' => 0, 'message' => null];
        }
    }

    // ---------------------------------------------------------------
    // 2/3) Contabilizar el resultado del intento
    // ---------------------------------------------------------------

    public function procesarResultado(array $respuesta, string $correo): array
    {
        $ventana = (int) $this->config['window_minutes'] * 60;

        if (($respuesta['status'] ?? '') === 'success') {
            $this->loginExitoso($respuesta, $correo);
            return $respuesta;
        }

        return $this->loginFallido($respuesta, $correo, $ventana);
    }

    // ---------------------------------------------------------------
    // Internos
    // ---------------------------------------------------------------

    private function loginExitoso(array $respuesta, string $correo): void
    {
        try {
            $this->repo->intentosLimpiar($this->bucketCuenta($correo));
            $this->repo->intentosLimpiar($this->bucketIp());

            $usuario = $respuesta['usuario'] ?? null;
            $id = is_array($usuario) && isset($usuario['id']) ? (int) $usuario['id'] : null;
            if ($id !== null && $id > 0) {
                $this->repo->usuarioDesbloquear($id);
                $this->repo->eventoRegistrar($id, 'login_ok', 'Inicio de sesion correcto');
            } else {
                $this->repo->eventoRegistrar(null, 'login_ok', $correo);
            }
        } catch (\Throwable $e) {
            // Registrar la auditoria no debe romper el login.
        }
    }

    private function loginFallido(array $respuesta, string $correo, int $ventana): array
    {
        try {
            $fallosCuenta = $this->repo->intentosRegistrar($this->bucketCuenta($correo), $ventana, date('Y-m-d H:i:s'));
            $this->repo->intentosRegistrar($this->bucketIp(), $ventana, date('Y-m-d H:i:s'));

            $id = $this->repo->usuarioIdPorCorreo($correo);
            if ($id !== null) {
                $this->repo->usuarioFallosIncrementar($id);
                $this->repo->eventoRegistrar($id, 'login_fallido', 'Credenciales invalidas');
            } else {
                $this->repo->eventoRegistrar(null, 'login_fallido', $correo);
            }

            $max = (int) $this->config['max_attempts'];
            $total = $this->repo->intentosContar($this->bucketIp(), $ventana);
            $total = max($total, $fallosCuenta);

            $respuesta['captcha'] = $total >= (int) $this->config['captcha_after_failures'];

            if ($total >= $max) {
                $espera = $this->calcularEspera($total);
                if ($id !== null) {
                    $hasta = date('Y-m-d H:i:s', time() + $espera);
                    $this->repo->usuarioBloquear($id, $hasta);
                }
                $respuesta['status'] = 'error';
                $respuesta['message'] = $this->mensajeEspera($espera);
                $respuesta['locked'] = true;
            }

            return $respuesta;
        } catch (\Throwable $e) {
            // Sin base de datos: devolver el error original del servicio.
            return $respuesta;
        }
    }

    private function bucketCuenta(string $correo): string
    {
        return 'cuenta|' . mb_strtolower(trim($correo));
    }

    private function bucketIp(): string
    {
        return 'ip|' . $this->ip;
    }

    /**
     * Lockout escalonado: 1s, 2s, 4s, 8s... hasta el tope (15 min).
     */
    private function calcularEspera(int $intentosFallidos): int
    {
        $base = (int) $this->config['lockout_start_seconds'];
        $max = (int) $this->config['lockout_max_seconds'];
        $potencia = !empty($this->config['lockout_double']) ? pow(2, max(0, $intentosFallidos - 1)) : $intentosFallidos;

        return (int) min(max(1, $base * $potencia), max(1, $max));
    }

    private function mensajeEspera(int $segundos): string
    {
        $minutos = ceil($segundos / 60);
        $detalle = $segundos <= 60
            ? "Vuelve a intentarlo en $segundos segundos."
            : "Vuelve a intentarlo en $minutos minutos.";

        return "Demasiados intentos fallidos. $detalle";
    }
}