-- Datos de pago guardados del consumidor (cuenta bancaria y numero Yappy).
-- El numero de cuenta se guarda cifrado (Cifrado::cifrar); solo se muestran los ultimos 4 digitos.
CREATE TABLE IF NOT EXISTS datos_bancarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    banco VARCHAR(60) DEFAULT NULL,
    tipo_cuenta VARCHAR(20) DEFAULT NULL,
    titular VARCHAR(100) DEFAULT NULL,
    cuenta_cifrada TEXT DEFAULT NULL,
    cuenta_ultimos VARCHAR(4) DEFAULT NULL,
    yappy VARCHAR(8) DEFAULT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_datos_bancarios_usuario (id_usuario),
    CONSTRAINT fk_datos_bancarios_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
