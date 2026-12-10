<?php

class AuthValidator
{
    public function validarLogin(string $correo, string $contrasena): ?string
    {
        if ($correo === '' || $contrasena === '') {
            return "Debe completar todos los campos";
        }

        if (!$this->correoValido($correo)) {
            return "Ingrese un correo electronico valido";
        }

        return null;
    }

    public function validarRegistro(
        string $nombre,
        string $apellido,
        string $correo,
        string $contrasena,
        string $rol,
        string $telefono = '',
        string $confirmarContrasena = ''
    ): ?string {
        if ($nombre === '' || $apellido === '' || $correo === '' || $contrasena === '' || $rol === '') {
            return "Debe completar todos los campos";
        }

        if (!$this->nombreValido($nombre)) {
            return "El nombre solo debe contener letras y espacios";
        }

        if (!$this->nombreValido($apellido)) {
            return "El apellido solo debe contener letras y espacios";
        }

        if (!$this->correoValido($correo)) {
            return "Ingrese un correo electronico valido";
        }

        if (!$this->contrasenaValida($contrasena)) {
            return "La contrasena debe tener minimo 8 caracteres, una mayuscula, una minuscula, un numero y un caracter especial";
        }

        if ($confirmarContrasena !== '' && $contrasena !== $confirmarContrasena) {
            return "Las contrasenas no coinciden";
        }

        if ($telefono !== '' && !$this->telefonoValido($telefono)) {
            return "Ingrese un numero de telefono valido (8 a 9 digitos)";
        }

        if (!in_array($rol, ["consumidor", "productor"], true)) {
            return "Rol invalido";
        }

        return null;
    }

    /**
     * Valida los bloques opcionales del registro de productor. Devuelve el
     * primer error encontrado (negocio, ubicacion o productos) o null.
     */
    public function validarRegistroProductor(array $datos): ?string
    {
        // PASO 2 - Informacion del negocio
        $tipos = trim((string) ($datos['tipos_producto'] ?? ''));
        $nombreNegocio = trim((string) ($datos['nombre_negocio'] ?? ''));
        if ($tipos === '') {
            return "Seleccione al menos un tipo de producto";
        }
        if ($nombreNegocio === '' || mb_strlen($nombreNegocio) > 120) {
            return "Indique el nombre de su negocio o emprendimiento";
        }

        $tipoProductor = trim((string) ($datos['tipo_productor'] ?? ''));
        if ($tipoProductor === '' || mb_strlen($tipoProductor) > 60) {
            return "Indique su tipo de productor";
        }

        $descripcionNegocio = trim((string) ($datos['descripcion_negocio'] ?? ''));
        $longitudDescripcion = mb_strlen($descripcionNegocio);
        if ($longitudDescripcion < 20 || $longitudDescripcion > 60) {
            return "La descripcion del negocio debe tener entre 20 y 60 caracteres";
        }

        // PASO 3 - Ubicacion de produccion
        foreach (['finca_provincia', 'finca_distrito', 'finca_corregimiento'] as $campo) {
            $valor = trim((string) ($datos[$campo] ?? ''));
            if ($valor === '' || mb_strlen($valor) > 50) {
                return "Indique la provincia, distrito y corregimiento donde produce";
            }
        }

        return null;
    }

    public function telefonoValido(string $telefono): bool
    {
        return preg_match('/^\d{8,9}$/', trim($telefono)) === 1;
    }

    public function correoValido(string $correo): bool
    {
        return filter_var($correo, FILTER_VALIDATE_EMAIL) !== false && strlen($correo) <= 150;
    }

    private function nombreValido(string $valor): bool
    {
        $valor = trim($valor);
        return strlen($valor) >= 2
            && strlen($valor) <= 60
            && preg_match('/^[A-Za-zÁÉÍÓÚáéíóúÑñ ]+$/u', $valor) === 1;
    }

    public function contrasenaValida(string $contrasena): bool
    {
        return strlen($contrasena) >= 8
            && preg_match('/[A-Z]/', $contrasena) === 1
            && preg_match('/[a-z]/', $contrasena) === 1
            && preg_match('/[0-9]/', $contrasena) === 1
            && preg_match('/[!@#$%&*_-]/', $contrasena) === 1;
    }
}
