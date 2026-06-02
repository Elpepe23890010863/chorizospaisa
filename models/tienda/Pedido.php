<?php
/**
 * models/tienda/Pedido.php
 * Gestiona pedidos online.
 * Al confirmar el pago crea una Venta (tipo_venta='online') en la tabla ventas existente,
 * descuenta stock de producto_tallas igual que una venta física.
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Descuento.php';
require_once __DIR__ . '/../Cliente.php';
require_once __DIR__ . '/ClienteOnline.php';

if (!defined('WHATSAPP_SEND_NOTIFICATIONS')) {
    require_once __DIR__ . '/../../config/config.php';
}

class Pedido {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
        try {
            $this->crearTablasSiNoExisten();
            new ClienteOnline();
        } catch (Exception $e) {
            error_log("Pedido: Error en constructor: " . $e->getMessage());
        }
    }

    private function crearTablasSiNoExisten(): void {
        try {
            @$this->db->query(
                "CREATE TABLE IF NOT EXISTS pedidos (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    cliente_online_id INT DEFAULT NULL,
                    cliente_id INT DEFAULT NULL,
                    venta_id INT DEFAULT NULL,
                    estado ENUM('pendiente','pagado','preparando','enviado','entregado','cancelado') DEFAULT 'pendiente',
                    tipo_entrega ENUM('domicilio','recoge_tienda') DEFAULT 'domicilio',
                    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
                    descuento DECIMAL(10,2) NOT NULL DEFAULT 0,
                    descuento_id INT DEFAULT NULL,
                    total DECIMAL(10,2) NOT NULL DEFAULT 0,
                    notas TEXT DEFAULT NULL,
                    envio_nombre VARCHAR(150) DEFAULT NULL,
                    envio_telefono VARCHAR(50) DEFAULT NULL,
                    envio_direccion TEXT DEFAULT NULL,
                    envio_ciudad VARCHAR(120) DEFAULT NULL,
                    metodo_pago VARCHAR(80) DEFAULT NULL,
                    comprobante_img VARCHAR(255) DEFAULT NULL,
                    printable_token VARCHAR(64) DEFAULT NULL,
                    creado_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    actualizado_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            @$this->db->query(
                "CREATE TABLE IF NOT EXISTS pedido_detalle (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    pedido_id INT NOT NULL,
                    producto_id INT NOT NULL,
                    talla VARCHAR(50) DEFAULT NULL,
                    cantidad INT NOT NULL,
                    precio_unitario DECIMAL(10,2) NOT NULL,
                    subtotal DECIMAL(10,2) NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            @$this->db->query(
                "CREATE TABLE IF NOT EXISTS pedido_historial (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    pedido_id INT NOT NULL,
                    estado_ant VARCHAR(50) DEFAULT NULL,
                    estado_new VARCHAR(50) NOT NULL,
                    usuario_id INT DEFAULT NULL,
                    nota TEXT DEFAULT NULL,
                    creado_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            @$this->db->ensureTableCollation('pedidos');
            @$this->db->ensureTableCollation('pedido_detalle');
            @$this->db->ensureTableCollation('pedido_historial');

            $this->ensureTiendaPedidosSchema();
        } catch (Exception $e) {
            error_log("Pedido: Error creando tablas: " . $e->getMessage());
        }
    }

    private function ensureTiendaPedidosSchema(): void {
        try {
            $columns = [
                'cliente_online_id' => 'INT DEFAULT NULL',
                'numero_pedido'     => 'VARCHAR(100) DEFAULT NULL',
                'subtotal'          => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                'descuento'         => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                'descuento_id'      => 'INT DEFAULT NULL',
                'envio_nombre'      => 'VARCHAR(150) DEFAULT NULL',
                'envio_telefono'    => 'VARCHAR(50) DEFAULT NULL',
                'envio_direccion'   => 'TEXT DEFAULT NULL',
                'envio_ciudad'      => 'VARCHAR(120) DEFAULT NULL',
                'metodo_pago'       => 'VARCHAR(80) DEFAULT NULL',
                'comprobante_img'   => 'VARCHAR(255) DEFAULT NULL',
                'printable_token'   => 'VARCHAR(64) DEFAULT NULL',
                'creado_at'         => 'TIMESTAMP NULL DEFAULT NULL',
                'actualizado_at'    => 'TIMESTAMP NULL DEFAULT NULL',
            ];

            foreach ($columns as $column => $definition) {
                if (!$this->columnExists('pedidos', $column)) {
                    @$this->db->query("ALTER TABLE pedidos ADD COLUMN {$column} {$definition}");
                }
            }

            @$this->db->query(
                "ALTER TABLE pedidos
                    MODIFY COLUMN estado ENUM('pendiente','pagado','preparando','enviado','entregado','cancelado') DEFAULT 'pendiente',
                    MODIFY COLUMN tipo_entrega ENUM('domicilio','recoge_tienda','recoger_tienda') DEFAULT 'domicilio'"
            );

            if ($this->columnExists('pedidos', 'creado')) {
                @$this->db->query("UPDATE pedidos SET creado_at = creado WHERE creado_at IS NULL AND creado IS NOT NULL");
            }
            if ($this->columnExists('pedidos', 'actualizado')) {
                @$this->db->query("UPDATE pedidos SET actualizado_at = actualizado WHERE actualizado_at IS NULL AND actualizado IS NOT NULL");
            }
        } catch (Exception $e) {
            error_log("Pedido: Error en ensureTiendaPedidosSchema: " . $e->getMessage());
        }
    }

    private function columnExists(string $table, string $column): bool {
        try {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) as c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?"
            );
            if (!$stmt) {
                return false;
            }

            $dbName = DB_NAME;
            $stmt->bind_param('sss', $dbName, $table, $column);
            @$stmt->execute();
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : null;
            return !empty($row['c']);
        } catch (Exception $e) {
            error_log("Pedido: Error en columnExists: " . $e->getMessage());
            return false;
        }
    }

    /* ─── Crear pedido desde carrito ────────────────────────── */

    public function crearDesdéCarrito(int $clienteOnlineId, array $datosEnvio, array $carritoContenido, ?int $descuentoId = null): array {
        $conn = $this->db->getConnection();

        if (empty($carritoContenido['items']))
            return ['error' => 'El carrito está vacío.'];

        $conn->begin_transaction();
        try {
            // Validar disponibilidad actual de los productos en el carrito
            foreach ($carritoContenido['items'] as $item) {
                $error = $this->validarItemDisponibilidad($item);
                if ($error !== null) {
                    throw new Exception($error);
                }
            }

            // Calcular totales
            $subtotal  = (float)$carritoContenido['subtotal'];
            $descuento = 0;
            if ($descuentoId) {
                $dm   = new Descuento();
                $desc = $dm->getById($descuentoId);
                if ($desc) {
                    $descuento = $desc['tipo_descuento'] === 'porcentaje'
                        ? round($subtotal * $desc['valor'] / 100, 0)
                        : min((float)$desc['valor'], $subtotal);
                }
            }
            $total = max(0, $subtotal - $descuento);

            // Número de pedido único
            $numeroPedido = $this->generarNumero();

            // Resolver tipo_entrega
            $tipoEntrega = in_array($datosEnvio['tipo_entrega'] ?? '', ['domicilio','recoge_tienda'])
                ? $datosEnvio['tipo_entrega'] : 'domicilio';

            // Buscar cliente_id interno si existe y sincronizar si falta
            $clienteId = $this->resolverClienteInterno($clienteOnlineId);
            if ($clienteId === null) {
                $clienteId = $this->sincronizarClienteInterno($clienteOnlineId, $datosEnvio);
            }

            // Asegurar columna para token imprimible
            $this->ensurePrintableTokenColumnExists();

            // Generar token público para factura imprimible
            $printableToken = bin2hex(random_bytes(16));

            // Insertar pedido
            $s = $conn->prepare(
                "INSERT INTO pedidos
                 (numero_pedido,cliente_online_id,cliente_id,estado,tipo_entrega,
                  subtotal,descuento,descuento_id,total,notas,
                  envio_nombre,envio_telefono,envio_direccion,envio_ciudad,metodo_pago,printable_token)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
            );
            $estado  = 'pendiente';
            $notas   = trim($datosEnvio['notas'] ?? '');
            $nombre  = trim($datosEnvio['nombre']    ?? '');
            $tel     = trim($datosEnvio['telefono']   ?? '');
            $dir     = trim($datosEnvio['direccion']  ?? '');
            $ciudad  = trim($datosEnvio['ciudad']     ?? '');
            $metodo  = trim($datosEnvio['metodo_pago'] ?? 'transferencia');

            $s->bind_param(
                "siissddidsssssss",
                $numeroPedido, $clienteOnlineId, $clienteId, $estado, $tipoEntrega,
                $subtotal, $descuento, $descuentoId, $total, $notas,
                $nombre, $tel, $dir, $ciudad, $metodo, $printableToken
            );
            $s->execute();
            $pedidoId = (int)$conn->insert_id;

            // Insertar detalle del pedido
            foreach ($carritoContenido['items'] as $item) {
                $s2 = $conn->prepare(
                    "INSERT INTO pedido_detalle
                     (pedido_id,producto_id,talla,cantidad,precio_unitario,subtotal)
                     VALUES (?,?,?,?,?,?)"
                );
                $subItem = (float)$item['precio_unitario'] * (int)$item['cantidad'];
                $s2->bind_param(
                    "iisidd",
                    $pedidoId, $item['producto_id'], $item['talla'],
                    $item['cantidad'], $item['precio_unitario'], $subItem
                );
                $s2->execute();
            }

            // Historial
            $this->registrarHistorial($pedidoId, null, 'pendiente', null, 'Pedido creado online', $conn);

            $conn->commit();

            $facturaUrl = null;
            if ($datosEnvio['metodo_pago'] === 'contraentrega') {
                $facturaUrl = rtrim(BASE_URL, '/') . '/tienda/factura_publica.php?id=' . $pedidoId . '&t=' . $printableToken;
            }

            return ['success' => true, 'pedido_id' => $pedidoId, 'numero' => $numeroPedido, 'total' => $total, 'factura_url' => $facturaUrl];

        } catch (Exception $e) {
            $conn->rollback();
            return ['error' => $e->getMessage()];
        }
    }

    private function ensurePrintableTokenColumnExists(): void {
        $dbName = DB_NAME;
        $conn = $this->db->getConnection();
        $q = $conn->prepare(
            "SELECT COUNT(*) as c FROM information_schema.columns WHERE table_schema=? AND table_name='pedidos' AND column_name='printable_token'"
        );
        $q->bind_param('s', $dbName);
        $q->execute();
        $res = $q->get_result()->fetch_assoc();
        if (empty($res) || (int)$res['c'] === 0) {
            // Agregar columna
            $conn->query("ALTER TABLE pedidos ADD COLUMN printable_token VARCHAR(64) DEFAULT NULL");
        }
    }

    private function validarItemDisponibilidad(array $item): ?string {
        $s = $this->db->prepare(
            "SELECT p.nombre, p.activo, p.visible_tienda,
                    p.fecha_vencimiento < CURDATE() as expirado,
                    COALESCE((SELECT SUM(pt.stock) FROM producto_tallas pt WHERE pt.producto_id=p.id), p.stock) as stock_total
             FROM productos p
             WHERE p.id = ?"
        );
        $s->bind_param('i', $item['producto_id']);
        $s->execute();
        $producto = $s->get_result()->fetch_assoc();
        if (!$producto || !$producto['activo'] || empty($producto['visible_tienda'])) {
            return "El producto '{$item['nombre']}' ya no está disponible.";
        }
        if (!empty($producto['expirado'])) {
            return "El producto '{$item['nombre']}' ha expirado y no se puede procesar.";
        }

        $stockDisponible = 0;
        if (!empty($item['talla'])) {
            $t = $this->db->prepare(
                "SELECT stock FROM producto_tallas WHERE producto_id = ? AND talla = ?"
            );
            $t->bind_param('is', $item['producto_id'], $item['talla']);
            $t->execute();
            $tallaRow = $t->get_result()->fetch_assoc();
            $stockDisponible = $tallaRow ? (int)$tallaRow['stock'] : 0;
        } else {
            $stockDisponible = (int)$producto['stock_total'];
        }

        if ($stockDisponible < (int)$item['cantidad']) {
            $tallaTexto = !empty($item['talla']) ? " talla '{$item['talla']}'" : '';
            return "Stock insuficiente para '{$item['nombre']}'{$tallaTexto}. Disponible: {$stockDisponible}.";
        }
        return null;
    }

    /* ─── Confirmar pago y crear venta en sistema interno ───── */

    public function confirmarPago(int $pedidoId, int $usuarioId, ?string $referenciaPago = null): array {
        $conn = $this->db->getConnection();

        $pedido = $this->getById($pedidoId);
        if (!$pedido)           return ['error' => 'Pedido no encontrado.'];
        if ($pedido['estado'] !== 'pendiente')
                                return ['error' => 'El pedido ya fue procesado.'];

        $detalle = $this->getDetalle($pedidoId);
        if (empty($detalle))    return ['error' => 'Pedido sin productos.'];

        $conn->begin_transaction();
        try {
            // Preparar productos para Venta::create()
            $productosVenta = [];
            foreach ($detalle as $d) {
                $productosVenta[] = [
                    'producto_id' => (int)$d['producto_id'],
                    'precio'      => (float)$d['precio_unitario'],
                    'cantidad'    => (int)$d['cantidad'],
                    'talla'       => $d['talla'] ?? null,
                ];
            }

            // Usar el modelo Venta existente para descontar stock y crear registro
            require_once __DIR__ . '/../Venta.php';
            $vm = new Venta();
            $resultado = $vm->create(
                $pedido['cliente_id'] ?? null,   // cliente_id (puede ser null)
                $usuarioId,
                $productosVenta,
                "Pedido online #{$pedido['numero_pedido']}",
                null,                             // promocion_id
                (float)$pedido['descuento'],
                (float)$pedido['subtotal'],
                $pedido['descuento_id'],
                null
            );

            if (!($resultado['success'] ?? false))
                throw new Exception($resultado['error'] ?? 'Error al procesar venta.');

            $ventaId = $resultado['venta_id'];

            // Marcar venta como online
            $conn->query("UPDATE ventas SET tipo_venta='online' WHERE id={$ventaId}");

            // Actualizar pedido
            $s = $conn->prepare(
                "UPDATE pedidos SET estado='pagado', venta_id=?, referencia_pago=? WHERE id=?"
            );
            $s->bind_param("isi", $ventaId, $referenciaPago, $pedidoId);
            $s->execute();

            // Historial
            $this->registrarHistorial($pedidoId, 'pendiente', 'pagado', $usuarioId, "Pago confirmado. Venta #{$ventaId}", $conn);

            $conn->commit();
            return ['success' => true, 'venta_id' => $ventaId];

        } catch (Exception $e) {
            $conn->rollback();
            return ['error' => $e->getMessage()];
        }
    }

    /* ─── Cambiar estado ────────────────────────────────────── */

    public function cambiarEstado(int $pedidoId, string $nuevoEstado, int $usuarioId, string $nota = ''): array {
        $estados = ['pendiente','pagado','preparando','enviado','entregado','cancelado'];
        if (!in_array($nuevoEstado, $estados))
            return ['error' => 'Estado inválido.'];

        $pedido = $this->getById($pedidoId);
        if (!$pedido) return ['error' => 'Pedido no encontrado.'];

        $s = $this->db->prepare("UPDATE pedidos SET estado=? WHERE id=?");
        $s->bind_param("si", $nuevoEstado, $pedidoId);
        $s->execute();

        $this->registrarHistorial($pedidoId, $pedido['estado'], $nuevoEstado, $usuarioId, $nota);
        return ['success' => true];
    }

    /* ─── Subir comprobante de pago ─────────────────────────── */

    public function subirComprobante(int $pedidoId, int $clienteOnlineId, array $archivo): array {
        $pedido = $this->getById($pedidoId);
        if (!$pedido || $pedido['cliente_online_id'] !== $clienteOnlineId)
            return ['error' => 'Pedido no encontrado.'];

        $ext      = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $permitidos = ['jpg','jpeg','png','webp','pdf'];
        if (!in_array($ext, $permitidos))
            return ['error' => 'Tipo de archivo no permitido.'];

        $nombre   = 'comprobante_' . $pedidoId . '_' . time() . '.' . $ext;
        $destino  = __DIR__ . '/../../assets/img/comprobantes/' . $nombre;

        if (!move_uploaded_file($archivo['tmp_name'], $destino))
            return ['error' => 'Error al subir el archivo.'];

        $s = $this->db->prepare("UPDATE pedidos SET comprobante_img=? WHERE id=?");
        $s->bind_param("si", $nombre, $pedidoId);
        $s->execute();

        return ['success' => true, 'archivo' => $nombre];
    }

    /* ─── Consultas ─────────────────────────────────────────── */

    public function getById(int $id): ?array {
        $s = $this->db->prepare(
            "SELECT p.*, co.nombre as cliente_nombre, co.email as cliente_email,
                    co.telefono as cliente_telefono
             FROM pedidos p
             JOIN clientes_online co ON p.cliente_online_id = co.id
             WHERE p.id = ?"
        );
        $s->bind_param("i", $id);
        $s->execute();
        return $s->get_result()->fetch_assoc() ?: null;
    }

    public function getDetalle(int $pedidoId): array {
        $s = $this->db->prepare(
            "SELECT pd.*, p.nombre as producto_nombre, p.imagen
             FROM pedido_detalle pd
             JOIN productos p ON pd.producto_id = p.id
             WHERE pd.pedido_id = ?"
        );
        if (!$s) {
            error_log('Pedido::getDetalle prepare failed: ' . $this->db->getConnection()->error);
            return [];
        }
        $s->bind_param("i", $pedidoId);
        $s->execute();
        $r = $s->get_result();
        $a = [];
        if ($r) {
            while ($row = $r->fetch_assoc()) $a[] = $row;
        }
        return $a;
    }

    public function getPorCliente(int $clienteOnlineId, int $limit = 20): array {
        $s = $this->db->prepare(
            "SELECT * FROM pedidos WHERE cliente_online_id=?
             ORDER BY creado_at DESC LIMIT ?"
        );
        $s->bind_param("ii", $clienteOnlineId, $limit);
        $s->execute();
        $r = $s->get_result();
        $a = [];
        while ($row = $r->fetch_assoc()) $a[] = $row;
        return $a;
    }

    public function getAllAdmin(string $estado = '', int $limit = 50): array {
        $where = $estado ? "WHERE p.estado='" . $this->db->escape($estado) . "'" : '';
        $r = $this->db->query(
            "SELECT p.*, co.nombre as cliente_nombre, co.email as cliente_email
             FROM pedidos p
             JOIN clientes_online co ON p.cliente_online_id = co.id
             {$where}
             ORDER BY p.creado_at DESC LIMIT {$limit}"
        );
        if (!$r) {
            error_log('Pedido::getAllAdmin query failed: ' . $this->db->getConnection()->error);
            return [];
        }
        $a = [];
        while ($row = $r->fetch_assoc()) $a[] = $row;
        return $a;
    }

    public function getHistorial(int $pedidoId): array {
        $s = $this->db->prepare(
            "SELECT ph.*, u.nombre as usuario_nombre
             FROM pedido_historial ph
             LEFT JOIN usuarios u ON ph.usuario_id = u.id
             WHERE ph.pedido_id = ? ORDER BY ph.creado_at ASC"
        );
        $s->bind_param("i", $pedidoId);
        $s->execute();
        $r = $s->get_result();
        $a = [];
        while ($row = $r->fetch_assoc()) $a[] = $row;
        return $a;
    }

    /* ─── Estadísticas para dashboard ──────────────────────── */

    public function countPorEstado(): array {
        $r = $this->db->query(
            "SELECT estado, COUNT(*) as total FROM pedidos GROUP BY estado"
        );
        if (!$r) {
            error_log('Pedido::countPorEstado query failed: ' . $this->db->getConnection()->error);
            return [];
        }
        $a = [];
        while ($row = $r->fetch_assoc()) $a[$row['estado']] = (int)$row['total'];
        return $a;
    }

    public function getTotalOnlineHoy(): float {
        $r = $this->db->query(
            "SELECT COALESCE(SUM(total),0) as t FROM pedidos
             WHERE DATE(creado_at)=CURDATE() AND estado IN('pagado','preparando','enviado','entregado')"
        );
        if (!$r) {
            error_log('Pedido::getTotalOnlineHoy query failed: ' . $this->db->getConnection()->error);
            return 0.0;
        }
        $row = $r->fetch_assoc();
        return (float)($row['t'] ?? 0);
    }

    /* ─── Helpers privados ──────────────────────────────────── */

    private function generarNumero(): string {
        $fecha = date('Ymd');
        $r     = $this->db->query(
            "SELECT COUNT(*) as t FROM pedidos WHERE DATE(creado_at)=CURDATE()"
        );
        $n = ((int)$r->fetch_assoc()['t']) + 1;
        return 'ON-' . $fecha . '-' . str_pad($n, 4, '0', STR_PAD_LEFT);
    }

    private function resolverClienteInterno(int $clienteOnlineId): ?int {
        $s = $this->db->prepare("SELECT cliente_id FROM clientes_online WHERE id=?");
        $s->bind_param("i", $clienteOnlineId);
        $s->execute();
        $r = $s->get_result()->fetch_assoc();
        return $r && $r['cliente_id'] ? (int)$r['cliente_id'] : null;
    }

    private function sincronizarClienteInterno(int $clienteOnlineId, array $datosEnvio): ?int {
        $clienteOnline = $this->obtenerClienteOnline($clienteOnlineId);
        if (!$clienteOnline) {
            return null;
        }

        if (!empty($clienteOnline['cliente_id'])) {
            return (int)$clienteOnline['cliente_id'];
        }

        $nombre   = trim($clienteOnline['nombre'] ?? $datosEnvio['nombre'] ?? '');
        $email    = trim(strtolower($clienteOnline['email'] ?? ''));
        $telefono = trim($clienteOnline['telefono'] ?? $datosEnvio['telefono'] ?? '');
        $direccion= trim($clienteOnline['direccion'] ?? $datosEnvio['direccion'] ?? '');
        $sexo     = in_array($clienteOnline['sexo'] ?? 'O', ['M','F','O']) ? $clienteOnline['sexo'] : 'O';

        if (empty($nombre) || empty($email)) {
            return null;
        }

        $existing = $this->db->prepare("SELECT id FROM clientes WHERE email = ? LIMIT 1");
        $existing->bind_param('s', $email);
        $existing->execute();
        $result = $existing->get_result()->fetch_assoc();
        if ($result && !empty($result['id'])) {
            $clienteId = (int)$result['id'];
        } else {
            $cm = new Cliente();
            if (!$cm->create($nombre, '', $telefono, $email, $direccion, $sexo)) {
                return null;
            }
            $clienteId = (int)$this->db->lastInsertId();
        }

        $co = new ClienteOnline();
        $co->vincularClienteInterno($clienteOnlineId, $clienteId);
        return $clienteId;
    }

    private function obtenerClienteOnline(int $clienteOnlineId): ?array {
        $s = $this->db->prepare("SELECT * FROM clientes_online WHERE id = ?");
        $s->bind_param('i', $clienteOnlineId);
        $s->execute();
        return $s->get_result()->fetch_assoc() ?: null;
    }

    private function registrarHistorial(int $pedidoId, ?string $ant, string $nuevo, ?int $uid, string $nota, $conn = null): void {
        $db = $conn ?? $this->db->getConnection();
        if ($uid === null) {
            $s = $db->prepare(
                "INSERT INTO pedido_historial (pedido_id,estado_ant,estado_new,usuario_id,nota)
                 VALUES (?,?,?,NULL,?)"
            );
            $s->bind_param("isss", $pedidoId, $ant, $nuevo, $nota);
        } else {
            $s = $db->prepare(
                "INSERT INTO pedido_historial (pedido_id,estado_ant,estado_new,usuario_id,nota)
                 VALUES (?,?,?,?,?)"
            );
            $s->bind_param("issis", $pedidoId, $ant, $nuevo, $uid, $nota);
        }
        $s->execute();
    }

    private function enviarNotificacionEmailAdmin(int $pedidoId): void {
        if (!defined('ADMIN_EMAIL') || empty(ADMIN_EMAIL)) return;
        $pedido = $this->getById($pedidoId);
        if (!$pedido) return;
        $detalle = $this->getDetalle($pedidoId);

        $lineas = [];
        foreach ($detalle as $item) {
            $lineas[] = "- {$item['producto_nombre']} (Talla: " . ($item['talla'] ?: '—') . ") x{$item['cantidad']} = $" . number_format($item['subtotal'],0,',','.');
        }

        $subject = "Nuevo pedido online: {$pedido['numero_pedido']}";
        $body = "Se ha creado un nuevo pedido online:\n\n";
        $body .= "Pedido: {$pedido['numero_pedido']}\n";
        $body .= "Cliente: {$pedido['envio_nombre']}\n";
        $body .= "Teléfono: {$pedido['envio_telefono']}\n";
        $body .= "Dirección: {$pedido['envio_direccion']}\n";
        $body .= "Método de pago: {$pedido['metodo_pago']}\n";
        $body .= "Total: $" . number_format($pedido['total'],0,',','.') . "\n\n";
        $body .= "Productos:\n" . implode("\n", $lineas) . "\n\n";
        $body .= "Ver pedido en panel: " . rtrim(BASE_URL, '/') . "/views/pedidos_online.php\n";

        $headers = "From: " . (defined('APP_NAME') ? APP_NAME : 'Chorizo Paisa') . " <no-reply@" . ($_SERVER['SERVER_NAME'] ?? 'localhost') . ">\r\n";
        @mail(ADMIN_EMAIL, $subject, $body, $headers);
    }
}