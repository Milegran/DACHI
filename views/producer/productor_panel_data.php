<?php

require_once __DIR__ . '/../../app/Services/Producer/ProductorContextoService.php';

function obtenerContextoProductor(mysqli $conn, array $usuarioActual): array
{
    return (new ProductorContextoService($conn))->obtenerContexto($usuarioActual);
}

function obtenerPedidosProductor(mysqli $conn, array $usuarioActual): array
{
    return (new ProductorContextoService($conn))->obtenerPedidos($usuarioActual);
}

function obtenerReclamosProductor(mysqli $conn, array $usuarioActual): array
{
    return (new ProductorContextoService($conn))->obtenerReclamos($usuarioActual);
}

function obtenerPagosProductor(mysqli $conn, array $usuarioActual): array
{
    return (new ProductorContextoService($conn))->obtenerPagos($usuarioActual);
}
