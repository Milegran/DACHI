# Diagrama de secuencia - Compra (carrito y pago)

Fecha: 2026-08-10
Entregable: Fase 7 (integracion, documentacion y cierre)

Flujo de confirmacion de compra de un consumidor: re-verificacion de seguridad, validacion de stock, registro de pedido y detalle dentro de una transaccion, y descuento de inventario.

```mermaid
sequenceDiagram
    autonumber
    actor U as Consumidor
    participant V as public/carrito.php
    participant C as CarritoController
    participant F as SistemaDachiFacade
    participant CS as CarritoService
    participant PS as PedidoService
    participant PV as PedidoValidator
    participant PR as PedidoRepository
    participant PDR as ProductoRepository
    participant B as SecurityBootstrap
    participant DB as MariaDB

    U->>V: pulsa "Confirmar compra" (metodo + datos de pago)
    V->>B: sessionStart() + protegerPost()
    alt CSRF invalido o re-verificacion caducada
        B-->>V: bloquea (token / reautenticar)
        V-->>U: mensaje de seguridad
    else permitido
        V->>C: accion=confirmar_compra
        C->>F: confirmarCompra(idUsuario, idMetodoPago, carrito, datosPago)
        F->>CS: valida carrito y stock
        CS->>PV: validar cantidades, metodo y tarjeta simulada
        alt stock insuficiente o datos invalidos
            PV-->>CS: error de dominio
            F-->>C: error
            C-->>V: error visible
            V-->>U: "No hay stock disponible" / "datos de pago invalidos"
        else valido
            F->>PS: confirmarCompra(...)
            PS->>DB: BEGIN TRANSACTION
            PS->>PR: INSERT pedidos (estado pendiente)
            PS->>PR: INSERT info_pedidos (detalle por producto)
            PS->>PDR: DESCUENTO stock por producto (solo si alcanza)
            alt algun producto sin stock al descontar
                PS->>DB: ROLLBACK
                F-->>C: error
                C-->>V: error visible
                V-->>U: "stock agotado, carrito intacto"
            else exito
                PS->>DB: COMMIT
                PS-->>F: datos pedido creado
                F-->>C: success + pedido
                C-->>V: limpia carrito de sesion
                V-->>U: confirmacion con numero de pedido
            end
        end
    end
```

## Notas

- `PedidoService::confirmarCompra` y la logica de carrito pasan por `PedidoValidator` para no confiar en datos del navegador.
- La transaccion garantiza que el pedido, el detalle y el descuento de inventario se confirman o revierten juntos.
- Los datos de tarjeta (numero, vencimiento, CVV) solo se validan en memoria para simulacion; no se almacenan.