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

// ===== PROCESAMIENTO DE ACCIONES =====
$mensaje = '';
$tipo_mensaje = '';

// Crear proveedor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_proveedor'])) {
    $nombre = trim($_POST['nombre']);
    $nit = trim($_POST['nit']);
    $telefono = trim($_POST['telefono']);
    $email = trim($_POST['email']);
    $direccion = trim($_POST['direccion']);
    $contacto = trim($_POST['contacto']);
    $tipo_producto = trim($_POST['tipo_producto']);
    
    $stmt = $mysqli->prepare("INSERT INTO proveedores (nombre, nit, telefono, email, direccion, contacto, tipo_producto) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $nombre, $nit, $telefono, $email, $direccion, $contacto, $tipo_producto);
    
    if ($stmt->execute()) {
        $mensaje = "Proveedor creado exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al crear proveedor: " . $stmt->error;
        $tipo_mensaje = "error";
    }
    $stmt->close();
}

// Actualizar proveedor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_proveedor'])) {
    $id = $_POST['id'];
    $nombre = trim($_POST['nombre']);
    $nit = trim($_POST['nit']);
    $telefono = trim($_POST['telefono']);
    $email = trim($_POST['email']);
    $direccion = trim($_POST['direccion']);
    $contacto = trim($_POST['contacto']);
    $tipo_producto = trim($_POST['tipo_producto']);
    
    $stmt = $mysqli->prepare("UPDATE proveedores SET nombre=?, nit=?, telefono=?, email=?, direccion=?, contacto=?, tipo_producto=? WHERE id=?");
    $stmt->bind_param("sssssssi", $nombre, $nit, $telefono, $email, $direccion, $contacto, $tipo_producto, $id);
    
    if ($stmt->execute()) {
        $mensaje = "Proveedor actualizado exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al actualizar proveedor";
        $tipo_mensaje = "error";
    }
    $stmt->close();
}

// Eliminar proveedor
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    
    $stmt = $mysqli->prepare("DELETE FROM proveedores WHERE id=?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $mensaje = "Proveedor eliminado exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al eliminar proveedor";
        $tipo_mensaje = "error";
    }
    $stmt->close();
}

// Obtener proveedores
$query = "SELECT * FROM proveedores ORDER BY nombre ASC";
$result_proveedores = $mysqli->query($query);
$proveedores = [];
while ($row = $result_proveedores->fetch_assoc()) {
    $proveedores[] = $row;
}

// Estadísticas
$total_proveedores = count($proveedores);
$proveedores_activos = count(array_filter($proveedores, fn($p) => isset($p['estado']) && $p['estado'] == 'Activo'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InModa - Proveedores</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .proveedores-container {
            margin-left: 260px;
            padding: 30px;
            background-color: var(--color-background-main);
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, #fd7e14, #dc6502);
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

        .btn-nuevo {
            background: white;
            color: #fd7e14;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-nuevo:hover {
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

        .stat-icon.orange { background: linear-gradient(135deg, #fd7e14, #dc6502); color: white; }
        .stat-icon.green { background: linear-gradient(135deg, #28a745, #1e7e34); color: white; }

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

        .proveedores-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .proveedores-card h3 {
            margin: 0 0 20px 0;
            font-size: 1.3em;
        }

        .search-bar {
            margin-bottom: 20px;
        }

        .search-bar input {
            width: 100%;
            padding: 12px 20px;
            border: 2px solid var(--color-secondary-grey);
            border-radius: 8px;
            font-size: 1em;
        }

        .proveedores-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }

        .proveedor-card {
            background: var(--color-background-main);
            border: 2px solid var(--color-secondary-grey);
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .proveedor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .proveedor-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .proveedor-header h4 {
            margin: 0;
            color: #fd7e14;
            font-size: 1.2em;
        }

        .proveedor-info {
            margin-bottom: 10px;
        }

        .proveedor-info p {
            margin: 5px 0;
            color: var(--color-text-black);
            font-size: 0.95em;
        }

        .proveedor-info i {
            width: 20px;
            color: #fd7e14;
        }

        .proveedor-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--color-secondary-grey);
        }

        .btn-action {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9em;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-edit {
            background: var(--color-button-yellow);
            color: var(--color-text-black);
        }

        .btn-edit:hover {
            background: #ffc107;
        }

        .btn-delete {
            background: var(--color-red);
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .badge.ropa { background: #e3f2fd; color: #1976d2; }
        .badge.accesorios { background: #f3e5f5; color: #7b1fa2; }
        .badge.calzado { background: #fff3e0; color: #f57c00; }
        .badge.textil { background: #e8f5e9; color: #388e3c; }

        /* Modal */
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
            width: 700px;
            max-width: 90%;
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
            color: #fd7e14;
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
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--color-secondary-grey);
            border-radius: 8px;
            font-size: 1em;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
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
            background: #fd7e14;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
        }

        .btn-cancel {
            background: var(--color-secondary-grey);
            color: var(--color-text-black);
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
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

        .no-data {
            text-align: center;
            padding: 50px;
            color: var(--color-light-grey-text);
        }

        .no-data i {
            font-size: 4em;
            margin-bottom: 20px;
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
            <li><a href="proveedores.php" class="active"><i class="fas fa-truck"></i> <span>Proveedores</span></a></li>
            <li><a href="reportes.php"><i class="fas fa-chart-bar"></i> <span>Reportes</span></a></li>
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
<div class="proveedores-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-truck-loading"></i> Gestión de Proveedores</h1>
            <p style="margin: 5px 0 0 0; opacity: 0.9;">Administra tus proveedores</p>
        </div>
        <button class="btn-nuevo" onclick="abrirModalNuevo()">
            <i class="fas fa-plus"></i> Nuevo Proveedor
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
            <div class="stat-icon orange">
                <i class="fas fa-truck"></i>
            </div>
            <div class="stat-info">
                <h3>Total Proveedores</h3>
                <p><?= $total_proveedores ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <h3>Proveedores Activos</h3>
                <p><?= $proveedores_activos ?: $total_proveedores ?></p>
            </div>
        </div>
    </div>

    <!-- Lista de Proveedores -->
    <div class="proveedores-card">
        <h3><i class="fas fa-list"></i> Listado de Proveedores</h3>
        
        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="🔍 Buscar proveedor..." onkeyup="filtrarProveedores()">
        </div>

        <?php if (count($proveedores) > 0): ?>
        <div class="proveedores-grid" id="proveedoresGrid">
            <?php foreach ($proveedores as $proveedor): ?>
            <div class="proveedor-card" data-search="<?= strtolower(htmlspecialchars($proveedor['nombre'] . ' ' . $proveedor['nit'] . ' ' . $proveedor['tipo_producto'])) ?>">
                <div class="proveedor-header">
                    <h4><?= htmlspecialchars($proveedor['nombre']) ?></h4>
                    <span class="badge <?= strtolower(str_replace(' ', '', $proveedor['tipo_producto'] ?? 'ropa')) ?>">
                        <?= htmlspecialchars($proveedor['tipo_producto'] ?? 'Ropa') ?>
                    </span>
                </div>
                
                <div class="proveedor-info">
                    <p><i class="fas fa-id-card"></i> <strong>NIT:</strong> <?= htmlspecialchars($proveedor['nit']) ?></p>
                    <p><i class="fas fa-phone"></i> <?= htmlspecialchars($proveedor['telefono']) ?></p>
                    <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($proveedor['email']) ?></p>
                    <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($proveedor['direccion']) ?></p>
                    <p><i class="fas fa-user-tie"></i> <strong>Contacto:</strong> <?= htmlspecialchars($proveedor['contacto']) ?></p>
                </div>

                <div class="proveedor-actions">
                    <button class="btn-action btn-edit" onclick='editarProveedor(<?= json_encode($proveedor) ?>)'>
                        <i class="fas fa-edit"></i> Editar
                    </button>
                    <button class="btn-action btn-delete" onclick="eliminarProveedor(<?= $proveedor['id'] ?>, '<?= htmlspecialchars($proveedor['nombre']) ?>')">
                        <i class="fas fa-trash"></i> Eliminar
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="no-data">
            <i class="fas fa-truck"></i>
            <p>No hay proveedores registrados</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Nuevo/Editar Proveedor -->
<div class="modal" id="modalProveedor">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitulo"><i class="fas fa-truck-loading"></i> Nuevo Proveedor</h2>
            <button class="close-modal" onclick="cerrarModal()">&times;</button>
        </div>

        <form method="POST" action="" id="formProveedor">
            <input type="hidden" name="id" id="proveedorId">
            
            <div class="form-grid">
                <div class="form-group">
                    <label><i class="fas fa-building"></i> Nombre de Empresa *</label>
                    <input type="text" name="nombre" id="proveedorNombre" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-id-card"></i> NIT *</label>
                    <input type="text" name="nit" id="proveedorNit" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Teléfono *</label>
                    <input type="tel" name="telefono" id="proveedorTelefono" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email *</label>
                    <input type="email" name="email" id="proveedorEmail" required>
                </div>

                <div class="form-group full-width">
                    <label><i class="fas fa-map-marker-alt"></i> Dirección *</label>
                    <input type="text" name="direccion" id="proveedorDireccion" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-user-tie"></i> Persona de Contacto *</label>
                    <input type="text" name="contacto" id="proveedorContacto" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-tags"></i> Tipo de Producto *</label>
                    <select name="tipo_producto" id="proveedorTipo" required>
                        <option value="Ropa">Ropa</option>
                        <option value="Accesorios">Accesorios</option>
                        <option value="Calzado">Calzado</option>
                        <option value="Textil">Textil</option>
                        <option value="Mixto">Mixto</option>
                    </select>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="cerrarModal()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="submit" class="btn-submit" name="crear_proveedor" id="btnSubmit">
                    <i class="fas fa-save"></i> Guardar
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

// Modal Usuario Info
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
document.getElementById('notifications').addEventListener('click', () => alert('🔔 <?= $total_proveedores ?> proveedores registrados'));

// Modal Proveedor
function abrirModalNuevo() {
    document.getElementById('modalTitulo').innerHTML = '<i class="fas fa-truck-loading"></i> Nuevo Proveedor';
    document.getElementById('formProveedor').reset();
    document.getElementById('proveedorId').value = '';
    document.getElementById('btnSubmit').name = 'crear_proveedor';
    document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save"></i> Crear Proveedor';
    document.getElementById('modalProveedor').classList.add('active');
}

function editarProveedor(proveedor) {
    document.getElementById('modalTitulo').innerHTML = '<i class="fas fa-edit"></i> Editar Proveedor';
    document.getElementById('proveedorId').value = proveedor.id;
    document.getElementById('proveedorNombre').value = proveedor.nombre;
    document.getElementById('proveedorNit').value = proveedor.nit;
    document.getElementById('proveedorTelefono').value = proveedor.telefono;
    document.getElementById('proveedorEmail').value = proveedor.email;
    document.getElementById('proveedorDireccion').value = proveedor.direccion;
    document.getElementById('proveedorContacto').value = proveedor.contacto;
    document.getElementById('proveedorTipo').value = proveedor.tipo_producto;
    document.getElementById('btnSubmit').name = 'actualizar_proveedor';
    document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save"></i> Actualizar';
    document.getElementById('modalProveedor').classList.add('active');
}

function cerrarModal() {
    document.getElementById('modalProveedor').classList.remove('active');
}

function eliminarProveedor(id, nombre) {
    if (confirm(`¿Estás seguro de eliminar el proveedor "${nombre}"?\n\nEsta acción no se puede deshacer.`)) {
        window.location.href = `?eliminar=${id}`;
    }
}

// Filtrar proveedores
function filtrarProveedores() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toLowerCase();
    const cards = document.querySelectorAll('.proveedor-card');

    cards.forEach(card => {
        const searchText = card.getAttribute('data-search');
        if (searchText.includes(filter)) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}
</script>

</body>
</html>