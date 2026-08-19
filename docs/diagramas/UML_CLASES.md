# Diagrama de clases - DACHI

Fecha: 2026-08-10
Proyecto: DACHI
Entregable: Fase 7 (integracion, documentacion y cierre)

El diagrama de clases se expresa en Mermaid (se renderiza en Markdown/GitHub). Muestra las capas principales: entrada (Controladores), dominio (Facade, Services, Validators), datos (Repositories) y la capa de seguridad transversal.

```mermaid
classDiagram
    direction LR

    class SistemaDachiFacade {
        +__construct(mysqli conn)
        +iniciarSesion(correo, contrasena) array
        +registrarUsuario(nombre, apellido, correo, contrasena, rol) array
        +solicitarRecuperacion(correo) array
        +confirmarRecuperacion(correo, codigo, nuevaContrasena) array
        +listarProductos(busqueda) array
        +obtenerProducto(id) array
        +agregarAlCarrito(carrito, idProducto, cantidad) array
        +actualizarCarrito(carrito, idProducto, cantidad) array
        +eliminarDelCarrito(carrito, idProducto) array
        +obtenerCarrito(carrito) array
        +listarMetodosPago() array
        +confirmarCompra(idUsuario, idMetodoPago, carrito, datosPago) array
        +listarPedidosUsuario(idUsuario) array
        +obtenerDireccionEntrega(idUsuario) array
        +guardarDireccionEntrega(idUsuario, provincia, distrito, corregimiento, detalle) array
        +asignarEntrega(idPedido, idRepartidor) array
        +confirmarEntrega(idPedido, idRepartidor) array
    }

    class AuthService
    class RecuperacionService
    class ProductoService
    class CarritoService
    class PedidoService
    class SeguimientoService

    class AuthValidator
    class RecuperacionValidator
    class PedidoValidator
    class SeguimientoValidator

    class UsuarioRepository
    class RecuperacionRepository
    class ProductoRepository
    class PedidoRepository
    class SeguimientoRepository
    class SecurityRepository {
        +usuarioIdRol(nomRol) int|null
        +usuarioIdPorCorreo(correo) int|null
        +usuarioIdPorGoogle(googleId) int|null
        +usuarioVincularGoogle(id, googleId) bool
        +usuarioCrearConGoogle(googleId, nombre, apellido, correo, idRol) int
        +usuarioDatosSesion(id) array|null
        +usuarioEstado(id) string
        +eventoRegistrar(id, evento, detalle) bool
    }

    class Database {
        <<singleton>>
        -~instance : Database
        -__construct()
        -__clone()
        -__wakeup()
        +getInstance() Database
        +connection() mysqli
    }

    class AuthController
    class GoogleAuthController {
        -conn : mysqli
        +autenticar(google, recordar) array
    }
    class CatalogoController
    class CarritoController
    class SeguimientoController
    class PanelController

    SecurityBootstrap --> SecurityHeaders
    SecurityBootstrap --> SecuritySession
    SecurityBootstrap --> RememberMe
    SecurityBootstrap --> Csrf
    SecurityBootstrap --> SecurityConfig : "lee"
    Database --> SecurityRepository : connection()
    SecurityRepository --> Database

    AuthController --> SistemaDachiFacade
    GoogleAuthController --> SecurityRepository
    GoogleAuthController --> RememberMe
    GoogleAuthController --> SecuritySession
    CatalogoController --> SistemaDachiFacade
    CarritoController --> SistemaDachiFacade
    SeguimientoController --> SistemaDachiFacade
    PanelController --> SecuritySession

    SistemaDachiFacade --> AuthService
    SistemaDachiFacade --> RecuperacionService
    SistemaDachiFacade --> ProductoService
    SistemaDachiFacade --> CarritoService
    SistemaDachiFacade --> PedidoService
    SistemaDachiFacade --> SeguimientoService

    SeguimientoService --> SeguimientoValidator
    AuthService --> AuthValidator
    RecuperacionService --> RecuperacionValidator
    CarritoService --> PedidoValidator
    PedidoService --> PedidoValidator

    AuthService --> UsuarioRepository
    RecuperacionService --> RecuperacionRepository
    RecuperacionService --> UsuarioRepository
    ProductoService --> ProductoRepository
    CarritoService --> ProductoRepository
    PedidoService --> PedidoRepository
    SeguimientoService --> SeguimientoRepository

    note for SistemaDachiFacade "Punto unico de operaciones de dominio: coordina Services, Validators y Repositories alineados con cada historia de usuario."

    note for SecurityBootstrap "Transversal: CSRF, re-verificacion, timeouts, recordarme y registro por dispositivo antes de los controladores."
```

## Notas

- `Database` es el Singleton central (`app/Core/Database.php`); cada peticion HTTP usa una sola instancia de conexion MariaDB via `conexion.php`.
- `SistemaDachiFacade` nunca implementa SQL; solo delega en Services que coordinan Validators y Repositories.
- La capa de seguridad es transversal: no hereda de los controladores, sino que se ejecuta en el punto de entrada (vistas, `public/api/auth.php`, `public/auth/google_callback.php`) antes de delegar al dominio.
- `SecurityRepository` reutiliza la conexion singleton de `Database` y agrupa las consultas de cuentas/seguridad de las fases S1 a S7.