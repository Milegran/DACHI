<?php

class AdminReporteService
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function obtenerResumenGeneral(): array
    {
        $r = $this->conn->query("SELECT COUNT(*) AS total FROM usuarios");
        $resumen['total_usuarios'] = (int)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COUNT(*) AS total FROM usuarios WHERE id_rol = 2");
        $resumen['total_productores'] = (int)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COUNT(*) AS total FROM usuarios WHERE id_rol = 3");
        $resumen['total_logistas'] = (int)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COUNT(*) AS total FROM usuarios WHERE id_rol = 1");
        $resumen['total_consumidores'] = (int)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COUNT(*) AS total FROM productos");
        $resumen['total_productos'] = (int)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COUNT(*) AS total FROM pedidos");
        $resumen['total_pedidos'] = (int)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COALESCE(SUM(total_pagado),0) AS total FROM pagos WHERE estado = 'recibido'");
        $resumen['total_ingresos'] = (float)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COALESCE(SUM(monto),0) AS total FROM comisiones");
        $resumen['total_comision'] = (float)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COALESCE(ROUND(AVG(calificacion),1),0) AS prom FROM calificacion");
        $resumen['calificacion_promedio'] = (float)$r->fetch_assoc()['prom'];

        $r = $this->conn->query("SELECT COALESCE(SUM(total_compra),0) AS total FROM pedidos");
        $resumen['total_ventas_bruto'] = (float)$r->fetch_assoc()['total'];

        return $resumen;
    }

    public function obtenerUsuariosPorRol(): array
    {
        $result = $this->conn->query(
            "SELECT r.nom_rol AS rol, COUNT(*) AS cantidad
             FROM usuarios u
             JOIN rol r ON u.id_rol = r.id
             GROUP BY u.id_rol, r.nom_rol
             ORDER BY cantidad DESC"
        );
        $roles = [];
        while ($row = $result->fetch_assoc()) {
            $roles[] = $row;
        }
        return $roles;
    }

    public function obtenerUsuariosPorMes(int $meses = 12): array
    {
        $stmt = $this->conn->prepare(
            "SELECT DATE_FORMAT(fecha_registro, '%Y-%m') AS mes,
                    COUNT(*) AS total,
                    SUM(CASE WHEN id_rol = 2 THEN 1 ELSE 0 END) AS productores,
                    SUM(CASE WHEN id_rol = 3 THEN 1 ELSE 0 END) AS logistas,
                    SUM(CASE WHEN id_rol = 1 THEN 1 ELSE 0 END) AS consumidores
             FROM usuarios
             WHERE fecha_registro >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
             GROUP BY DATE_FORMAT(fecha_registro, '%Y-%m')
             ORDER BY mes ASC"
        );
        $stmt->bind_param('i', $meses);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        return $data;
    }

    public function obtenerProductosPorCategoria(): array
    {
        $result = $this->conn->query(
            "SELECT c.nombre AS categoria, COUNT(p.id) AS cantidad
             FROM productos p
             JOIN categorias c ON p.id_categoria = c.id
             GROUP BY p.id_categoria, c.nombre
             ORDER BY cantidad DESC"
        );
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }

    public function obtenerPedidosPorEstado(): array
    {
        $result = $this->conn->query(
            "SELECT COALESCE(estado_detallado, 'pendiente') AS estado, COUNT(*) AS cantidad
             FROM pedidos
             GROUP BY estado_detallado
             ORDER BY FIELD(estado, 'pendiente', 'en_preparacion', 'en_transito', 'entregado', 'cancelado')"
        );
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }

    public function obtenerProductosPorEstado(): array
    {
        $result = $this->conn->query(
            "SELECT COALESCE(estado_aprobacion, 'pendiente') AS estado, COUNT(*) AS cantidad
             FROM productos
             GROUP BY estado_aprobacion
             ORDER BY FIELD(estado, 'aprobado', 'pendiente', 'rechazado', 'inactivo')"
        );
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }

    public function obtenerIngresosPorMes(int $meses = 12): array
    {
        $stmt = $this->conn->prepare(
            "SELECT DATE_FORMAT(fecha_pago, '%Y-%m') AS mes,
                    COALESCE(SUM(total_pagado),0) AS ingresos,
                    COALESCE(SUM(monto_comision),0) AS comision
             FROM pagos
             WHERE estado = 'recibido' AND fecha_pago >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
             GROUP BY DATE_FORMAT(fecha_pago, '%Y-%m')
             ORDER BY mes ASC"
        );
        $stmt->bind_param('i', $meses);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        return $data;
    }

    public function obtenerPedidosPorDia(int $dias = 30): array
    {
        $stmt = $this->conn->prepare(
            "SELECT DATE(fecha) AS dia, COUNT(*) AS cantidad, COALESCE(SUM(total_compra),0) AS total
             FROM pedidos
             WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             GROUP BY DATE(fecha)
             ORDER BY dia ASC"
        );
        $stmt->bind_param('i', $dias);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        return $data;
    }

    public function obtenerDistribucionFondos(): array
    {
        $r = $this->conn->query("SELECT COALESCE(SUM(monto_productos),0) AS productos, COALESCE(SUM(costo_logistica),0) AS logistica, COALESCE(SUM(monto_comision),0) AS comision FROM pagos WHERE estado = 'recibido'");
        $row = $r->fetch_assoc();
        return [
            'productos' => (float)$row['productos'],
            'logistica' => (float)$row['logistica'],
            'comision' => (float)$row['comision'],
        ];
    }

    public function obtenerTopAgricultores(int $limite = 10): array
    {
        $result = $this->conn->query(
            "SELECT u.id, u.nombre, u.apellido,
                    ROUND(AVG(c.calificacion),1) AS calificacion_promedio,
                    COUNT(DISTINCT c.id) AS total_resenas,
                    COUNT(DISTINCT ip.id_pedidos) AS total_ventas,
                    COUNT(DISTINCT p.id) AS total_productos
             FROM usuarios u
             JOIN productos p ON u.id = p.id_usuario AND p.estado_aprobacion = 'aprobado'
             LEFT JOIN info_pedidos ip ON p.id = ip.id_productos
             LEFT JOIN calificacion c ON p.id = c.id_producto
             WHERE u.id_rol = 2 AND u.estado = 'activo'
             GROUP BY u.id, u.nombre, u.apellido
             HAVING total_resenas > 0
             ORDER BY calificacion_promedio DESC, total_ventas DESC
             LIMIT $limite"
        );
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }

    public function obtenerCrecimientoMensual(int $meses = 6): array
    {
        $stmt = $this->conn->prepare(
            "SELECT
                meses.mes,
                COALESCE(u.cant, 0) AS nuevos_usuarios,
                COALESCE(p.cant, 0) AS nuevos_productos,
                COALESCE(pd.cant, 0) AS nuevos_pedidos,
                COALESCE(pa.ing, 0) AS ingresos
             FROM (
                SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL seq.seq MONTH), '%Y-%m') AS mes
                FROM (SELECT 0 AS seq UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) seq
             ) meses
             LEFT JOIN (
                SELECT DATE_FORMAT(fecha_registro, '%Y-%m') AS mes, COUNT(*) AS cant
                FROM usuarios GROUP BY DATE_FORMAT(fecha_registro, '%Y-%m')
             ) u ON meses.mes = u.mes
             LEFT JOIN (
                SELECT DATE_FORMAT(created_at, '%Y-%m') AS mes, COUNT(*) AS cant
                FROM productos GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ) p ON meses.mes = p.mes
             LEFT JOIN (
                SELECT DATE_FORMAT(fecha, '%Y-%m') AS mes, COUNT(*) AS cant
                FROM pedidos GROUP BY DATE_FORMAT(fecha, '%Y-%m')
             ) pd ON meses.mes = pd.mes
             LEFT JOIN (
                SELECT DATE_FORMAT(fecha_pago, '%Y-%m') AS mes, COALESCE(SUM(total_pagado),0) AS ing
                FROM pagos WHERE estado = 'recibido' GROUP BY DATE_FORMAT(fecha_pago, '%Y-%m')
             ) pa ON meses.mes = pa.mes
             ORDER BY meses.mes ASC"
        );
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        return $data;
    }

    public function obtenerTendenciaCalificaciones(int $meses = 12): array
    {
        $stmt = $this->conn->prepare(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS mes,
                    ROUND(AVG(calificacion),1) AS promedio,
                    COUNT(*) AS total
             FROM calificacion
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY mes ASC"
        );
        $stmt->bind_param('i', $meses);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        return $data;
    }

    public function obtenerTendenciaDashboard(): array
    {
        return [
            'usuarios_por_mes' => $this->obtenerUsuariosPorMes(12),
            'pedidos_por_dia' => $this->obtenerPedidosPorDia(30),
            'ingresos_por_mes' => $this->obtenerIngresosPorMes(12),
            'tendencia_calificaciones' => $this->obtenerTendenciaCalificaciones(12),
        ];
    }
}
