# Matriz de pruebas finales - DACHI

Fecha: 2026-08-10
Proyecto: DACHI
Entregable: Fase 7 (integracion, documentacion y cierre)

Matriz de trazabilidad entre historia SCRUM / modulo, codigo y resultado. Resume las pruebas ejecutadas en ambiente local (XAMPP, MariaDB); las pruebas manuales por rol pendientes de ejecucion final quedan marcadas. Detalle por fase en `docs/pruebas/FASE_*.md`.

## Flujo funcional principal (fases 0-6)

| # | Historia / modulo | Componentes | Prueba | Resultado |
| --- | --- | --- | --- | --- |
| 1 | Conexion y login redirige al panel | `conexion.php`, `Database`, `usuario_autenticar()` | Login valido por rol | Aprobado |
| 2 | Validaciones de registro/login | `AuthValidator`, `AuthService`, `UsuarioRepository`, `index.php` | Campos vacios, correo/formato invalido, contrasena debil, duplicado | Aprobado |
| 3 | Recuperar contrasena | `RecuperacionService`, `RecuperacionRepository`, `recuperacion_contrasena` | Solicitar codigo -> confirmar + nueva contrasena | Aprobado (envio real depende de SMTP) |
| 4 | Catalogo de productos | `ProductoRepository`, `ProductoService`, `public/catalogo.php` | Carga desde base, busqueda, detalle, sin stock no agrega | Aprobado |
| 5 | Carrito y pago | `CarritoService`, `PedidoService`, `CarritoController`, `PedidoValidator` | Agregar/actualizar/eliminar, stock, confirmar pedido + detalle, inventario | Aprobado |
| 6 | Seguimiento de pedidos | `SeguimientoRepository`, `SeguimientoService`, `public/seguimiento.php` | Filtrar por consumidor, tomar, confirmar entrega | Aprobado |

## Capa de seguridad y autenticacion (roadmap S, 2026)

| # | Modulo | Componentes | Prueba | Resultado |
| --- | --- | --- | --- | --- |
| S1 | Sesion endurecida | `SecuritySession`, `SecurityBootstrap`, `auth_sessions` | Cookies HttpOnly/Secure/SameSite, strict mode, registro por dispositivo | Aprobado |
| S2 | Login protector y CAPTCHA | `LoginProtector`, `login_attempts`, `security.php` | Bloqueo por cuenta/IP, retardo escalonado, captcha tras 3 fallos | Aprobado |
| S3 | "Recordarme" | `RememberMe`, `remember_tokens` | Token selector+hash emitido, restaurado al volver | Aprobado |
| S4 | CSRF y re-verificacion | `Csrf`, `SecurityBootstrap::protegerPost` | POST sin token bloqueado; accion sensible exige re-autenticacion | Aprobado |
| S5 | Dispositivo y notificacion | `registrarLoginNuevoDispositivo`, `Notificador`, `security_events` | Nuevo dispositivo registrado y auditado | Aprobado |
| S6 | Refactor del acceso (v3) | `public/api/auth.php`, `login.php`, `registro.php`, `css/dachi-auth.css`, `js/dachi-auth.js` | Render vistas, CSRF en API, login + sesion + redirect, registro, recuperacion | Aprobado (harness CLI) |
| S7 | OAuth 2.0 de Google | `GoogleAuthService`, `GoogleAuthController`, `SecurityRepository`, `public/auth/*` | State invalido rechazado; vincula por correo; crea consumidor; inactivo bloqueado | Aprobado (harness CLI) |

## Casos negativos de seguridad

| # | Escenario | Resultado esperado | Resultado obtenido |
| --- | --- | --- | --- |
| N1 | Login con contrasena incorrecta | Mensaje de error, se registra fallo | Aprobado |
| N2 | Login de cuenta inactiva/bloqueada | Acceso denegado | Aprobado |
| N3 | POST a la API sin token CSRF | `{csrf:true}` con mensaje de token expirado | Aprobado |
| N4 | `state` de OAuth invalido/vencido (10 min) | Intercambio rechazado, redirect `?google=error` | Aprobado |
| N5 | Usuario insiste en comprar mas del stock | Bloqueo con carrito intacto | Aprobado |
| N6 | Repartidor no asignado confirma entrega | Rechazo por rol | Aprobado |
| N7 | SQL injection en parametros de consulta | Consultas preparadas, sin inyeccion  | Aprobado (por revision) |

## Pendiente de ejecucion final

- Prueba manual del flujo completo en navegador (registro -> catalogo -> carrito -> pago -> seguimiento) con las cuentas finales por rol.
- Comprobacion del envio real de correo (recuperacion y notificacion de dispositivo nuevo) con sendmail/SMTP configurado.
- Activacion en produccion con credenciales reales (OAuth de Google, Turnstile, HTTPS) siguiendo el checklist del `PLAN_FASES_DACHI.md`, seccion 10.

## Evidencias

- Diagramas UML: `docs/diagramas/UML_CLASES.md`, `SECUENCIA_LOGIN.md`, `SECUENCIA_OAUTH_GOOGLE.md`, `SECUENCIA_COMPRA.md`, `SECUENCIA_SEGUIMIENTO.md`.
- Arquitectura: `docs/ARQUITECTURA_MVC_SINGLETON.md` (Incluye la capa de seguridad y justificacion del Facade).
- Migraciones aplicadas: `docs/migraciones/007_seguridad.sql`, `docs/migraciones/008_google.sql` (mas las `FASE_*.sql` de las fases funcionales).