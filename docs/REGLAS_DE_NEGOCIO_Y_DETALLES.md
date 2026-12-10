# Reglas de negocio y detalles que no deben perderse

Resumen de decisiones pequeñas pero importantes tomadas durante el desarrollo.

## Entrega y distancia entre provincias
- Clase `app/Helpers/DistanciaEntrega.php`: compara la provincia de la finca del productor (`usuarios.finca_provincia`) con la provincia de entrega del consumidor (tabla `direccion`).
- Niveles: 0 misma provincia, 1 misma zona, 2 zonas distintas, 3 extremos (occidente-oriente). Zonas: occidente (Bocas del Toro, Chiriquí, Veraguas), centro (Coclé, Herrera, Los Santos, Colón, Panamá Oeste, Panamá), oriente (Darién).
- Mínimo de compra **por productor**: 0 / B/.3 / B/.8 / B/.15 según el nivel. Se valida en el carrito (aviso y botón de pagar bloqueado) y otra vez en el servidor (`PedidoRepository::registrarCompra`).
- Días de tránsito extra tras la recogida: 0 / 1 / 2 / 3. Se guarda `pedidos.fecha_estimada_entrega` (migración 034) y se muestra al productor en Mis pedidos.
- Si falta la provincia del productor o del consumidor no se calcula distancia y no se aplica mínimo: los productores deben completar los datos de su finca.
- `fecha_limite_entrega` (preparación del productor) NO depende de la distancia: es la recogida de la ventana menos los días de preparación. Ventanas en `ventanas_despacho` (hoy martes y viernes, corte 10:00, 1 día de preparación). Si no se llega al `pedido_minimo` del productor, el pedido pasa a la segunda ventana.

## Pagos
- Cada compra crea un registro en `pagos` y `comisiones` (comisión configurable, 5 % por defecto). Efectivo contra entrega queda "pendiente"; Yappy y transferencia "recibido".
- No hay pasarela: no se mueve dinero real. `transferencias_productor` y `pagos_logistica` existen, pero nada las genera ni las liquida automáticamente: el desembolso al productor es manual. Reembolso = solo cambio de estado a "reembolsado".
- Datos bancarios del consumidor: número de cuenta cifrado (AES-256-GCM) y solo últimos 4 visibles; tarjeta Visa/Mastercard guarda titular, marca, últimos 4 y vencimiento (nunca el número completo ni el CVV); Yappy `^[67]\d{7}$`. Acciones sensibles piden reautenticación.

## Estado de pedidos
- `pedidos.estado_detallado` es la fuente de verdad (pendiente, en_preparacion, en_transito, entregado, cancelado); `pedidos.estado` es legado y puede quedar desfasado.

## Recuperación de contraseña
- Siempre se envía un correo, exista o no la cuenta (respuesta genérica idéntica). Cooldown 60 s, máximo 5/hora por correo y 15/hora por IP.
- El código solo va al correo de la cuenta (enviarlo a otro correo permitiría tomar la cuenta). SMTP en `app/Config/mail.local.php` (copiar del ejemplo); sin SMTP en local se escribe en `storage/correos/`.

## Interfaz
- Productor: pedidos entregados en tarjetas compactas; botones de acción dentro de la tarjeta; "Quitar oferta" en Mis productos; certificado de productor en Opiniones (no en la vista del consumidor, que solo lo ve con ≥500 entregas).
- Factura "Comprobante de venta" con logo original y QR (no firmas). Logo de DACHI: no cambiarlo.
- Diagrama de casos de uso: colores por estado (verde implementado, amarillo parcial, azul resto).

## Migraciones a aplicar (028–035)
Ver `docs/migraciones/`. La 034 agrega `pedidos.fecha_estimada_entrega`.

## Requisitos funcionales (compra y entrega)

**RF-XX – Mínimo de compra según distancia de entrega.** El sistema debe calcular la distancia entre la provincia de la finca del productor y la provincia de entrega del consumidor, y exigir un monto mínimo de compra por productor que aumenta con la distancia (misma provincia: sin mínimo; provincias cercanas: B/.3; lejanas: B/.8; extremos del país: B/.15). El sistema debe impedir confirmar el pedido si no se cumple el mínimo e informar al consumidor cuánto le falta.

**RF-XX – Fecha estimada de entrega.** El sistema debe calcular la fecha estimada de llegada del pedido sumando a la fecha de recogida los días de tránsito según la distancia (0, 1, 2 o 3 días) y mostrarla al productor.

**RF-XX – Registro de producto por pasos.** El sistema debe guiar al productor en tres fases (qué vende, precio y cantidad, fotos y declaración), validar cada fase antes de avanzar y permitir guardar el producto solo en la última.

### Flujo alterno del caso de uso "Realizar compra"
- Si el subtotal de algún productor no alcanza el mínimo por distancia, el sistema muestra el aviso en el carrito, bloquea el botón de pagar y rechaza la confirmación en el servidor con el monto mínimo.
- Si falta la provincia del productor o del consumidor, no se calcula distancia y no se aplica mínimo.

### Requisitos no funcionales relacionados
- **Seguridad:** el mínimo se valida también en el servidor (`PedidoRepository::registrarCompra`), no solo en el carrito, para que no pueda saltarse.
- **Mantenibilidad:** zonas, montos y días de tránsito están en un solo lugar (`app/Helpers/DistanciaEntrega.php`).

## Mensajes sobre un pedido (soporte)
**RF-XX – Comunicación por pedido.** Desde Mis pedidos el consumidor puede escribir sobre un pedido suyo ("Escribir al productor"). El mensaje llega al productor (sección Mensajes) y se avisa a los administradores, que ven la conversación en `public/mensajes.php?ver=pedidos` (también desde el Centro de control) y pueden escribirle al consumidor o al productor, como soporte técnico.
- Tabla `mensajes`: tipo `pedido` (migración 035), con `id_pedido`. Un pedido = una conversación; nuevos mensajes del mismo pedido se agregan a ella.
- Solo el dueño del pedido puede abrirla. Productor y consumidor se responden entre sí; el administrador elige a quién escribir ("Escribirle a"). Sus mensajes se muestran como "Soporte DACHI".
- Todos los participantes ven toda la conversación. Cada mensaje del consumidor o productor genera un aviso para los administradores.
- Código: `MensajeService::contactarPorPedido` y `responder`, API `public/api/mensajes.php` (`contactar_pedido`).

## Preguntas frecuentes y contacto con el administrador en Mis pedidos
- Parcial compartido `views/shared/ayuda_pedidos.php`, usado en Mis pedidos del consumidor (`public/seguimiento.php`) y del productor (`views/producer/pedidos.php`).
- Muestra preguntas frecuentes distintas según el rol y un formulario "Escríbele al administrador" que crea una consulta de soporte (`accion=soporte` en `public/api/mensajes.php`); el administrador la responde desde su bandeja y el usuario ve la respuesta en Mensajes.
