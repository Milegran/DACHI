# Diagrama de secuencia - OAuth 2.0 de Google

Fecha: 2026-08-10
Entregable: Fase 7 (integracion, documentacion y cierre)

Flujo de acceso con Google: inicio, autorizacion, intercambio de codigo con verificacion de `state`/`nonce`, resolucion de cuenta y arranque del ciclo de seguridad compartido con el login por contrasena.

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario
    participant V as login.php
    participant G as Google (consentimiento)
    participant CB as public/auth/google_callback.php
    participant GA as GoogleAuthService
    participant GC as GoogleAuthController
    participant SR as SecurityRepository
    participant SS as SecuritySession
    participant RM as RememberMe
    participant DB as MariaDB

    U->>V: pulsa "Continuar con Google"
    V-->>U: DACHI_GOOGLE_URL (solo si hay credenciales)
    U->>G: redireccion autorizacion (client_id + state + nonce)
    alt cancelado / denegado
        G-->>U: vuelve con ?google=denegado
    else usuario autoriza
        G-->>U: 302 a google_callback.php?code=...&state=...
        U->>CB: recibe code + state
        CB->>GA: estado del flujo guardado en sesion
        alt state invalido o expirado (10 min)
            GA-->>CB: rechaza
            CB-->>U: redirect con ?google=error
        else valido
            CB->>GA: intercambia code por access_token (endpoint token)
            GA-->>CB: access_token
            CB->>GA: solicita userinfo (endpoint userinfo)
            GA-->>CB: perfil verificado (google_id, correo, nombre)
            CB->>GC: autenticar(perfil, recordar)
            GC->>SR: usuarioIdPorGoogle(googleId)
            opt no existe el google_id
                GC->>SR: usuarioIdPorCorreo(correo)
                alt existe cuenta previa
                    GC->>SR: usuarioVincularGoogle(id, googleId)
                    SR->>DB: UPDATE usuarios SET google_id
                    GC->>SR: eventoRegistrar(id, "google_vincular")
                else no existe
                    GC->>SR: usuarioIdRol("consumidor")
                    GC->>SR: usuarioCrearConGoogle(...)
                    SR->>DB: INSERT usuarios (contrasena aleatoria)
                end
            end
            GC->>SR: usuarioEstado(id)
            alt cuenta inactiva
                GC-->>CB: error
                CB-->>U: redirect con ?google=error
            else activa
                GC->>GC: $_SESSION["usuario"] = datosSesion
                opt casilla "recordarme"
                    GC->>RM: emitir(id)
                    RM->>DB: INSERT remember_tokens
                end
                GC->>SS: registrarLoginNuevoDispositivo(id, correo)
                SS->>DB: INSERT auth_sessions
                GC->>SR: eventoRegistrar(id, "google_login"/"google_registro")
                GC-->>CB: success + redirect por rol
                CB-->>U: redireccion a panel/admin/logistica/productor
            end
        end
    end
```

## Notas

- `state` + `nonce` se guardan en `$_SESSION['__dachi_google_oauth']` y son validos 10 minutos; sin ellos se rechaza el intercambio.
- La contrasena aleatoria de las cuentas creadas por Google no puede usarse para iniciar sesion por contrasena; el acceso es exclusivamente por Google (proteccion ante cuentas "fantasma").
- El ciclo de sesion/dispositivo/auditoria es identico al login por contrasena (`SECUENCIA_LOGIN.md`).