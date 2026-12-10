<?php

require_once __DIR__ . '/../Services/GoogleAuthService.php';
require_once __DIR__ . '/../Repositories/SecurityRepository.php';
require_once __DIR__ . '/../Security/RememberMe.php';
require_once __DIR__ . '/../Security/SecuritySession.php';

/**
 * Fase 7 - Controlador de autenticación con Google.
 *
 * Resuelve la cuenta a partir del perfil verificado de Google:
 *  1) por google_id (cuenta ya vinculada),
 *  2) por correo (usuario previo; se vincula el google_id),
 *  3) creación de cuenta consumidor con contraseña aleatoria (imposible
 *     de usar, el login es solo por Google) solo para el rol consumidor.
 *
 * Tras resolver, inicia la sesión siguiendo el MISMO ciclo de seguridad
 * que el login normal: formato de $_SESSION['usuario'] idéntico a
 * AuthService, "Recordarme", registro de dispositivo nuevo y auditoría.
 */
class GoogleAuthController
{
    public function __construct(private mysqli $conn)
    {
    }

    /**
     * Valida e inicia sesión con el perfil de Google ya verificado.
     *
     * @param array $google ['google_id','correo','nombre','apellido']
     * @return array{status:string,redirect?:string,message?:string}
     */
    public function autenticar(array $google, bool $recordar): array
    {
        $repo = new SecurityRepository();

        $googleId = (string) ($google['google_id'] ?? '');
        $correo = mb_strtolower(trim((string) ($google['correo'] ?? '')));
        $nombre = trim((string) ($google['nombre'] ?? 'Usuario'));
        $apellido = trim((string) ($google['apellido'] ?? ''));

        if ($googleId === '' || $correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'error', 'message' => 'Perfil de Google incompleto'];
        }

        $id = $repo->usuarioIdPorGoogle($googleId);
        $creadoAhora = false;

        if ($id === null) {
            $id = $repo->usuarioIdPorCorreo($correo);
            if ($id !== null) {
                $repo->usuarioVincularGoogle($id, $googleId);
                $repo->eventoRegistrar($id, 'google_vincular', 'Cuenta vinculada con Google');
            }
        }

        if ($id === null) {
            $idRol = $repo->usuarioIdRol('consumidor');
            if ($idRol === null) {
                return ['status' => 'error', 'message' => 'El rol por defecto no existe'];
            }
            try {
                $id = $repo->usuarioCrearConGoogle($googleId, $nombre, $apellido, $correo, $idRol);
                $creadoAhora = true;
            } catch (\mysqli_sql_exception $e) {
                return ['status' => 'error', 'message' => 'No se pudo crear la cuenta'];
            }
        }

        if ($repo->usuarioEstado($id) === 'inactivo') {
            return ['status' => 'error', 'message' => 'La cuenta no está disponible'];
        }

        $datos = $repo->usuarioDatosSesion($id);
        if ($datos === null) {
            return ['status' => 'error', 'message' => 'No se pudo iniciar la sesión'];
        }

        $datos['nom_rol'] = strtolower(trim((string) $datos['nom_rol']));

        // MFA: Google no sustituye al segundo factor si el usuario lo activo.
        require_once __DIR__ . '/../Security/MfaService.php';
        if ((new MfaService($this->conn))->estaHabilitado($id)) {
            MfaService::iniciarPendiente($datos, $recordar, 'google');
            return ['status' => 'success', 'redirect' => 'login.php?mfa=1'];
        }

        session_regenerate_id(true);
        $datos['mfa'] = false;
        $_SESSION['usuario'] = $datos;

        if ($recordar) {
            (new RememberMe())->emitir($id);
        }

        // Mismo ciclo que el login normal: dispositivo nuevo, sesión y auditoría.
        SecuritySession::registrarLoginNuevoDispositivo($id, (string) $datos['correo']);
        $repo->eventoRegistrar(
            $id,
            $creadoAhora ? 'google_registro' : 'google_login',
            'Acceso con Google'
        );

        $redirect = match ($datos['nom_rol']) {
            'administrador', 'admin' => 'admin.php',
            'logistico' => 'logistica.php',
            'productor' => 'views/producer/productor.php',
            default => 'panel.php'
        };
        if (MfaService::rolObligatorio($datos['nom_rol'])) {
            $redirect = 'public/seguridad.php?obligatorio=1';
        }

        return ['status' => 'success', 'redirect' => $redirect];
    }
}