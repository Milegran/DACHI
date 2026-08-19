# Diagrama de secuencia - Seguimiento de pedidos y entrega

Fecha: 2026-08-10
Entregable: Fase 7 (integracion, documentacion y cierre)

Flujo de seguimiento: el consumidor consulta sus pedidos y el rol logistico asigna y confirma una entrega, manteniendo aislamiento de datos por rol y usando transacciones para cada cambio de estado.

```mermaid
sequenceDiagram
    autonumber
    actor C as Consumidor
    actor L as Logistica
    participant SV as public/seguimiento.php
    participant SC as SeguimientoController
    participant F as SistemaDachiFacade
    participant SS as SeguimientoService
    participant SVr as SeguimientoValidator
    participant SR as SeguimientoRepository
    participant B as SecurityBootstrap
    participant DB as MariaDB

    rect rgb(238, 244, 255)
        note over C,SV: Consulta de pedidos del consumidor
        C->>SV: abre seguimiento
        SV->>B: sessionStart()
        SV->>SC: listarPedidosUsuario(idSesion)
        SC->>F: listarPedidosUsuario(idUsuario)
        F->>SS: listarPedidosUsuario(idUsuario)
        SS->>SR: consultar por id_consumer
        SR->>DB: SELECT pedidos WHERE id_consumer = ?
        DB-->>SR: solo pedidos del consumidor
        SR-->>SV: historial + estados + direccion
        SV-->>C: linea de estados (pendiente/en camino/entregado)
    end

    rect rgb(244, 255, 242)
        note over L,DB: Logistica toma la entrega
        L->>SV: "tomar pedido"
        SV->>B: sessionStart() + protegerPost()
        SV->>SC: asignarEntrega(idPedido, idRepartidorSesion)
        SC->>F: asignarEntrega(idPedido, idRepartidor)
        F->>SS: asignarEntrega(...)
        SS->>SVr: validar pedido pendiente y direccion
        alt pedido no pendiente o sin direccion
            SVr-->>SS: error
            SS-->>SV: error visible
        else valido
            SS->>SR: asignar en transaccion
            SR->>DB: BEGIN + UPDATE entregas SET id_repartidor, estado=1
            SR->>DB: COMMIT
            SS-->>SV: estado "en camino" + repartidor
        end
    end

    rect rgb(255, 250, 238)
        note over L,DB: Logistica confirma la entrega
        L->>SV: "confirmar entrega"
        SV->>B: sessionStart() + protegerPost()
        SV->>SC: confirmarEntrega(idPedido, idRepartidorSesion)
        SC->>F: confirmarEntrega(idPedido, idRepartidor)
        F->>SS: confirmarEntrega(...)
        SS->>SVr: validar que el repartidor sea el asignado
        alt repartidor no asignado
            SVr-->>SS: error de rol
            SS-->>SV: error visible
            SV-->>L: "solo el repartidor asignado confirma"
        else asignado
            SS->>SR: confirmar en transaccion
            SR->>DB: BEGIN + UPDATE entregas SET estado=2
            SR->>DB: COMMIT
            SS-->>SV: estado "entregado"
            SV-->>L: historial actualizado
        end
    end
```

## Notas

- Aislamiento por rol: `SeguimientoService::listarPedidosUsuario` siempre filtra por el id de sesion del consumidor (SQL preparado con `id_consumer = ?`).
- Toda operacion logistica valida que el pedido este pendiente (asignacion) y que el repartidor sea el asignado (confirmacion).
- Los cambios de estado se ejecutan en transacciones (`BEGIN`/`COMMIT`/`ROLLBACK`) para no dejar estados a medias.