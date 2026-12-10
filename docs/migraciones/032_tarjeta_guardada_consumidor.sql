-- Tarjeta guardada del consumidor: solo datos NO sensibles (nunca el numero completo ni el CVV).
ALTER TABLE datos_bancarios
    ADD COLUMN tarjeta_titular VARCHAR(80) DEFAULT NULL AFTER yappy,
    ADD COLUMN tarjeta_marca VARCHAR(12) DEFAULT NULL AFTER tarjeta_titular,
    ADD COLUMN tarjeta_ultimos VARCHAR(4) DEFAULT NULL AFTER tarjeta_marca,
    ADD COLUMN tarjeta_vence VARCHAR(5) DEFAULT NULL AFTER tarjeta_ultimos;
