<?php
$pageTitle='Configuración';
require_once __DIR__ . '/../config/config.php';
requireLogin();

// Solo administradores
if (!isAdmin()) {
    echo "Acceso denegado";
    exit;
}

$mensaje = '';
$tipo_mensaje = '';

// Procesar cambios
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'guardar_config') {
    $clave = trim($_POST['clave'] ?? '');
    $valor = trim($_POST['valor'] ?? '');
    
    if (!empty($clave)) {
        if (StoreConfig::set($clave, $valor, '', 'string')) {
            $mensaje = "✓ Configuración guardada correctamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "✗ Error al guardar la configuración";
            $tipo_mensaje = "danger";
        }
    }
}

// Obtener todas las configuraciones
$configs = StoreConfig::getAll();
$whatsappNumber = $configs['whatsapp_number']['valor'] ?? '573125420576';

include __DIR__ . '/partials/head.php';
?>
<div class="layout">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="topbar-left">
      <button class="menu-toggle" id="menu-toggle">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <h1 class="page-title">⚙️ Configuración</h1>
    </div>
    <div class="topbar-right"><span class="badge-gold"><?=date('d M Y')?></span></div>
  </header>
  
  <div class="content">
    <?php if ($mensaje): ?>
        <div style="background:<?= $tipo_mensaje === 'success' ? '#d4edda' : '#f8d7da' ?>;border:1px solid <?= $tipo_mensaje === 'success' ? '#c3e6cb' : '#f5c6cb' ?>;color:<?= $tipo_mensaje === 'success' ? '#155724' : '#721c24' ?>;padding:12px 15px;border-radius:5px;margin-bottom:20px;font-size:0.9rem">
            <?= $mensaje ?>
        </div>
    <?php endif; ?>

    <!-- Configuración de WhatsApp -->
    <div style="background:white; border-radius:8px; padding:20px; margin-bottom:20px; box-shadow:0 2px 4px rgba(0,0,0,0.1)">
        <h3 style="margin:0 0 8px 0; font-size:1.2rem; color:#2c3e50"><i class="bi bi-whatsapp" style="color:#25D366;margin-right:8px"></i> Número de WhatsApp</h3>
        <p style="color:#555;font-size:0.85rem;margin:0 0 15px 0">Número de contacto para que los clientes te escriban por WhatsApp</p>
        
        <form method="POST">
            <input type="hidden" name="action" value="guardar_config">
            <input type="hidden" name="clave" value="whatsapp_number">
            
            <div style="margin-bottom:12px">
                <label style="display:block;margin-bottom:6px;font-weight:600;font-size:0.9rem;color:#333">Número de WhatsApp</label>
                <small style="display:block;color:#777;margin-bottom:8px;font-size:0.8rem">Formato: código del país + número (ej: 573125420576)</small>
                <input type="text" name="valor" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:5px;font-family:monospace;color:#333;background:#fafafa" value="<?= htmlspecialchars($whatsappNumber) ?>" placeholder="573125420576" required>
            </div>
            
            <button type="submit" style="background-color:#27ae60;color:white;padding:10px 20px;border:none;border-radius:5px;cursor:pointer;font-weight:600;transition:0.2s">
                ✓ Guardar cambios
            </button>
        </form>

        <hr style="margin:15px 0;border:none;border-top:1px solid #eee">
        <div style="background:#fff3cd;padding:12px 15px;border-left:4px solid #ffc107;border-radius:4px;font-size:0.85rem">
            <strong style="color:#856404">💡 Este número se usará en:</strong>
            <ul style="margin:6px 0 0 20px;color:#856404;padding:0">
                <li>Pie de página de la tienda online</li>
                <li>Botón "Comprar por WhatsApp" en catálogo</li>
                <li>Enlaces de contacto</li>
            </ul>
        </div>
    </div>

    <!-- Información de la tienda -->
    <div style="background:white; border-radius:8px; padding:20px; margin-bottom:20px; box-shadow:0 2px 4px rgba(0,0,0,0.1)">
        <h3 style="margin:0 0 8px 0; font-size:1.2rem; color:#2c3e50"><i class="bi bi-shop" style="margin-right:8px"></i> Nombre de la tienda</h3>
        <p style="color:#555;font-size:0.85rem;margin:0 0 15px 0">Datos básicos identificación de tu negocio</p>
        
        <form method="POST">
            <input type="hidden" name="action" value="guardar_config">
            <input type="hidden" name="clave" value="nombre_tienda">
            
            <div style="margin-bottom:12px">
                <label style="display:block;margin-bottom:6px;font-weight:600;font-size:0.9rem;color:#333">Nombre de la tienda</label>
                <input type="text" name="valor" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:5px;color:#333;background:#fafafa" value="<?= htmlspecialchars($configs['nombre_tienda']['valor'] ?? 'Chorizo Paisa') ?>" required>
            </div>
            
            <button type="submit" style="background-color:#27ae60;color:white;padding:10px 20px;border:none;border-radius:5px;cursor:pointer;font-weight:600;transition:0.2s">
                ✓ Guardar cambios
            </button>
        </form>
    </div>

    <!-- Todas las configuraciones -->
    <div style="background:white; border-radius:8px; padding:20px; box-shadow:0 2px 4px rgba(0,0,0,0.1)">
        <h3 style="margin:0 0 15px 0; font-size:1.2rem; color:#2c3e50"><i class="bi bi-sliders" style="margin-right:8px"></i> Resumen de configuraciones</h3>
        <table style="width:100%;border-collapse:collapse;font-size:0.85rem">
            <thead>
                <tr style="border-bottom:2px solid #eee">
                    <th style="text-align:left;padding:12px;font-weight:600;color:#2c3e50">Clave</th>
                    <th style="text-align:left;padding:12px;font-weight:600;color:#2c3e50">Valor</th>
                    <th style="text-align:left;padding:12px;font-weight:600;color:#2c3e50">Descripción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($configs as $clave => $config): ?>
                    <tr style="border-bottom:1px solid #f0f0f0">
                        <td style="padding:10px 12px"><code style="background:#f5f5f5;padding:4px 8px;border-radius:3px;font-size:0.8rem;color:#d63384"><?= htmlspecialchars($clave) ?></code></td>
                        <td style="padding:10px 12px;color:#333"><?= htmlspecialchars(strlen($config['valor']) > 40 ? substr($config['valor'], 0, 40) . '...' : $config['valor']) ?></td>
                        <td style="padding:10px 12px;color:#555;font-size:0.8rem"><?= htmlspecialchars($config['descripcion']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
  </div>
</div>
</div>
</body>
</html>
