<?php
session_start();

// Verificar sesión activa
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Verificar que sea administrador
if ($_SESSION['rol'] !== 'Administrador') {
    header("Location: ../index.php");
    exit();
}

require_once "../config/conexion.php";

// Obtener datos del usuario
$usuario = $_SESSION['usuario'] ?? 'Admin';
$rol = $_SESSION['rol'] ?? 'Administrador';
$empresa = $_SESSION['empresa'] ?? 'InModa';

// ===== PROCESAMIENTO DE FILTROS =====
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
$tipo_reporte = $_GET['tipo'] ?? 'general';

// ===== OBTENER DATOS PARA REPORTES =====
// Total de ventas en el período
$query_ventas = "SELECT COUNT(*) as total_ventas, SUM(total) as monto_total 
                 FROM ventas 
                 WHERE fecha BETWEEN ? AND ?";
$stmt = $mysqli->prepare($query_ventas);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$result_ventas = $stmt->fetch();
$total_ventas = $result_ventas['total_ventas'] ?? 0;
$monto_total = $result_ventas['monto_total'] ?? 0;
$stmt->close();

// Productos más vendidos
$query_productos = "SELECT p.nombre, p.codigo, SUM(dv.cantidad) as cantidad_vendida, 
                    SUM(dv.subtotal) as ingresos
                    FROM detalle_venta dv
                    INNER JOIN productos p ON dv.producto_id = p.id
                    INNER JOIN ventas v ON dv.venta_id = v.id
                    WHERE v.fecha BETWEEN ? AND ?
                    GROUP BY dv.producto_id
                    ORDER BY cantidad_vendida DESC
                    LIMIT 10";
$stmt = $mysqli->prepare($query_productos);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$result_productos = $stmt->get_result();
$productos_vendidos = [];
while ($row = $result_productos->fetch_assoc()) {
    $productos_vendidos[] = $row;
}
$stmt->close();

// Ventas por día
$query_ventas_dia = "SELECT DATE(fecha) as fecha, COUNT(*) as num_ventas, SUM(total) as monto
                     FROM ventas
                     WHERE fecha BETWEEN ? AND ?
                     GROUP BY DATE(fecha)
                     ORDER BY fecha ASC";
$stmt = $mysqli->prepare($query_ventas_dia);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$result_dia = $stmt->get_result();
$ventas_por_dia = [];
while ($row = $result_dia->fetch_assoc()) {
    $ventas_por_dia[] = $row;
}
$stmt->close();

// Ventas por usuario
$query_usuarios = "SELECT u.usuario, COUNT(v.id) as num_ventas, SUM(v.total) as monto_total
                   FROM ventas v
                   LEFT JOIN usuarios u ON v.usuario_id = u.id
                   WHERE v.fecha BETWEEN ? AND ?
                   GROUP BY v.usuario_id
                   ORDER BY monto_total DESC";
$stmt = $mysqli->prepare($query_usuarios);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$result_usuarios = $stmt->get_result();
$ventas_por_usuario = [];
while ($row = $result_usuarios->fetch_assoc()) {
    $ventas_por_usuario[] = $row;
}
$stmt->close();

// Productos con bajo stock
$query_stock = "SELECT nombre, codigo, stock, stock_minimo 
                FROM productos 
                WHERE stock < stock_minimo 
                ORDER BY stock ASC 
                LIMIT 10";
$result_stock = $mysqli->query($query_stock);
$productos_stock_bajo = [];
while ($row = $result_stock->fetch_assoc()) {
    $productos_stock_bajo[] = $row;
}

// Total de clientes
$total_clientes = $mysqli->query("SELECT COUNT(*) as total FROM clientes")->fetch_assoc()['total'];

// Total de productos
$total_productos = $mysqli->query("SELECT COUNT(*) as total FROM productos")->fetch_assoc()['total'];

// Valor del inventario
$valor_inventario = $mysqli->query("SELECT SUM(stock * precio_venta) as valor FROM productos")->fetch_assoc()['valor'] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InModa - Reportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .reportes-container {
            margin-left: 260px;
            padding: 30px;
            background-color: var(--color-background-main);
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, var(--color-primary-blue), #0056b3);
            color: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }

        .page-header h1 {
            margin: 0 0 10px 0;
            font-size: 2em;
        }

        .filters-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--color-text-black);
        }

        .filter-group input, .filter-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid var(--color-secondary-grey);
            border-radius: 8px;
            font-size: 0.95em;
        }

        .btn-filter {
            background: var(--color-primary-blue);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-filter:hover {
            background: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,123,255,0.3);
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
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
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

        .stat-icon.blue { background: linear-gradient(135deg, #007bff, #0056b3); color: white; }
        .stat-icon.green { background: linear-gradient(135deg, #28a745, #1e7e34); color: white; }
        .stat-icon.orange { background: linear-gradient(135deg, #fd7e14, #dc6502); color: white; }
        .stat-icon.purple { background: linear-gradient(135deg, #6f42c1, #5a32a3); color: white; }

        .stat-info h3 {
            margin: 0 0 5px 0;
            color: var(--color-light-grey-text);
            font-size: 0.9em;
            font-weight: 500;
        }

        .stat-info p {
            margin: 0;
            font-size: 1.8em;
            font-weight: 700;
            color: var(--color-text-black);
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .chart-card h3 {
            margin: 0 0 20px 0;
            font-size: 1.3em;
            color: var(--color-text-black);
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .table-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .table-card h3 {
            margin: 0 0 20px 0;
            font-size: 1.3em;
            color: var(--color-text-black);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: var(--color-background-main);
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid var(--color-secondary-grey);
        }

        .data-table td {
            padding: 12px;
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

        .badge.danger { background: #ffe0e0; color: #dc3545; }
        .badge.warning { background: #fff3cd; color: #fd7e14; }
        .badge.success { background: #d4edda; color: #28a745; }

        .btn-export {
            background: var(--color-green);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.95em;
            transition: all 0.3s ease;
            margin-left: 10px;
        }

        .btn-export:hover {
            background: #1e7e34;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: var(--color-light-grey-text);
        }

        .no-data i {
            font-size: 3em;
            margin-bottom: 15px;
            opacity: 0.3;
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
            <li><a href="ventas.php"><i class="fas fa-cash-register"></i> <span>Ventas</span></a></li>
            <li><a href="clientes.php"><i class="fas fa-users"></i> <span>Clientes</span></a></li>
            <li><a href="proveedores.php"><i class="fas fa-truck"></i> <span>Proveedores</span></a></li>
            <li><a href="reportes.php" class="active"><i class="fas fa-chart-bar"></i> <span>Reportes</span></a></li>
            <li><a href="usuarios.php"><i class="fas fa-user-cog"></i> <span>Usuarios</span></a></li>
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
<div class="reportes-container">
    <div class="page-header">
        <h1><i class="fas fa-chart-pie"></i> Reportes y Análisis</h1>
        <p style="margin: 0; opacity: 0.9;">Información detallada del negocio</p>
    </div>

    <!-- Filtros -->
    <div class="filters-section">
        <form method="GET" action="">
            <div class="filters-grid">
                <div class="filter-group">
                    <label><i class="fas fa-calendar-alt"></i> Fecha Inicio</label>
                    <input type="date" name="fecha_inicio" value="<?= $fecha_inicio ?>" required>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-calendar-alt"></i> Fecha Fin</label>
                    <input type="date" name="fecha_fin" value="<?= $fecha_fin ?>" required>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-filter"></i> Tipo de Reporte</label>
                    <select name="tipo">
                        <option value="general" <?= $tipo_reporte == 'general' ? 'selected' : '' ?>>General</option>
                        <option value="ventas" <?= $tipo_reporte == 'ventas' ? 'selected' : '' ?>>Ventas</option>
                        <option value="productos" <?= $tipo_reporte == 'productos' ? 'selected' : '' ?>>Productos</option>
                        <option value="inventario" <?= $tipo_reporte == 'inventario' ? 'selected' : '' ?>>Inventario</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Generar Reporte</button>
            <button type="button" class="btn-export" onclick="exportarPDF()"><i class="fas fa-file-pdf"></i> Exportar PDF</button>
            <button type="button" class="btn-export" onclick="exportarExcel()"><i class="fas fa-file-excel"></i> Exportar Excel</button>
        </form>
    </div>

    <!-- Estadísticas Principales -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-info">
                <h3>Ventas Totales</h3>
                <p>$<?= number_format($monto_total, 0, ',', '.') ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-info">
                <h3>Número de Ventas</h3>
                <p><?= $total_ventas ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-box-open"></i>
            </div>
            <div class="stat-info">
                <h3>Total Productos</h3>
                <p><?= $total_productos ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-warehouse"></i>
            </div>
            <div class="stat-info">
                <h3>Valor Inventario</h3>
                <p>$<?= number_format($valor_inventario, 0, ',', '.') ?></p>
            </div>
        </div>
    </div>

    <!-- Gráficos -->
    <div class="charts-grid">
        <div class="chart-card">
            <h3><i class="fas fa-chart-line"></i> Ventas por Día</h3>
            <div class="chart-container">
                <canvas id="ventasDiaChart"></canvas>
            </div>
        </div>

        <div class="chart-card">
            <h3><i class="fas fa-chart-bar"></i> Top 5 Productos</h3>
            <div class="chart-container">
                <canvas id="productosChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Tabla Productos Más Vendidos -->
    <div class="table-card">
        <h3><i class="fas fa-trophy"></i> Productos Más Vendidos</h3>
        <?php if (count($productos_vendidos) > 0): ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Cantidad Vendida</th>
                    <th>Ingresos</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos_vendidos as $index => $producto): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= htmlspecialchars($producto['codigo']) ?></td>
                    <td><?= htmlspecialchars($producto['nombre']) ?></td>
                    <td><span class="badge success"><?= $producto['cantidad_vendida'] ?> unidades</span></td>
                    <td><strong>$<?= number_format($producto['ingresos'], 0, ',', '.') ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="no-data">
            <i class="fas fa-inbox"></i>
            <p>No hay datos de ventas en este período</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Tabla Ventas por Usuario -->
    <div class="table-card">
        <h3><i class="fas fa-users"></i> Ventas por Usuario</h3>
        <?php if (count($ventas_por_usuario) > 0): ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Número de Ventas</th>
                    <th>Monto Total</th>
                    <th>Promedio por Venta</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ventas_por_usuario as $user): ?>
                <tr>
                    <td><i class="fas fa-user"></i> <?= htmlspecialchars($user['usuario'] ?? 'Sin asignar') ?></td>
                    <td><?= $user['num_ventas'] ?> ventas</td>
                    <td><strong>$<?= number_format($user['monto_total'], 0, ',', '.') ?></strong></td>
                    <td>$<?= number_format($user['monto_total'] / $user['num_ventas'], 0, ',', '.') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="no-data">
            <i class="fas fa-inbox"></i>
            <p>No hay datos de ventas por usuario</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Tabla Stock Bajo -->
    <div class="table-card">
        <h3><i class="fas fa-exclamation-triangle"></i> Productos con Stock Bajo</h3>
        <?php if (count($productos_stock_bajo) > 0): ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Stock Actual</th>
                    <th>Stock Mínimo</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos_stock_bajo as $producto): ?>
                <tr>
                    <td><?= htmlspecialchars($producto['codigo']) ?></td>
                    <td><?= htmlspecialchars($producto['nombre']) ?></td>
                    <td><?= $producto['stock'] ?></td>
                    <td><?= $producto['stock_minimo'] ?></td>
                    <td>
                        <?php if ($producto['stock'] == 0): ?>
                            <span class="badge danger">Sin Stock</span>
                        <?php else: ?>
                            <span class="badge warning">Stock Bajo</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="no-data">
            <i class="fas fa-check-circle" style="color: var(--color-green);"></i>
            <p>Todos los productos tienen stock adecuado</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Usuario -->
<div class="modal-overlay" id="modalOverlay"></div>
<div class="user-modal" id="userModal">
    <img src="../assets/images/user-avatar.png" alt="Usuario" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Ccircle cx=%2250%22 cy=%2250%22 r=%2250%22 fill=%22%23007bff%22/%3E%3Ctext x=%2250%22 y=%2265%22 font-size=%2250%22 text-anchor=%22middle%22 fill=%22white%22%3E👤%3C/text%3E%3C/svg%3E'">
    <h3><?= htmlspecialchars($usuario) ?></h3>
    <p><span class="status-indicator"></span> En línea</p>
    <p><strong>Rol:</strong> <?= htmlspecialchars($rol) ?></p>
    <p><strong>Empresa:</strong> <?= htmlspecialchars($empresa) ?></p>
    <button class="close-modal-btn" onclick="cerrarModal()">Cerrar</button>
</div>

<script>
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

// Modal Functions
document.getElementById('userInfo').addEventListener('click', () => {
    document.getElementById('userModal').classList.add('active');
    document.getElementById('modalOverlay').classList.add('active');
});

function cerrarModal() {
    document.getElementById('userModal').classList.remove('active');
    document.getElementById('modalOverlay').classList.remove('active');
}

document.getElementById('modalOverlay').addEventListener('click', cerrarModal);

// Settings & Notifications
document.getElementById('settings').addEventListener('click', () => {
    alert('⚙️ Configuración próximamente');
});

document.getElementById('notifications').addEventListener('click', () => {
    alert('🔔 Notificaciones\n\n<?= count($productos_stock_bajo) ?> productos con stock bajo');
});

// Gráfico Ventas por Día
const ventasDiaCtx = document.getElementById('ventasDiaChart');
const ventasDiaData = <?= json_encode($ventas_por_dia) ?>;

new Chart(ventasDiaCtx, {
    type: 'line',
    data: {
        labels: ventasDiaData.map(item => item.fecha),
        datasets: [{
            label: 'Monto de Ventas',
            data: ventasDiaData.map(item => parseFloat(item.monto)),
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: true }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: value => '$' + value.toLocaleString()
                }
            }
        }
    }
});

// Gráfico Top Productos
const productosCtx = document.getElementById('productosChart');
const productosData = <?= json_encode(array_slice($productos_vendidos, 0, 5)) ?>;

new Chart(productosCtx, {
    type: 'bar',
    data: {
        labels: productosData.map(item => item.nombre),
        datasets: [{
            label: 'Cantidad Vendida',
            data: productosData.map(item => parseInt(item.cantidad_vendida)),
            backgroundColor: [
                'rgba(0, 123, 255, 0.8)',
                'rgba(40, 167, 69, 0.8)',
                'rgba(255, 193, 7, 0.8)',
                'rgba(253, 126, 20, 0.8)',
                'rgba(111, 66, 193, 0.8)'
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});

// Funciones de Exportación
function exportarPDF() {
    alert('📄 Generando PDF...\n\nEsta función exportará el reporte completo en formato PDF.');
}

function exportarExcel() {
    alert('📊 Generando Excel...\n\nEsta función exportará el reporte completo en formato Excel.');
}
</script>

</body>
</html>