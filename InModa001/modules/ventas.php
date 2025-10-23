<?php
session_start();

// Verificar sesión activa
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/conexion.php";

// Obtener datos del usuario
$usuario = $_SESSION['usuario'] ?? 'Usuario';
$rol = $_SESSION['rol'] ?? 'Vendedor';
$empresa = $_SESSION['empresa'] ?? 'InModa';
$user_id = $_SESSION['user_id'];
$es_admin = ($rol === 'Administrador');

// ===== PROCESAMIENTO DE ACCIONES =====
$mensaje = '';
$tipo_mensaje = '';

// Crear nueva venta
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_venta'])) {
    $cliente_id = $_POST['cliente_id'] ?? null;
    $metodo_pago = $_POST['metodo_pago'];
    $productos = json_decode($_POST['productos'], true);
    
    // Calcular total
    $total = 0;
    foreach ($productos as $producto) {
        $total += $producto['subtotal'];
    }
    
    // Iniciar transacción
    $mysqli->begin_transaction();
    
    try {
        // Insertar venta
        $stmt = $mysqli->prepare("INSERT INTO ventas (usuario_id, cliente_id, total, metodo_pago, fecha) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iids", $user_id, $cliente_id, $total, $metodo_pago);
        $stmt->execute();
        $venta_id = $mysqli->insert_id;
        $stmt->close();
        
        // Insertar detalles de venta y actualizar stock
        foreach ($productos as $producto) {
            $stmt = $mysqli->prepare("INSERT INTO detalle_venta (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiidd", $venta_id, $producto['id'], $producto['cantidad'], $producto['precio'], $producto['subtotal']);
            $stmt->execute();
            $stmt->close();
            
            // Actualizar stock
            $stmt = $mysqli->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
            $stmt->bind_param("ii", $producto['cantidad'], $producto['id']);
            $stmt->execute();
            $stmt->close();
        }
        
        $mysqli->commit();
        $mensaje = "Venta registrada exitosamente - ID: #$venta_id";
        $tipo_mensaje = "success";
    } catch (Exception $e) {
        $mysqli->rollback();
        $mensaje = "Error al registrar venta: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}

// Obtener ventas (admin ve todas, vendedor solo las suyas)
if ($es_admin) {
    $query = "SELECT v.*, u.usuario, c.nombre as cliente_nombre 
              FROM ventas v 
              LEFT JOIN usuarios u ON v.usuario_id = u.id 
              LEFT JOIN clientes c ON v.cliente_id = c.id 
              ORDER BY v.fecha DESC 
              LIMIT 50";
} else {
    $query = "SELECT v.*, u.usuario, c.nombre as cliente_nombre 
              FROM ventas v 
              LEFT JOIN usuarios u ON v.usuario_id = u.id 
              LEFT JOIN clientes c ON v.cliente_id = c.id 
              WHERE v.usuario_id = $user_id 
              ORDER BY v.fecha DESC 
              LIMIT 50";
}

$result_ventas = $mysqli->query($query);
$ventas = [];
while ($row = $result_ventas->fetch_assoc()) {
    $ventas[] = $row;
}

// Obtener productos para el selector
$query_productos = "SELECT id, nombre, codigo, precio_venta, stock FROM productos WHERE stock > 0 ORDER BY nombre";
$result_productos = $mysqli->query($query_productos);
$productos = [];
while ($row = $result_productos->fetch_assoc()) {
    $productos[] = $row;
}

// Obtener clientes
$query_clientes = "SELECT id, nombre, documento FROM clientes ORDER BY nombre";
$result_clientes = $mysqli->query($query_clientes);
$clientes = [];
while ($row = $result_clientes->fetch_assoc()) {
    $clientes[] = $row;
}

// Estadísticas
$total_ventas_count = count($ventas);
$total_ventas_monto = array_sum(array_column($ventas, 'total'));
$venta_promedio = $total_ventas_count > 0 ? $total_ventas_monto / $total_ventas_count : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InModa - Ventas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .ventas-container {
            margin-left: 260px;
            padding: 30px;
            background-color: var(--color-background-main);
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h1 {
            margin: 0;
            font-size: 2em;
        }

        .btn-nueva-venta {
            background: white;
            color: #28a745;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-nueva-venta:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255,255,255,0.3);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8em;
        }

        .stat-icon.green { background: linear-gradient(135deg, #28a745, #1e7e34); color: white; }
        .stat-icon.blue { background: linear-gradient(135deg, #007bff, #0056b3); color: white; }
        .stat-icon.orange { background: linear-gradient(135deg, #fd7e14, #dc6502); color: white; }

        .stat-info h3 {
            margin: 0 0 5px 0;
            color: var(--color-light-grey-text);
            font-size: 0.9em;
        }

        .stat-info p {
            margin: 0;
            font-size: 1.8em;
            font-weight: 700;
        }

        .ventas-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .ventas-card h3 {
            margin: 0 0 20px 0;
            font-size: 1.3em;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: var(--color-background-main);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid var(--color-secondary-grey);
        }

        .data-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .data-table tbody tr:hover {
            background: var(--color-background-main);
        }

        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .badge.efectivo { background: #d4edda; color: #28a745; }
        .badge.tarjeta { background: #cce5ff; color: #007bff; }
        .badge.transferencia { background: #fff3cd; color: #fd7e14; }

        .btn-ver-detalle {
            background: var(--color-primary-blue);
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9em;
            transition: all 0.3s ease;
        }

        .btn-ver-detalle:hover {
            background: #0056b3;
        }

        /* Modal Nueva Venta */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .modal.active { display: flex; }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            width: 900px;
            max-width: 95%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--color-secondary-grey);
        }

        .modal-header h2 {
            margin: 0;
            color: #28a745;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5em;
            cursor: pointer;
            color: var(--color-light-grey-text);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--color-text-black);
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--color-secondary-grey);
            border-radius: 8px;
            font-size: 1em;
        }

        .productos-selector {
            border: 2px solid var(--color-secondary-grey);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            background: var(--color-background-main);
        }

        .productos-selector h4 {
            margin: 0 0 15px 0;
            color: var(--color-text-black);
        }

        .producto-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .producto-item select {
            flex: 2;
        }

        .producto-item input {
            flex: 1;
            padding: 10px;
            border: 2px solid var(--color-secondary-grey);
            border-radius: 6px;
        }

        .producto-item button {
            background: var(--color-red);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 6px;
            cursor: pointer;
        }

        .btn-agregar-producto {
            background: #28a745;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.95em;
        }

        .total-venta {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            margin: 20px 0;
        }

        .total-venta h3 {
            margin: 0 0 10px 0;
        }

        .total-venta p {
            margin: 0;
            font-size: 2.5em;
            font-weight: 700;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid var(--color-secondary-grey);
        }

        .btn-submit {
            background: #28a745;
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 600;
        }

        .btn-cancel {
            background: var(--color-secondary-grey);
            color: var(--color-text-black);
            padding: 15px 40px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1em;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="toggle-btn" id="toggleSidebar">
            <i class="fas fa-angle-left"></i>
        </div>
        <img src="../assets/images/logo.png" alt="InModa Logo" onerror="this.style.display='none'">
        <h2>InModa</h2>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <li><a href="../index.php"><i class="fas fa-home"></i> <span>Inicio</span></a></li>
            <li class="sidebar-toggle">
                <a href="#"><i class="fas fa-box"></i> <span>Inventario</span> <i class="fas fa-chevron-down dropdown-arrow"></i></a>
                <ul class="submenu">
                    <li><a href="productos.php">Productos</a></li>
                    <li><a href="categorias.php">Categorías</a></li>
                </ul>
            </li>
            <li><a href="ventas.php" class="active"><i class="fas fa-cash-register"></i> <span>Ventas</span></a></li>
            <li><a href="clientes.php"><i class="fas fa-users"></i> <span>Clientes</span></a></li>
            <?php if ($es_admin): ?>
            <li><a href="proveedores.php"><i class="fas fa-truck"></i> <span>Proveedores</span></a></li>
            <li><a href="reportes.php"><i class="fas fa-chart-bar"></i> <span>Reportes</span></a></li>
            <li><a href="usuarios.php"><i class="fas fa-user-cog"></i> <span>Usuarios</span></a></li>
            <?php endif; ?>
            <li><a href="notas.php"><i class="fas fa-sticky-note"></i> <span>Notas</span></a></li>
        </ul>
    </nav>

    <div class="sidebar-footer-icons">
        <i class="fas fa-cog icon" id="settings" title="Configuración"></i>
        <i class="fas fa-bell icon" id="notifications" title="Notificaciones"></i>
        <i class="fas fa-user-circle icon" id="userInfo" title="Perfil"></i>
    </div>
</div>

<!-- Main Content -->
<div class="ventas-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-cash-register"></i> Gestión de Ventas</h1>
            <p style="margin: 5px 0 0 0; opacity: 0.9;">Registra y consulta ventas</p>
        </div>
        <button class="btn-nueva-venta" onclick="abrirModalVenta()">
            <i class="fas fa-plus"></i> Nueva Venta
        </button>
    </div>

    <?php if ($mensaje): ?>
    <div class="alert <?= $tipo_mensaje ?>">
        <i class="fas fa-<?= $tipo_mensaje == 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= $mensaje ?>
    </div>
    <?php endif; ?>

    <!-- Estadísticas -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-info">
                <h3>Total Ventas</h3>
                <p>$<?= number_format($total_ventas_monto, 0, ',', '.') ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-info">
                <h3>Número de Ventas</h3>
                <p><?= $total_ventas_count ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-info">
                <h3>Venta Promedio</h3>
                <p>$<?= number_format($venta_promedio, 0, ',', '.') ?></p>
            </div>
        </div>
    </div>

    <!-- Lista de Ventas -->
    <div class="ventas-card">
        <h3><i class="fas fa-list"></i> Últimas Ventas</h3>
        
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <?php if ($es_admin): ?>
                    <th>Vendedor</th>
                    <?php endif; ?>
                    <th>Cliente</th>
                    <th>Método de Pago</th>
                    <th>Total</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ventas as $venta): ?>
                <tr>
                    <td>#<?= $venta['id'] ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($venta['fecha'])) ?></td>
                    <?php if ($es_admin): ?>
                    <td><i class="fas fa-user"></i> <?= htmlspecialchars($venta['usuario'] ?? 'N/A') ?></td>
                    <?php endif; ?>
                    <td><?= htmlspecialchars($venta['cliente_nombre'] ?? 'Cliente General') ?></td>
                    <td>
                        <span class="badge <?= strtolower($venta['metodo_pago']) ?>">
                            <?= $venta['metodo_pago'] ?>
                        </span>
                    </td>
                    <td><strong>$<?= number_format($venta['total'], 0, ',', '.') ?></strong></td>
                    <td>
                        <button class="btn-ver-detalle" onclick="verDetalle(<?= $venta['id'] ?>)">
                            <i class="fas fa-eye"></i> Ver Detalle
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Nueva Venta -->
<div class="modal" id="modalVenta">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-cart-plus"></i> Nueva Venta</h2>
            <button class="close-modal" onclick="cerrarModalVenta()">&times;</button>
        </div>

        <form method="POST" action="" id="formVenta" onsubmit="return validarVenta()">
            <div class="form-grid">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Cliente</label>
                    <select name="cliente_id" id="clienteId">
                        <option value="">Cliente General</option>
                        <?php foreach ($clientes as $cliente): ?>
                        <option value="<?= $cliente['id'] ?>"><?= htmlspecialchars($cliente['nombre']) ?> - <?= $cliente['documento'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-credit-card"></i> Método de Pago *</label>
                    <select name="metodo_pago" id="metodoPago" required>
                        <option value="Efectivo">Efectivo</option>
                        <option value="Tarjeta">Tarjeta</option>
                        <option value="Transferencia">Transferencia</option>
                    </select>
                </div>
            </div>

            <div class="productos-selector">
                <h4><i class="fas fa-box"></i> Productos</h4>
                <div id="productosContainer"></div>
                <button type="button" class="btn-agregar-producto" onclick="agregarProducto()">
                    <i class="fas fa-plus"></i> Agregar Producto
                </button>
            </div>

            <div class="total-venta">
                <h3>TOTAL A PAGAR</h3>
                <p id="totalVenta">$0</p>
            </div>

            <input type="hidden" name="productos" id="productosJSON">

            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="cerrarModalVenta()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="submit" class="btn-submit" name="crear_venta">
                    <i class="fas fa-check"></i> Registrar Venta
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Usuario Info -->
<div class="modal-overlay" id="modalOverlay"></div>
<div class="user-modal" id="userModal">
    <img src="../assets/images/user-avatar.png" alt="Usuario" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Ccircle cx=%2250%22 cy=%2250%22 r=%2250%22 fill=%22%23007bff%22/%3E%3Ctext x=%2250%22 y=%2265%22 font-size=%2250%22 text-anchor=%22middle%22 fill=%22white%22%3E👤%3C/text%3E%3C/svg%3E'">
    <h3><?= htmlspecialchars($usuario) ?></h3>
    <p><span class="status-indicator"></span> En línea</p>
    <p><strong>Rol:</strong> <?= htmlspecialchars($rol) ?></p>
    <p><strong>Empresa:</strong> <?= htmlspecialchars($empresa) ?></p>
    <button class="close-modal-btn" onclick="cerrarModalInfo()">Cerrar</button>
</div>

<script>
const productosDisponibles = <?= json_encode($productos) ?>;
let productosVenta = [];

// Sidebar Toggle
document.getElementById('toggleSidebar').addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('collapsed');
    document.querySelector('#toggleSidebar i').classList.toggle('fa-angle-left');
    document.querySelector('#toggleSidebar i').classList.toggle('fa-angle-right');
});

// Submenu Toggle
document.querySelectorAll('.sidebar-toggle').forEach(btn => {
    btn.addEventListener('click', e => {
        e.preventDefault();
        btn.classList.toggle('active');
        btn.nextElementSibling.classList.toggle('active');
    });
});

// Modal Usuario
document.getElementById('userInfo').addEventListener('click', () => {
    document.getElementById('userModal').classList.add('active');
    document.getElementById('modalOverlay').classList.add('active');
});

function cerrarModalInfo() {
    document.getElementById('userModal').classList.remove('active');
    document.getElementById('modalOverlay').classList.remove('active');
}

document.getElementById('modalOverlay').addEventListener('click', cerrarModalInfo);

// Settings & Notifications
document.getElementById('settings').addEventListener('click', () => alert('⚙️ Configuración próximamente'));
document.getElementById('notifications').addEventListener('click', () => alert('🔔 Notificaciones'));

// Modal Venta
function abrirModalVenta() {
    productosVenta = [];
    document.getElementById('formVenta').reset();
    document.getElementById('productosContainer').innerHTML = '';
    document.getElementById('totalVenta').textContent = '$0';
    agregarProducto();
    document.getElementById('modalVenta').classList.add('active');
}

function cerrarModalVenta() {
    document.getElementById('modalVenta').classList.remove('active');
}

function agregarProducto() {
    const index = productosVenta.length;
    const div = document.createElement('div');
    div.className = 'producto-item';
    div.id = `producto-${index}`;
    
    div.innerHTML = `
        <select onchange="actualizarPrecio(${index})" id="producto-select-${index}" required>
            <option value="">Seleccionar producto...</option>
            ${productosDisponibles.map(p => `<option value="${p.id}" data-precio="${p.precio_venta}" data-stock="${p.stock}">${p.nombre} - Stock: ${p.stock}</option>`).join('')}
        </select>
        <input type="number" placeholder="Cantidad" min="1" id="cantidad-${index}" onchange="calcularSubtotal(${index})" required>
        <input type="number" placeholder="Precio" id="precio-${index}" readonly>
        <input type="number" placeholder="Subtotal" id="subtotal-${index}" readonly>
        <button type="button" onclick="eliminarProducto(${index})"><i class="fas fa-trash"></i></button>
    `;
    
    document.getElementById('productosContainer').appendChild(div);
    productosVenta.push({ id: null, cantidad: 0, precio: 0, subtotal: 0 });
}

function actualizarPrecio(index) {
    const select = document.getElementById(`producto-select-${index}`);
    const option = select.options[select.selectedIndex];
    const precio = parseFloat(option.dataset.precio || 0);
    
    document.getElementById(`precio-${index}`).value = precio;
    productosVenta[index].id = select.value;
    productosVenta[index].precio = precio;
    
    calcularSubtotal(index);
}

function calcularSubtotal(index) {
    const cantidad = parseInt(document.getElementById(`cantidad-${index}`).value || 0);
    const precio = parseFloat(document.getElementById(`precio-${index}`).value || 0);
    const subtotal = cantidad * precio;
    
    document.getElementById(`subtotal-${index}`).value = subtotal;
    productosVenta[index].cantidad = cantidad;
    productosVenta[index].subtotal = subtotal;
    
    calcularTotal();
}

function calcularTotal() {
    const total = productosVenta.reduce((sum, p) => sum + p.subtotal, 0);
    document.getElementById('totalVenta').textContent = '$' + total.toLocaleString('es-CO');
}

function eliminarProducto(index) {
    document.getElementById(`producto-${index}`).remove();
    productosVenta[index] = { id: null, cantidad: 0, precio: 0, subtotal: 0 };
    calcularTotal();
}

function validarVenta() {
    const productosValidos = productosVenta.filter(p => p.id && p.cantidad > 0);
    
    if (productosValidos.length === 0) {
        alert('⚠️ Debes agregar al menos un producto a la venta');
        return false;
    }
    
    document.getElementById('productosJSON').value = JSON.stringify(productosValidos);
    return true;
}

function verDetalle(ventaId) {
    alert(`🧾 Ver detalle de venta #${ventaId}\n\nEsta función mostrará el detalle completo de la venta.`);
}
</script>

</body>
</html>