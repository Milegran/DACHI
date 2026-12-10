<?php
/**
 * 027 - Esquema para los casos de uso que faltaban en el diagrama.
 *   CU-09/12  trazabilidad del producto (origen, cosecha, cultivo, lote)
 *   CU-18..21 calificaciones de producto, productor y consumidor + respuesta del productor
 *   CU-22/23/36 mensajes entre consumidor y productor, y soporte
 *   CU-25..27 rechazo/confirmacion de pedidos y entrega a logistica
 *   CU-41     reportes de productos
 *   CU-45     configuracion del sistema (comision)
 * Repetible: solo agrega lo que no existe.
 *
 * Uso:  php docs/migraciones/027_casos_de_uso_faltantes.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Solo por linea de comandos.'); }
require_once __DIR__ . '/../../conexion.php';

function existeColumna(mysqli $c, string $t, string $col): bool {
    $r = $c->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t' AND COLUMN_NAME = '$col'");
    return $r && $r->num_rows > 0;
}
function correr(mysqli $c, string $sql, string $nota): void {
    echo ($c->query($sql) ? "OK   " : "FALLO") . " $nota" . ($c->error ? " -> {$c->error}" : '') . "\n";
}

// --- pedidos: rechazo del productor y entrega a logistica
if (!existeColumna($conn, 'pedidos', 'fecha_entrega_logistica')) {
    correr($conn, "ALTER TABLE pedidos ADD COLUMN fecha_entrega_logistica DATETIME NULL AFTER fecha_entrega, ADD COLUMN motivo_rechazo VARCHAR(250) NULL AFTER notas", 'pedidos: fecha_entrega_logistica, motivo_rechazo');
}

// --- calificacion: tipo consumidor, destino, respuesta del productor
if (!existeColumna($conn, 'calificacion', 'id_destino')) {
    correr($conn, "ALTER TABLE calificacion MODIFY tipo ENUM('producto','productor','logistica','consumidor') DEFAULT 'producto', ADD COLUMN id_destino INT NULL AFTER tipo, ADD COLUMN respuesta_productor VARCHAR(500) NULL AFTER respuesta_admin, ADD COLUMN fecha_respuesta DATETIME NULL AFTER respuesta_productor", 'calificacion: tipo, id_destino, respuesta_productor');
}

// indice unico: ahora incluye el tipo (un mismo pedido puede calificar producto y productor)
$r = $conn->query("SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'calificacion' AND INDEX_NAME = 'uq_calif'");
if (!$r || $r->num_rows === 0) {
    correr($conn, "ALTER TABLE calificacion ADD UNIQUE KEY uq_calif (id_pedido, id_producto, id_consumer, tipo)", 'calificacion: unica por pedido+producto+autor+tipo');
    $r2 = $conn->query("SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'calificacion' AND INDEX_NAME = 'id_pedido'");
    if ($r2 && $r2->num_rows > 0) { correr($conn, "ALTER TABLE calificacion DROP INDEX id_pedido", 'calificacion: se quita la unica vieja'); }
}

// --- productos: trazabilidad
if (!existeColumna($conn, 'productos', 'lugar_origen')) {
    correr($conn, "ALTER TABLE productos ADD COLUMN lugar_origen VARCHAR(120) NULL, ADD COLUMN fecha_cosecha DATE NULL, ADD COLUMN metodo_cultivo VARCHAR(40) NULL, ADD COLUMN lote VARCHAR(40) NULL", 'productos: trazabilidad');
}

// --- mensajes (consultas consumidor<->productor y soporte)
correr($conn, "CREATE TABLE IF NOT EXISTS mensajes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('consulta','soporte') NOT NULL DEFAULT 'consulta',
    id_remitente INT NOT NULL,
    id_destinatario INT NULL COMMENT 'NULL = equipo de soporte (administradores)',
    id_producto INT NULL,
    id_pedido INT NULL,
    id_padre INT NULL,
    asunto VARCHAR(120) NOT NULL DEFAULT '',
    cuerpo VARCHAR(1000) NOT NULL,
    leido TINYINT(1) NOT NULL DEFAULT 0,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_dest (id_destinatario, leido),
    KEY idx_rem (id_remitente),
    KEY idx_padre (id_padre),
    CONSTRAINT fk_msg_rem FOREIGN KEY (id_remitente) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_msg_dest FOREIGN KEY (id_destinatario) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", 'tabla mensajes');

// --- reportes de productos
correr($conn, "CREATE TABLE IF NOT EXISTS producto_reportes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_producto INT NOT NULL,
    id_usuario INT NOT NULL,
    motivo VARCHAR(300) NOT NULL,
    estado ENUM('pendiente','resuelto','descartado') NOT NULL DEFAULT 'pendiente',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resuelto_en DATETIME NULL,
    KEY idx_prod (id_producto),
    CONSTRAINT fk_rep_prod FOREIGN KEY (id_producto) REFERENCES productos(id) ON DELETE CASCADE,
    CONSTRAINT fk_rep_usr FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", 'tabla producto_reportes');

// --- configuracion del sistema
correr($conn, "CREATE TABLE IF NOT EXISTS configuracion_sistema (
    clave VARCHAR(60) PRIMARY KEY,
    valor VARCHAR(255) NOT NULL,
    descripcion VARCHAR(200) NOT NULL DEFAULT '',
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", 'tabla configuracion_sistema');
correr($conn, "INSERT IGNORE INTO configuracion_sistema (clave, valor, descripcion) VALUES
    ('comision_porcentaje', '5.00', 'Porcentaje de comision de DACHI sobre cada venta (0 a 30)')", 'config: comision_porcentaje');

echo "Listo.\n";
