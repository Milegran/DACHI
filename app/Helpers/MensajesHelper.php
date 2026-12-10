<?php

/**
 * Mensaje estándar que se muestra cuando una cuenta está bloqueada (inactiva).
 * Reutilizado por el login (cuenta+contraseña), el acceso con Google y el
 * guard de sesión expulsarSiInactivo().
 */
function mensajeCuentaBloqueada(): string
{
    return 'Tu cuenta ha sido bloqueada por incurrir en alguna de las reglas de nuestras políticas de uso. '
        . 'Para obtener más información, contacta al soporte técnico de DACHI al correo soporte@dachi.com.';
}