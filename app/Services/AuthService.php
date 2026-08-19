<?php

class AuthService
{
    private UsuarioRepository $usuarios;
    private AuthValidator $validator;

    public function __construct(UsuarioRepository $usuarios, AuthValidator $validator)
    {
        $this->usuarios = $usuarios;
        $this->validator = $validator;
    }

    public function iniciarSesion(string $correo, string $contrasena): array
    {
        $error = $this->validator->validarLogin($correo, $contrasena);
        if ($error !== null) {
            return ["status" => "error", "message" => $error];
        }

        $usuario = $this->usuarios->buscarPorCorreo($correo);
        if ($usuario === null || !password_verify($contrasena, $usuario['contrasena_hash'])) {
            return ["status" => "error", "message" => "Credenciales incorrectas"];
        }

        return [
            "status" => "success",
            "usuario" => $this->formatearUsuarioSesion($usuario)
        ];
    }

    public function registrarUsuario(
        string $nombre,
        string $apellido,
        string $correo,
        string $contrasena,
        string $rol,
        string $telefono = '',
        string $confirmarContrasena = ''
    ): array {
        $error = $this->validator->validarRegistro($nombre, $apellido, $correo, $contrasena, $rol, $telefono, $confirmarContrasena);
        if ($error !== null) {
            return ["status" => "error", "message" => $error];
        }

        if ($this->usuarios->existeCorreo($correo)) {
            return ["status" => "error", "message" => "Este correo ya esta registrado"];
        }

        $idRol = $this->usuarios->obtenerIdRol($rol);
        if ($idRol === null) {
            return ["status" => "error", "message" => "El rol seleccionado no existe en el sistema"];
        }

        try {
            $hash = password_hash($contrasena, PASSWORD_DEFAULT);
            $nuevoId = $this->usuarios->crearUsuario($idRol, $nombre, $apellido, $correo, $hash, trim($telefono));
        } catch (mysqli_sql_exception $e) {
            return ["status" => "error", "message" => "No se pudo registrar el usuario"];
        }

        return [
            "status" => "success",
            "usuario" => [
                "id" => $nuevoId,
                "nombre" => $nombre,
                "apellido" => $apellido,
                "correo" => $correo,
                "telefono" => trim($telefono),
                "nom_rol" => $rol
            ]
        ];
    }

    /**
     * Registro del productor en 4 bloques: personales, negocio, ubicacion y
     * hasta 3 productos. Todo se guarda en una sola transaccion.
     */
    public function registrarProductor(array $datos): array
    {
        $bloques = array_merge($datos, ['confirmar_contrasena' => $datos['confirmar_contrasena'] ?? '']);
        $error = $this->validator->validarRegistro(
            (string) ($bloques['nombre'] ?? ''),
            (string) ($bloques['apellido'] ?? ''),
            (string) ($bloques['correo'] ?? ''),
            (string) ($bloques['contrasena'] ?? ''),
            'productor',
            (string) ($bloques['telefono'] ?? ''),
            (string) ($bloques['confirmar_contrasena'] ?? '')
        );
        if ($error !== null) {
            return ["status" => "error", "message" => $error];
        }

        $error = $this->validator->validarRegistroProductor($bloques);
        if ($error !== null) {
            return ["status" => "error", "message" => $error];
        }

        if ($this->usuarios->existeCorreo((string) $bloques['correo'])) {
            return ["status" => "error", "message" => "Este correo ya esta registrado"];
        }

        foreach ($bloques['productos'] ?? [] as $i => $p) {
            $idCat = (int) ($p['id_categoria'] ?? 0);
            if ($idCat > 0 && !$this->usuarios->categoriaValida($idCat)) {
                return ["status" => "error", "message" => "La categoria del producto " . ($i + 1) . " no es valida"];
            }
        }

        // Latitud/longitud opcionales: se normalizan a 0 si vienen vacias.
        $normalizarCoordenada = static function ($valor): string {
            $valor = trim((string) $valor);
            return $valor === '' || !is_numeric($valor) ? '0' : number_format((float) $valor, 8, '.', '');
        };

        $tiposCSV = trim((string) ($bloques['tipos_producto'] ?? ''));
        $tiposCSV = implode(',', array_filter(array_map('trim', explode(',', $tiposCSV)), static fn ($t) => $t !== ''));

        $productos = [];
        foreach (array_slice((array) ($bloques['productos'] ?? []), 0, 3) as $p) {
            $productos[] = [
                'nombre' => trim((string) ($p['nombre'] ?? '')),
                'descripcion' => trim((string) ($p['descripcion'] ?? '')),
                'precio' => (float) ($p['precio'] ?? 0),
                'cantidad' => (int) ($p['cantidad'] ?? 0),
                'unidad_vendida' => trim((string) ($p['unidad_vendida'] ?? '')),
                'id_categoria' => (int) ($p['id_categoria'] ?? 0),
                'imagen' => trim((string) ($p['imagen'] ?? '')),
            ];
        }

        try {
            $datosProductor = [
                'nombre' => trim((string) $bloques['nombre']),
                'apellido' => trim((string) $bloques['apellido']),
                'cedula' => trim((string) ($bloques['cedula'] ?? '')),
                'correo' => trim((string) $bloques['correo']),
                'hash' => password_hash((string) $bloques['contrasena'], PASSWORD_DEFAULT),
                'telefono' => trim((string) ($bloques['telefono'] ?? '')),
                'tipos_producto' => mb_substr($tiposCSV, 0, 255),
                'nombre_negocio' => mb_substr(trim((string) ($bloques['nombre_negocio'] ?? '')), 0, 120),
                'tipo_productor' => mb_substr(trim((string) ($bloques['tipo_productor'] ?? '')), 0, 60),
                'descripcion_negocio' => trim((string) ($bloques['descripcion_negocio'] ?? '')),
                'finca_provincia' => mb_substr(trim((string) ($bloques['finca_provincia'] ?? '')), 0, 50),
                'finca_distrito' => mb_substr(trim((string) ($bloques['finca_distrito'] ?? '')), 0, 50),
                'finca_corregimiento' => mb_substr(trim((string) ($bloques['finca_corregimiento'] ?? '')), 0, 50),
                'finca_direccion' => mb_substr(trim((string) ($bloques['finca_direccion'] ?? '')), 0, 250),
                'finca_latitud' => $normalizarCoordenada($bloques['finca_latitud'] ?? ''),
                'finca_longitud' => $normalizarCoordenada($bloques['finca_longitud'] ?? ''),
                'despacho_direccion' => mb_substr(trim((string) ($bloques['despacho_direccion'] ?? '')), 0, 250),
                'despacho_latitud' => $normalizarCoordenada($bloques['despacho_latitud'] ?? ''),
                'despacho_longitud' => $normalizarCoordenada($bloques['despacho_longitud'] ?? ''),
                'productos' => $productos,
            ];

            $nuevo = $this->usuarios->crearProductor($datosProductor);
        } catch (RuntimeException $e) {
            return ["status" => "error", "message" => $e->getMessage()];
        } catch (mysqli_sql_exception $e) {
            return ["status" => "error", "message" => "No se pudo registrar el productor"];
        }

        return [
            "status" => "success",
            "usuario" => [
                "id" => $nuevo['id'],
                "nombre" => $nuevo['nombre'],
                "apellido" => $nuevo['apellido'],
                "correo" => $nuevo['correo'],
                "telefono" => $nuevo['telefono'],
                "nom_rol" => "productor"
            ]
        ];
    }

    private function formatearUsuarioSesion(array $usuario): array
    {
        return [
            "id" => $usuario['id'],
            "nombre" => $usuario['nombre'],
            "apellido" => $usuario['apellido'],
            "correo" => $usuario['correo'],
            "telefono" => $usuario['telefono'] ?? '',
            "nom_rol" => $usuario['nom_rol']
        ];
    }
}
