# Diagrama de secuencia - Login con contrasena

Fecha: 2026-08-10
Entregable: Fase 7 (integracion, documentacion y cierre)

Flujo de un login correcto por correo/contrasena incluyendo la capa de seguridad (CSRF, CAPTCHA adaptativo, login protector, sesion, "recordarme" y auditoria de dispositivo).

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario
    participant V as login.php
    participant API as public/api/auth.php
    participant B as SecurityBootstrap
    participant LP as LoginProtector
    participant C as AuthController
    participant F as SistemaDachiFacade
    participant R as UsuarioRepository
    participant SS as SecuritySession
    participant RM as RememberMe
    participant DB as MariaDB

    U->>V: envia correo + contrasena (+ token CSRF, + Turnstile)
    V->>API: POST /public/api/auth.php (accion=login)
    API->>B: sessionStart()
    B->>B: sane/restaura sesion y timeouts
    API->>B: protegerPost()
    B-->>API: bloquea si CSRF invalido
    alt CSRF invalido
        API-->>U: error "Token expirado"
    else CSRF valido
        API->>API: verifica Turnstile si hay secret_key
        API->>LP: revisarAntes(correo)
        alt bloqueado por intentos
            LP-->>API: no permitido (retardo o CAPTCHA)
            API-->>U: error con retry_after / captcha
        else permitido
            API->>C: handle(POST)
            C->>F: iniciarSesion(correo, contrasena)
            F->>R: verificar credenciales
            R->>DB: SELECT usuario+rol (preparada)
            DB-->>R: fila o null
            alt credenciales invalidas
                R-->>F: null
                F-->>C: error
                C-->>API: error
                API->>LP: procesarResultado(error)
                LP-->>API: registra fallo (cuenta e IP)
                API-->>U: "Credenciales incorrectas"
            else valido
                R-->>F: datos usuario
                F-->>C: success + redirect por rol
                C-->>API: success
                API->>C: startSession(respuesta, sesion)
                C->>C: setea $_SESSION["usuario"]
                opt casilla "recordarme" marcada
                    C-->>API: success
                    API->>RM: emitir(idUsuario)
                    RM->>DB: INSERT selector+hash en remember_tokens
                end
                API->>SS: registrarLoginNuevoDispositivo(id, correo)
                SS->>DB: INSERT auth_sessions (dispositivo nuevo)
                SS-->>API: notifica correo de acceso nuevo
                API-->>U: {status:success, redirect: "panel.php"}
            end
        end
    end
```

## Flujo de Google OAuth (resumen)

El diagrama completo del login con Google se describe en `SECUENCIA_OAUTH_GOOGLE.md`. Regla clave: `public/auth/google_callback.php` verifica `state` + `nonce` (10 min) antes de intercambiar el codigo; luego `GoogleAuthController::autenticar` resuelve por `google_id`, por correo (vincula) o crea cuenta consumidora, y reutiliza el mismo ciclo de sesion/dispositivo/auditoria del diagrama anterior.