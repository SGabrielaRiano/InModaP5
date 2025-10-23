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

// Crear nuevo usuario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_usuario'])) {
    $nombre = trim($_POST['nombre']);
    $usuario_nuevo = trim($_POST['usuario']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $rol_nuevo = $_POST['rol'];
    $estado = $_POST['estado'];
    
    $stmt = $mysqli->prepare("INSERT INTO usuarios (nombre, usuario, email, password, rol, estado) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $nombre, $usuario_nuevo, $email, $password, $rol_nuevo, $estado);
    
    if ($stmt->execute()) {
        $mensaje = "Usuario creado exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al crear usuario: " . $stmt->error;
        $tipo_mensaje = "error";
    }
    $stmt->close();
}

// Actualizar usuario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_usuario'])) {
    $id = $_POST['id'];
    $nombre = trim($_POST['nombre']);
    $usuario_upd = trim($_POST['usuario']);
    $email = trim($_POST['email']);
    $rol_upd = $_POST['rol'];
    $estado = $_POST['estado'];
    
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare("UPDATE usuarios SET nombre=?, usuario=?, email=?, password=?, rol=?, estado=? WHERE id=?");
        $stmt->bind_param("ssssssi", $nombre, $usuario_upd, $email, $password, $rol_upd, $estado, $id);
    } else {
        $stmt = $mysqli->prepare("UPDATE usuarios SET nombre=?, usuario=?, email=?, rol=?, estado=? WHERE id=?");
        $stmt->bind_param("sssssi", $nombre, $usuario_upd, $email, $rol_upd, $estado, $id);
    }
    
    if ($stmt->execute()) {
        $mensaje = "Usuario actualizado exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al actualizar usuario";
        $tipo_mensaje = "error";
    }
    $stmt->close();
}

// Eliminar usuario
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    
    // No permitir eliminar el propio usuario
    if ($id == $_SESSION['user_id']) {
        $mensaje = "No puedes eliminar tu propio usuario";
        $tipo_mensaje = "error";
    } else {
        $stmt = $mysqli->prepare("DELETE FROM usuarios WHERE id=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $mensaje = "Usuario eliminado exitosamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al eliminar usuario";
            $tipo_mensaje = "error";
        }
        $stmt->close();
    }
}

// Obtener todos los usuarios
$query = "SELECT id, nombre, usuario, email, rol, estado, fecha_registro FROM usuarios ORDER BY fecha_registro DESC";
$result_usuarios = $mysqli->query($query);
$usuarios = [];
while ($row = $result_usuarios->fetch_assoc()) {
    $usuarios[] = $row;
}

// Estadísticas
$total_usuarios = count($usuarios);
$usuarios_activos = count(array_filter($usuarios, fn($u) => $u['estado'] == 'Activo'));
$usuarios_administradores = count(array_filter($usuarios, fn($u) => $u['rol'] == 'Administrador'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InModa - Usuarios</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .usuarios-container {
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
            color: var(--color-primary-blue);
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

        .stat-icon.blue { background: linear-gradient(135deg, #007bff, #0056b3); color: white; }
        .stat-icon.green { background: linear-gradient(135deg, #28a745, #1e7e34); color: white; }
        .stat-icon.purple { background: linear-gradient(135deg, #6f42c1, #5a32a3); color: white; }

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

        .usuarios-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .usuarios-card h3 {
            margin: 0 0 20px 0;
            font-size: 1.3em;
        }

        .search-bar {
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
        }

        .search-bar input {
            flex: 1;
            padding: 12px 20px;
            border: 2px solid var(--color-secondary-grey);
            border-radius: 8px;
            font-size: 1em;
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

        .badge.activo { background: #d4edda; color: #28a745; }
        .badge.inactivo { background: #f8d7da; color: #dc3545; }
        .badge.admin { background: #cce5ff; color: #007bff; }
        .badge.vendedor { background: #fff3cd; color: #fd7e14; }

        .btn-action {
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9em;
            margin-right: 5px;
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
            width: 600px;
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
            color: var(--color-primary-blue);
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5em;
            cursor: pointer;
            color: var(--color-light-grey-text);
        }

        .form-group {
            margin-bottom: 20px;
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

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid var(--color-secondary-grey);
        }

        .btn-submit {
            background: var(--color-primary-blue);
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

        .alert i {
            font-size: 1.2em;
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
            <li><a href="reportes.php"><i class="fas fa-chart-bar"></i> <span>Reportes</span></a></li>
            <li><a href="usuarios.php" class="active"><i class="fas fa-user-cog"></i> <span>Usuarios</span></a></li>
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
<div class="usuarios-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-users-cog"></i> Gestión de Usuarios</h1>
            <p style="margin: 5px 0 0 0; opacity: 0.9;">Administra los usuarios del sistema</p>
        </div>
        <button class="btn-nuevo" onclick="abrirModalNuevo()">
            <i class="fas fa-plus"></i> Nuevo Usuario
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
            <div class="stat-icon blue">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3>Total Usuarios</h3>
                <p><?= $total_usuarios ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-info">
                <h3>Usuarios Activos</h3>
                <p><?= $usuarios_activos ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="stat-info">
                <h3>Administradores</h3>
                <p><?= $usuarios_administradores ?></p>
            </div>
        </div>
    </div>

    <!-- Lista de Usuarios -->
    <div class="usuarios-card">
        <h3><i class="fas fa-list"></i> Lista de Usuarios</h3>
        
        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="🔍 Buscar por nombre, usuario o email..." onkeyup="filtrarUsuarios()">
        </div>

        <table class="data-table" id="tablaUsuarios">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Usuario</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Fecha Registro</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $user): ?>
                <tr>
                    <td>#<?= $user['id'] ?></td>
                    <td><i class="fas fa-user"></i> <?= htmlspecialchars($user['nombre']) ?></td>
                    <td><?= htmlspecialchars($user['usuario']) ?></td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td>
                        <span class="badge <?= strtolower($user['rol']) == 'administrador' ? 'admin' : 'vendedor' ?>">
                            <?= $user['rol'] ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= strtolower($user['estado']) ?>">
                            <?= $user['estado'] ?>
                        </span>
                    </td>
                    <td><?= date('d/m/Y', strtotime($user['fecha_registro'])) ?></td>
                    <td>
                        <button class="btn-action btn-edit" onclick='editarUsuario(<?= json_encode($user) ?>)'>
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                        <button class="btn-action btn-delete" onclick="eliminarUsuario(<?= $user['id'] ?>, '<?= htmlspecialchars($user['nombre']) ?>')">
                            <i class="fas fa-trash"></i> Eliminar
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Nuevo/Editar Usuario -->
<div class="modal" id="modalUsuario">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitulo"><i class="fas fa-user-plus"></i> Nuevo Usuario</h2>
            <button class="close-modal" onclick="cerrarModal()">&times;</button>
        </div>

        <form method="POST" action="" id="formUsuario">
            <input type="hidden" name="id" id="userId">
            
            <div class="form-group">
                <label><i class="fas fa-user"></i> Nombre Completo *</label>
                <input type="text" name="nombre" id="userName" required>
            </div>

            <div class="form-group">
                <label><i class="fas fa-id-badge"></i> Usuario *</label>
                <input type="text" name="usuario" id="userUsername" required>
            </div>

            <div class="form-group">
                <label><i class="fas fa-envelope"></i> Email *</label>
                <input type="email" name="email" id="userEmail" required>
            </div>

            <div class="form-group">
                <label><i class="fas fa-lock"></i> Contraseña <span id="passwordHint">(Dejar vacío para mantener actual)</span></label>
                <input type="password" name="password" id="userPassword">
            </div>

            <div class="form-group">
                <label><i class="fas fa-user-tag"></i> Rol *</label>
                <select name="rol" id="userRol" required>
                    <option value="Administrador">Administrador</option>
                    <option value="Vendedor">Vendedor</option>
                </select>
            </div>

            <div class="form-group">
                <label><i class="fas fa-toggle-on"></i> Estado *</label>
                <select name="estado" id="userEstado" required>
                    <option value="Activo">Activo</option>
                    <option value="Inactivo">Inactivo</option>
                </select>
            </div>

            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="cerrarModal()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="submit" class="btn-submit" name="crear_usuario" id="btnSubmit">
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
document.getElementById('settings').addEventListener('click', () => {
    alert('⚙️ Configuración próximamente');
});

document.getElementById('notifications').addEventListener('click', () => {
    alert('🔔 Notificaciones\n\n<?= $total_usuarios ?> usuarios registrados\n<?= $usuarios_activos ?> usuarios activos');
});

// Modal Nuevo/Editar Usuario
function abrirModalNuevo() {
    document.getElementById('modalTitulo').innerHTML = '<i class="fas fa-user-plus"></i> Nuevo Usuario';
    document.getElementById('formUsuario').reset();
    document.getElementById('userId').value = '';
    document.getElementById('btnSubmit').name = 'crear_usuario';
    document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save"></i> Crear Usuario';
    document.getElementById('passwordHint').style.display = 'none';
    document.getElementById('userPassword').required = true;
    document.getElementById('modalUsuario').classList.add('active');
}

function editarUsuario(user) {
    document.getElementById('modalTitulo').innerHTML = '<i class="fas fa-edit"></i> Editar Usuario';
    document.getElementById('userId').value = user.id;
    document.getElementById('userName').value = user.nombre;
    document.getElementById('userUsername').value = user.usuario;
    document.getElementById('userEmail').value = user.email;
    document.getElementById('userRol').value = user.rol;
    document.getElementById('userEstado').value = user.estado;
    document.getElementById('userPassword').value = '';
    document.getElementById('btnSubmit').name = 'actualizar_usuario';
    document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save"></i> Actualizar';
    document.getElementById('passwordHint').style.display = 'inline';
    document.getElementById('userPassword').required = false;
    document.getElementById('modalUsuario').classList.add('active');
}

function cerrarModal() {
    document.getElementById('modalUsuario').classList.remove('active');
}

function eliminarUsuario(id, nombre) {
    if (confirm(`¿Estás seguro de eliminar el usuario "${nombre}"?\n\nEsta acción no se puede deshacer.`)) {
        window.location.href = `?eliminar=${id}`;
    }
}

// Filtrar usuarios
function filtrarUsuarios() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toLowerCase();
    const table = document.getElementById('tablaUsuarios');
    const rows = table.getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const text = row.textContent.toLowerCase();
        
        if (text.includes(filter)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    }
}
</script>

</body>
</html>