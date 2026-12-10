-- Conversaciones sobre un pedido: consumidor, productor y administrador (soporte).
ALTER TABLE mensajes MODIFY tipo ENUM('consulta','soporte','pedido') NOT NULL DEFAULT 'consulta';
