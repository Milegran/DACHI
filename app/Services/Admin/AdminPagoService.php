<?php

class AdminPagoService
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function obtenerResumenFinanciero(): array
    {
        $hoy = date('Y-m-d');
        $mes = date('Y-m');

        $r = $this->conn->query("SELECT COALESCE(SUM(total_pagado),0) AS total FROM pagos WHERE DATE(fecha_pago) = '$hoy' AND estado = 'recibido'");
        $resumen['ventas_hoy'] = (float)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COALESCE(SUM(total_pagado),0) AS total FROM pagos WHERE DATE_FORMAT(fecha_pago,'%Y-%m') = '$mes' AND estado = 'recibido'");
        $resumen['ventas_mes'] = (float)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COALESCE(SUM(total_pagado),0) AS total FROM pagos WHERE estado = 'recibido'");
        $resumen['total_procesado'] = (float)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COALESCE(SUM(monto),0) AS total FROM comisiones");
        $resumen['comision_generada'] = (float)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COALESCE(SUM(monto),0) AS total FROM transferencias_productor WHERE estado = 'pendiente'");
        $resumen['pendiente_productores'] = (float)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COALESCE(SUM(monto),0) AS total FROM pagos_logistica WHERE estado = 'pendiente'");
        $resumen['pendiente_logistica'] = (float)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COALESCE(SUM(monto),0) AS total FROM transferencias_productor WHERE estado = 'transferido'");
        $resumen['transferido_productores'] = (float)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COALESCE(SUM(monto),0) AS total FROM pagos_logistica WHERE estado = 'pagado'");
        $resumen['pagado_logistica'] = (float)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COUNT(*) AS total FROM pagos WHERE estado = 'reembolsado'");
        $resumen['reembolsos'] = (int)$r->fetch_assoc()['total'];

        $r = $this->conn->query("SELECT COUNT(*) AS total FROM pagos WHERE estado = 'recibido'");
        $resumen['total_pagos'] = (int)$r->fetch_assoc()['total'];

        return $resumen;
    }

    public function obtenerPagos(array $filtros = []): array
    {
        $sql = "SELECT p.id, p.id_pedido, p.monto_productos, p.costo_logistica, p.porcentaje_comision,
                       p.monto_comision, p.total_pagado, p.estado, p.fecha_pago,
                       CONCAT(u.nombre, ' ', u.apellido) AS consumidor, m.nombre AS metodo_pago_nombre
                FROM pagos p
                JOIN pedidos pd ON p.id_pedido = pd.id
                JOIN usuarios u ON pd.id_consumer = u.id
                JOIN metodos m ON p.metodo_pago = m.id
                WHERE 1=1";

        $params = [];
        $types = '';

        if (!empty($filtros['estado'])) {
            $sql .= " AND p.estado = ?";
            $params[] = $filtros['estado'];
            $types .= 's';
        }
        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND p.fecha_pago >= ?";
            $params[] = $filtros['fecha_inicio'] . ' 00:00:00';
            $types .= 's';
        }
        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND p.fecha_pago <= ?";
            $params[] = $filtros['fecha_fin'] . ' 23:59:59';
            $types .= 's';
        }
        if (!empty($filtros['metodo_pago'])) {
            $sql .= " AND p.metodo_pago = ?";
            $params[] = (int)$filtros['metodo_pago'];
            $types .= 'i';
        }
        if (!empty($filtros['productor'])) {
            $sql .= " AND pd.id IN (SELECT DISTINCT ip.id_pedidos FROM info_pedidos ip JOIN productos pr ON ip.id_productos = pr.id WHERE pr.id_usuario = ?)";
            $params[] = (int)$filtros['productor'];
            $types .= 'i';
        }

        $sql .= " ORDER BY p.fecha_pago DESC";

        if (count($params) > 0) {
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->conn->query($sql);
        }

        $pagos = [];
        while ($row = $result->fetch_assoc()) {
            $pagos[] = $row;
        }
        if (isset($stmt)) $stmt->close();
        return $pagos;
    }

    public function obtenerTransferenciasProductor(array $filtros = []): array
    {
        $sql = "SELECT t.id, t.id_productor, t.id_pedido, t.monto, t.fecha, t.estado,
                       CONCAT(u.nombre, ' ', u.apellido) AS productor
                FROM transferencias_productor t
                JOIN usuarios u ON t.id_productor = u.id
                WHERE 1=1";

        $params = [];
        $types = '';

        if (!empty($filtros['estado'])) {
            $sql .= " AND t.estado = ?";
            $params[] = $filtros['estado'];
            $types .= 's';
        }

        $sql .= " ORDER BY t.fecha DESC";

        if (count($params) > 0) {
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->conn->query($sql);
        }

        $transfers = [];
        while ($row = $result->fetch_assoc()) {
            $transfers[] = $row;
        }
        if (isset($stmt)) $stmt->close();
        return $transfers;
    }

    public function obtenerPagosLogistica(array $filtros = []): array
    {
        $sql = "SELECT pl.id, pl.id_logista, pl.id_pedido, pl.monto, pl.fecha, pl.estado,
                       CONCAT(u.nombre, ' ', u.apellido) AS logista
                FROM pagos_logistica pl
                JOIN usuarios u ON pl.id_logista = u.id
                WHERE 1=1";

        $params = [];
        $types = '';

        if (!empty($filtros['estado'])) {
            $sql .= " AND pl.estado = ?";
            $params[] = $filtros['estado'];
            $types .= 's';
        }

        $sql .= " ORDER BY pl.fecha DESC";

        if (count($params) > 0) {
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->conn->query($sql);
        }

        $pagosLog = [];
        while ($row = $result->fetch_assoc()) {
            $pagosLog[] = $row;
        }
        if (isset($stmt)) $stmt->close();
        return $pagosLog;
    }

    public function obtenerMetodosPago(): array
    {
        $result = $this->conn->query("SELECT id, nombre FROM metodos ORDER BY nombre ASC");
        $metodos = [];
        while ($row = $result->fetch_assoc()) {
            $metodos[] = $row;
        }
        return $metodos;
    }

    public function obtenerProductores(): array
    {
        $result = $this->conn->query("SELECT id, nombre, apellido FROM usuarios WHERE id_rol = 2 AND estado = 'activo' ORDER BY nombre ASC");
        $productores = [];
        while ($row = $result->fetch_assoc()) {
            $productores[] = $row;
        }
        return $productores;
    }

    // ---- Métodos para gráficos ----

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

    public function obtenerPagosVsPendientes(): array
    {
        $r1 = $this->conn->query("SELECT COALESCE(SUM(monto),0) AS total FROM transferencias_productor WHERE estado = 'transferido'");
        $r2 = $this->conn->query("SELECT COALESCE(SUM(monto),0) AS total FROM transferencias_productor WHERE estado = 'pendiente'");
        $r3 = $this->conn->query("SELECT COALESCE(SUM(monto),0) AS total FROM pagos_logistica WHERE estado = 'pagado'");
        $r4 = $this->conn->query("SELECT COALESCE(SUM(monto),0) AS total FROM pagos_logistica WHERE estado = 'pendiente'");
        return [
            'productores_pagado' => (float)$r1->fetch_assoc()['total'],
            'productores_pendiente' => (float)$r2->fetch_assoc()['total'],
            'logistica_pagado' => (float)$r3->fetch_assoc()['total'],
            'logistica_pendiente' => (float)$r4->fetch_assoc()['total'],
        ];
    }

    public function obtenerPagosPorMetodo(): array
    {
        $result = $this->conn->query(
            "SELECT m.nombre AS metodo, COUNT(*) AS cantidad, COALESCE(SUM(p.total_pagado),0) AS monto
             FROM pagos p
             JOIN metodos m ON p.metodo_pago = m.id
             WHERE p.estado = 'recibido'
             GROUP BY p.metodo_pago, m.nombre"
        );
        $metodos = [];
        while ($row = $result->fetch_assoc()) {
            $metodos[] = $row;
        }
        return $metodos;
    }

    public function obtenerReportes(string $tipo = 'mensual'): array
    {
        if ($tipo === 'diario') {
            $sql = "SELECT DATE(fecha_pago) AS periodo, COUNT(*) AS cantidad, COALESCE(SUM(total_pagado),0) AS total
                    FROM pagos WHERE estado = 'recibido' AND fecha_pago >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                    GROUP BY DATE(fecha_pago) ORDER BY periodo ASC";
        } elseif ($tipo === 'semanal') {
            $sql = "SELECT CONCAT(YEAR(fecha_pago), '-W', LPAD(WEEK(fecha_pago,1),2,'0')) AS periodo,
                    COUNT(*) AS cantidad, COALESCE(SUM(total_pagado),0) AS total
                    FROM pagos WHERE estado = 'recibido' AND fecha_pago >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
                    GROUP BY YEARWEEK(fecha_pago,1) ORDER BY periodo ASC";
        } else {
            $sql = "SELECT DATE_FORMAT(fecha_pago, '%Y-%m') AS periodo, COUNT(*) AS cantidad,
                    COALESCE(SUM(total_pagado),0) AS total
                    FROM pagos WHERE estado = 'recibido'
                    GROUP BY DATE_FORMAT(fecha_pago, '%Y-%m') ORDER BY periodo ASC LIMIT 12";
        }

        $result = $this->conn->query($sql);
        $reportes = [];
        while ($row = $result->fetch_assoc()) {
            $reportes[] = $row;
        }
        return $reportes;
    }

    public function obtenerHistorialCompleto(): array
    {
        $result = $this->conn->query(
            "SELECT 'pago' AS tipo, p.id_pedido AS referencia, p.total_pagado AS monto,
                    p.estado, p.fecha_pago AS fecha, CONCAT(u.nombre,' ',u.apellido) AS parte,
                    'consumidor' AS rol
             FROM pagos p
             JOIN pedidos pd ON p.id_pedido = pd.id
             JOIN usuarios u ON pd.id_consumer = u.id
             WHERE p.estado = 'recibido'
             UNION ALL
             SELECT 'comision' AS tipo, c.id_pedido AS referencia, c.monto, 'recibido' AS estado, c.fecha, '' AS parte, '' AS rol
             FROM comisiones c
             UNION ALL
             SELECT 'transferencia' AS tipo, t.id_pedido AS referencia, t.monto, t.estado, t.fecha,
                    CONCAT(u.nombre,' ',u.apellido) AS parte, 'productor' AS rol
             FROM transferencias_productor t
             JOIN usuarios u ON t.id_productor = u.id
             UNION ALL
             SELECT 'pago_logistica' AS tipo, pl.id_pedido AS referencia, pl.monto, pl.estado, pl.fecha,
                    CONCAT(u.nombre,' ',u.apellido) AS parte, 'logistica' AS rol
             FROM pagos_logistica pl
             JOIN usuarios u ON pl.id_logista = u.id
             ORDER BY fecha DESC LIMIT 100"
        );
        $historial = [];
        while ($row = $result->fetch_assoc()) {
            $historial[] = $row;
        }
        return $historial;
    }

    public function obtenerTotalesPorDiaUltimoMes(): array
    {
        $result = $this->conn->query(
            "SELECT DATE(fecha_pago) AS dia, COALESCE(SUM(total_pagado),0) AS total, COUNT(*) AS cantidad
             FROM pagos WHERE estado = 'recibido' AND fecha_pago >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
             GROUP BY DATE(fecha_pago) ORDER BY dia ASC"
        );
        $dias = [];
        while ($row = $result->fetch_assoc()) {
            $dias[] = $row;
        }
        return $dias;
    }
}
