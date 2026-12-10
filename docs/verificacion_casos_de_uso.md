# Verificación de casos de uso (diagrama DACHI, 45 CU)

Fecha: 2026-12-09. Pruebas hechas en local (XAMPP) con las cuentas QA y datos temporales, ya borrados.

## Resultado
| Estado | Casos |
|---|---|
| Implementado | 02–15, 17–30, 35–41, 43, 44 (CU-01 registro de productor queda parcial) |
| Parcial | 01, 16 (pago), 31–34 (logística), 42 (disputas), 45 (configuración) |

## Agregado en esta revisión
| CU | Qué se hizo | Cómo se probó |
|---|---|---|
| 25 Confirmar pedido | Botón en Mis pedidos; pasa a «en preparación» y avisa al cliente | Servicio + estados en BD |
| 26 Rechazar pedido | Motivo obligatorio (5–250); cancela, repone stock, reembolsa y avisa | Servicio; motivo corto rechazado; otro productor no puede |
| 27 Entregar a logística | Botón «Ya se lo entregué a logística»; avisa a logística y cliente; no se repite | Servicio |
| 30 Exportar ventas | CSV (mes actual / todas) desde Pedidos y Dinero | Generación del CSV |
| 18/19 Calificar producto y productor | Botones en Seguimiento (pedido entregado), 1–5 estrellas + comentario; una vez por pedido | Navegador (validación y guardado) + servicio |
| 20 Calificar consumidor | Tarjeta «Califica a tus clientes» en Opiniones | Servicio |
| 21 Responder reseña | «Responder» en Opiniones; avisa al cliente | Servicio |
| 22/23/36 Mensajes y soporte | Preguntar al productor desde el detalle del producto; bandeja de Mensajes (productor: menú; consumidor/admin: `public/mensajes.php`); soporte a administración | Navegador (consumidor y productor) + servicio |
| 35 Notificaciones | Campana del consumidor/logística con avisos reales | Navegador |
| 12 Trazabilidad | Origen, cosecha, cultivo y lote al crear/editar producto; se muestran en el detalle | Revisión de código/páginas (no se creó un producto desde el formulario) |
| 41 Productos reportados | «Reportar este producto» (consumidor) y lista en Centro de control (ocultar/descartar) | API en navegador; resolución por controlador |
| 39 Notificar usuarios | Aviso por grupo desde Centro de control | Controlador (13 usuarios) |
| 45 Configuración | Comisión editable (0–30 %), usada por los pedidos nuevos | Controlador + `PedidoRepository::comisionVigente` |

Migración: `docs/migraciones/027_casos_de_uso_faltantes.php` (idempotente).

## Lo que NO está completo (honesto)
- **CU-16 Realizar pago**: no hay pasarela real; el pago se registra pero no se cobra a un proveedor externo.
- **CU-31–34 Logística**: existen perfil y registro de entrega; no se auditó cada pantalla en esta revisión.
- **CU-42 Resolver disputas** y **CU-45**: solo la comisión es configurable; los horarios de despacho no tienen pantalla.
- **CU-37, 38, 40, 43, 44** se marcaron como implementados porque sus módulos y rutas existen en el admin; no los probé uno por uno hoy.
- La pantalla del administrador (Centro de control) no se pudo abrir con login en el navegador (MFA); se probó el controlador directamente y que la página se genera sin errores.
- Las imágenes `diagrama_casos_uso_DACHI.png/.pdf` no se regeneraron; solo el HTML tiene los estados nuevos.
