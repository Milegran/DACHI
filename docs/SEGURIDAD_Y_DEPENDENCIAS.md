# DACHI – Seguridad y dependencias (diciembre 2026)

## Qué se reforzó

| Control | Implementación |
|---|---|
| **CSRF** | Token por sesión validado en **todo POST** desde `SecurityBootstrap::sessionStart()`. `js/dachi-csrf.js` (cargado con `Csrf::head()`) lo añade a `fetch`, `XMLHttpRequest` y formularios. Lista de exclusiones vacía. |
| **Inyección SQL** | Consultas restantes con valores interpolados pasadas a sentencias preparadas (`UsuarioRepository`, `AdminPagoService`, `AdminReporteService`). |
| **XSS** | Datos dinámicos escapados en el catálogo (`escapeMarkup` / `esc`). `public/catalogo.php` ya no inserta nombres sin escapar. |
| **Validación de entradas** | `app/Security/Validador.php` (lista blanca): nombre, apellido, teléfono, búsqueda, enteros en rango. Aplicado en perfil (panel, admin, logística), catálogo, carrito y acciones de admin. |
| **RBAC estricto** | `admin.php` rechaza cualquier rol que no sea administrador desde la entrada. El catálogo AJAX valida el rol. El consumidor solo recibe productos activos y aprobados. |
| **MFA (TOTP, RFC 6238)** | `app/Security/Totp.php` + `MfaService.php`. Activación en `public/seguridad.php` (QR generado en el navegador, clave manual, 8 códigos de respaldo de un solo uso con hash). El login (contraseña o Google) queda pendiente hasta validar el código: 5 intentos, 5 minutos, anti-reutilización del código. |
| **MFA obligatorio por rol** | `security.php > mfa > roles_obligatorios` (por defecto `administrador`; variable `DACHI_MFA_ROLES`). Esos roles solo pueden ver la página de seguridad hasta activarlo. |
| **Cifrado en reposo** | `app/Security/Cifrado.php`: AES-256-GCM autenticado. Cifra el secreto MFA, `cedula` y `datos_bancarios`. Clave fuera de la raíz web (`C:\xampp\dachi-secrets\dachi.key`) o en la variable `DACHI_ENC_KEY`. |
| **Cifrado en tránsito** | HSTS solo bajo HTTPS; redirección 301 configurable también en local (`DACHI_HTTPS_FORCE` + `DACHI_HTTPS_FORCE_LOCAL`). Script `docs/https/configurar_https_local.ps1` para certificado con SAN y TLS 1.2/1.3. |

### Migraciones
1. `docs/migraciones/020_mfa_cifrado.sql` (columnas MFA, `cedula` ampliada).
2. `php docs/migraciones/021_cifrar_datos_sensibles.php` (cifra los datos existentes; se puede repetir sin efecto).

> **Respalda `dachi.key`.** Sin esa clave, los datos cifrados y los secretos MFA no se pueden recuperar. En producción usa `DACHI_ENC_KEY` desde un gestor de secretos.

## Dependencias

| Dependencia | Antes | Ahora |
|---|---|---|
| Chart.js (CDN) | `chart.js` sin versión | **4.6.3** fijada + SRI |
| bootstrap-icons (CDN) | 1.11.3 (bloqueada por la CSP) | **1.13.2** + SRI; CSP corregida |
| qrcode-generator (CDN, nuevo) | — | **2.0.4** + SRI |
| Tailwind Play CDN | dinámico | Sin cambios: no admite SRI y Tailwind no lo recomienda para producción. Conviene compilar Tailwind a un CSS estático. |

### Plataforma (actualizar fuera del código)
| Componente | Instalado | Recomendación |
|---|---|---|
| PHP | 8.2.12 (oct 2023) | Último parche de 8.3/8.4 con soporte de seguridad |
| MariaDB | 10.4.32 | La rama 10.4 ya no tiene soporte: migrar a LTS 10.11 u 11.4 |
| Apache | 2.4.58 | Último 2.4.x |
| OpenSSL | 3.1.3 | La rama 3.1 ya no tiene soporte: 3.5 LTS (incluido en los paquetes recientes de Apache Lounge/XAMPP) |
| Cifrado de la base de datos | — | Opcional: `file_key_management` + `innodb_encrypt_tables=ON` de MariaDB para cifrar los tablespaces completos |

## Cuentas de prueba
Ver `docs/pruebas/usuarios_prueba.sql` (solo desarrollo local).
