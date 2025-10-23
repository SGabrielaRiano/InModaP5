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

// ===== PROCESAMIENTO DE ACCIONES (solo admin) =====
$mensaje = '';
$tipo_mensaje = '';

// Crear nota (solo admin)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_nota']) && $es_admin) {
    $titulo = trim($_POST['titulo']);
    $contenido = trim($_POST['contenido']);
    $categoria = $_POST['categoria'];
    $prioridad = $_POST['prioridad'];
    
    $stmt = $mysqli->prepare("INSERT INTO notas (usuario_id, titulo, contenido, categoria, prioridad, fecha_creacion) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("issss", $user_id, $titulo, $contenido, $categoria, $prioridad);
    
    if ($stmt->execute()) {
        $mensaje = "Nota creada exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al crear nota: " . $stmt->error;
        $tipo_mensaje = "error";
    }
    $stmt->close();
}

// Actualizar nota (solo admin)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_nota']) && $es_admin) {
    $id = $_POST['id'];
    $titulo = trim($_POST['titulo']);
    $contenido = trim($_POST['contenido']);
    $categoria = $_POST['categoria'];
    $prioridad = $_POST['prioridad'];
    
    $stmt = $mysqli->prepare("UPDATE notas SET titulo=?, contenido=?, categoria=?, prioridad=?, fecha_modificacion=NOW() WHERE id=?");
    $stmt->bind_param("ssssi", $titulo, $contenido, $categoria, $prioridad, $id);
    
    if ($stmt->execute()) {
        $mensaje = "Nota actualizada exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al actualizar nota";
        $tipo_mensaje = "error";
    }
    $stmt->close();
}

// Eliminar nota (solo admin)
if (isset($_GET['eliminar']) && $es_admin) {
    $id = $_GET['eliminar'];
    
    $stmt = $mysqli->prepare("DELETE FROM notas WHERE id=?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $mensaje = "Nota eliminada exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al eliminar nota";
        $tipo_mensaje = "error";
    }
    $stmt->close();
}

// Marcar como completada (solo admin)
if (isset($_GET['completar']) && $es_admin) {
    $id = $_GET['completar'];
    
    $stmt = $mysqli->prepare("UPDATE notas SET completada = NOT completada WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: notas.php");
    exit();
}

// Obtener notas
$query = "SELECT n.*, u.usuario as autor FROM notas n LEFT JOIN usuarios u ON n.usuario_id = u.id ORDER BY n.fecha_creacion DESC";
$result_notas = $mysqli->query($query);
$notas = [];
while ($row = $result_notas->fetch_assoc()) {
    $notas[] = $row;
}

// Estadísticas
$total_notas = count($notas);
$notas_pendientes = count(array_filter($notas, fn($n) => !$n['completada']));
$notas_completadas = count(array_filter($notas, fn($n) => $n['completada']));
$notas_alta_prioridad = count(array_filter($notas, fn($n) => $n['prioridad'] == 'Alta' && !$n['completada']));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InModa - Notas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .notas-container {
            margin-left: 260px;
            padding: 30px;
            background-color: var(--color-background-main);
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, #6f42c1, #5a32a3);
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

        .btn-nueva-nota {
            background: white;
            color: #6f42c1;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-nueva-nota:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255,255,255,0.3);
        }

        .btn-nueva-nota:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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

        .stat-icon.purple { background: linear-gradient(135deg, #6f42c1, #5a32a3); color: white; }
        .stat-icon.yellow { background: linear-gradient(135deg, #FFD700, #ffc107); color: white; }
        .stat-icon.green { background: linear-gradient(135deg, #28a745, #1e7e34); color: white; }
        .stat-icon.red { background: linear-gradient(135deg, #dc3545, #c82333); color: white; }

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

        .filtros-section {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filtros-section select {
            padding: 10px 15px;
            border: 2px solid var(--color-secondary-grey);
            border-radius: 8px;
            font-size: 0.95em;
            cursor: pointer;
        }

        .notas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .nota-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border-left: 5px solid;
            position: relative;
        }

        .nota-card.completada {
            opacity: 0.7;
            background: #f8f9fa;
        }

        .nota-card.prioridad-alta {
            border-left-color: #dc3545;
        }

        .nota-card.prioridad-media {
            border-left-color: #ffc107;
        }

        .nota-card.prioridad-baja {
            border-left-color: #28a745;
        }

        .nota-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .nota-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .nota-header h4 {
            margin: 0;
            color: var(--color-text-black);
            font-size: 1.2em;
            flex: 1;
        }

        .nota-badges {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
        }

        .badge.alta { background: #f8d7da; color: #721c24; }
        .badge.media { background: #fff3cd; color: #856404; }
        .badge.baja { background: #d4edda; color: #155724; }

        .badge.trabajo { background: #e3f2fd; color: #1976d2; }
        .badge.personal { background: #f3e5f5; color: #7b1fa2; }
        .badge.recordatorio { background: #fff3e0; color: #f57c00; }
        .badge.idea { background: #e8f5e9; color: #388e3c; }

        .badge.completada {
            background: #28a745;
            color: white;
        }

        .nota-contenido {
            color: var(--color-text-black);
            line-height: 1.6;
            margin-bottom: 15px;
            max-height: 150px;
            overflow-y: auto;
        }

        .nota-contenido.completada {
            text-decoration: line-through;
            opacity: 0.6;
        }

        .nota-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid var(--color-secondary-grey);
            font-size: 0.85em;
            color: var(--color-light-grey-text);
        }

        .nota-autor {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .nota-actions {
            display: flex;
            gap: 5px;
        }

        .btn-icon {
            background: none;
            border: none;
            padding: 8px;
            cursor: pointer;
            border-radius: 6px;
            transition: all 0.3s ease;
            font-size: 1em;
        }

        .btn-icon:hover {
            background: var(--color-background-main);
        }

        .btn-icon.edit {
            color: #ffc107;
        }

        .btn-icon.delete {
            color: #dc3545;
        }

        .btn-icon.complete {
            color: #28a745;
        }

        .btn-icon:disabled {
            opacity: 0.3;
            cursor: not-allowed;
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
            color: #6f42c1;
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
            min-height: 150px;
            font-family: inherit;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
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
            background: #6f42c1;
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

        .alert.info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .no-data {
            text-align: center;
            padding: 60px;
            color: var(--color-light-grey-text);
            background: white;
            border-radius: 15px;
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
            <?php if ($es_admin): ?>
            <li><a href="proveedores.php"><i class="fas fa-truck"></i> <span>Proveedores</span></a></li>
            <li><a href="reportes.php"><i class="fas fa-chart-bar"></i> <span>Reportes</span></a></li>
            <li><a href="usuarios.php"><i class="fas fa-user-cog"></i> <span>Usuarios</span></a></li>
            <?php endif; ?>
            <li><a href="notas.php" class="active"><i class="fas fa-sticky-note"></i> <span>Notas</span></a></li>
        </ul>
    </nav>

    <div class="sidebar-footer-icons">
        <i class="fas fa-cog icon" id="settings" title="Configuración"></i>
        <i class="fas fa-bell icon" id="notifications" title="Notificaciones"></i>
        <i class="fas fa-user-circle icon" id="userInfo" title="Perfil"></i>
    </div>
</div>

<!-- Main Content -->
<div class="notas-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-sticky-note"></i> Notas y Recordatorios</h1>
            <p style="margin: 5px 0 0 0; opacity: 0.9;">
                <?= $es_admin ? 'Gestiona tus notas' : 'Ver notas del sistema (Solo lectura)' ?>
            </p>
        </div>
        <button class="btn-nueva-nota" onclick="abrirModalNuevo()" <?= !$es_admin ? 'disabled title="Solo administradores pueden crear notas"' : '' ?>>
            <i class="fas fa-plus"></i> Nueva Nota
        </button>
    </div>

    <?php if ($mensaje): ?>
    <div class="alert <?= $tipo_mensaje ?>">
        <i class="fas fa-<?= $tipo_mensaje == 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= $mensaje ?>
    </div>
    <?php endif; ?>

    <?php if (!$es_admin): ?>
    <div class="alert info">
        <i class="fas fa-info-circle"></i>
        <strong>Modo Solo Lectura:</strong> Como vendedor, puedes ver las notas pero no editarlas ni eliminarlas. Solo los administradores tienen permisos de edición.
    </div>
    <?php endif; ?>

    <!-- Estadísticas -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-sticky-note"></i>
            </div>
            <div class="stat-info">
                <h3>Total Notas</h3>
                <p><?= $total_notas ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon yellow">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <h3>Pendientes</h3>
                <p><?= $notas_pendientes ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <h3>Completadas</h3>
                <p><?= $notas_completadas ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon red">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info">
                <h3>Alta Prioridad</h3>
                <p><?= $notas_alta_prioridad ?></p>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="filtros-section">
        <label style="font-weight: 600;"><i class="fas fa-filter"></i> Filtrar:</label>
        <select id="filtroCategoria" onchange="filtrarNotas()">
            <option value="">Todas las categorías</option>
            <option value="Trabajo">Trabajo</option>
            <option value="Personal">Personal</option>
            <option value="Recordatorio">Recordatorio</option>
            <option value="Idea">Idea</option>
        </select>

        <select id="filtroPrioridad" onchange="filtrarNotas()">
            <option value="">Todas las prioridades</option>
            <option value="Alta">Alta</option>
            <option value="Media">Media</option>
            <option value="Baja">Baja</option>
        </select>

        <select id="filtroEstado" onchange="filtrarNotas()">
            <option value="">Todas</option>
            <option value="pendiente">Pendientes</option>
            <option value="completada">Completadas</option>
        </select>
    </div>

    <!-- Grid de Notas -->
    <?php if (count($notas) > 0): ?>
    <div class="notas-grid" id="notasGrid">
        <?php foreach ($notas as $nota): ?>
        <div class="nota-card <?= $nota['completada'] ? 'completada' : '' ?> prioridad-<?= strtolower($nota['prioridad']) ?>" 
             data-categoria="<?= $nota['categoria'] ?>" 
             data-prioridad="<?= $nota['prioridad'] ?>" 
             data-estado="<?= $nota['completada'] ? 'completada' : 'pendiente' ?>">
            
            <div class="nota-header">
                <h4><?= htmlspecialchars($nota['titulo']) ?></h4>
                <div class="nota-badges">
                    <?php if ($nota['completada']): ?>
                    <span class="badge completada"><i class="fas fa-check"></i> Completada</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="nota-badges" style="margin-bottom: 15px;">
                <span class="badge <?= strtolower($nota['categoria']) ?>">
                    <?= $nota['categoria'] ?>
                </span>
                <span class="badge <?= strtolower($nota['prioridad']) ?>">
                    <?= $nota['prioridad'] ?>
                </span>
            </div>

            <div class="nota-contenido <?= $nota['completada'] ? 'completada' : '' ?>">
                <?= nl2br(htmlspecialchars($nota['contenido'])) ?>
            </div>

            <div class="nota-footer">
                <div class="nota-autor">
                    <i class="fas fa-user"></i>
                    <span><?= htmlspecialchars($nota['autor'] ?? 'Sistema') ?></span>
                    <span style="margin-left: 10px;">• <?= date('d/m/Y', strtotime($nota['fecha_creacion'])) ?></span>
                </div>

                <div class="nota-actions">
                    <button class="btn-icon complete" 
                            onclick="<?= $es_admin ? "completarNota({$nota['id']})" : "alert('⚠️ Solo administradores pueden marcar notas')" ?>"
                            title="<?= $nota['completada'] ? 'Marcar como pendiente' : 'Marcar como completada' ?>"
                            <?= !$es_admin ? 'disabled' : '' ?>>
                        <i class="fas fa-check-circle"></i>
                    </button>
                    <button class="btn-icon edit" 
                            onclick="<?= $es_admin ? "editarNota(" . json_encode($nota) . ")" : "alert('⚠️ Solo administradores pueden editar notas')" ?>"
                            title="Editar nota"
                            <?= !$es_admin ? 'disabled' : '' ?>>
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-icon delete" 
                            onclick="<?= $es_admin ? "eliminarNota({$nota['id']}, '" . htmlspecialchars($nota['titulo']) . "')" : "alert('⚠️ Solo administradores pueden eliminar notas')" ?>"
                            title="Eliminar nota"
                            <?= !$es_admin ? 'disabled' : '' ?>>
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="no-data">
        <i class="fas fa-sticky-note"></i>
        <p>No hay notas registradas</p>
        <?php if ($es_admin): ?>
        <button class="btn-nueva-nota" onclick="abrirModalNuevo()" style="margin-top: 20px;">
            <i class="fas fa-plus"></i> Crear primera nota
        </button>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Nueva/Editar Nota -->
<?php if ($es_admin): ?>
<div class="modal" id="modalNota">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitulo"><i class="fas fa-sticky-note"></i> Nueva Nota</h2>
            <button class="close-modal" onclick="cerrarModal()">&times;</button>
        </div>

        <form method="POST" action="" id="formNota">
            <input type="hidden" name="id" id="notaId">
            
            <div class="form-group">
                <label><i class="fas fa-heading"></i> Título *</label>
                <input type="text" name="titulo" id="notaTitulo" required placeholder="Título de la nota">
            </div>

            <div class="form-group">
                <label><i class="fas fa-align-left"></i> Contenido *</label>
                <textarea name="contenido" id="notaContenido" required placeholder="Escribe el contenido de la nota..."></textarea>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Categoría *</label>
                    <select name="categoria" id="notaCategoria" required>
                        <option value="Trabajo">Trabajo</option>
                        <option value="Personal">Personal</option>
                        <option value="Recordatorio">Recordatorio</option>
                        <option value="Idea">Idea</option>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-exclamation-circle"></i> Prioridad *</label>
                    <select name="prioridad" id="notaPrioridad" required>
                        <option value="Baja">Baja</option>
                        <option value="Media" selected>Media</option>
                        <option value="Alta">Alta</option>
                    </select>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="cerrarModal()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="submit" class="btn-submit" name="crear_nota" id="btnSubmit">
                    <i class="fas fa-save"></i> Guardar Nota
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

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
document.getElementById('notifications').addEventListener('click', () => alert('🔔 Notificaciones\n\n<?= $notas_pendientes ?> notas pendientes\n<?= $notas_alta_prioridad ?> de alta prioridad'));

<?php if ($es_admin): ?>
// Modal Nota (solo para admin)
function abrirModalNuevo() {
    document.getElementById('modalTitulo').innerHTML = '<i class="fas fa-sticky-note"></i> Nueva Nota';
    document.getElementById('formNota').reset();
    document.getElementById('notaId').value = '';
    document.getElementById('btnSubmit').name = 'crear_nota';
    document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save"></i> Crear Nota';
    document.getElementById('modalNota').classList.add('active');
}

function editarNota(nota) {
    document.getElementById('modalTitulo').innerHTML = '<i class="fas fa-edit"></i> Editar Nota';
    document.getElementById('notaId').value = nota.id;
    document.getElementById('notaTitulo').value = nota.titulo;
    document.getElementById('notaContenido').value = nota.contenido;
    document.getElementById('notaCategoria').value = nota.categoria;
    document.getElementById('notaPrioridad').value = nota.prioridad;
    document.getElementById('btnSubmit').name = 'actualizar_nota';
    document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save"></i> Actualizar';
    document.getElementById('modalNota').classList.add('active');
}

function cerrarModal() {
    document.getElementById('modalNota').classList.remove('active');
}

function eliminarNota(id, titulo) {
    if (confirm(`¿Estás seguro de eliminar la nota "${titulo}"?\n\nEsta acción no se puede deshacer.`)) {
        window.location.href = `?eliminar=${id}`;
    }
}

function completarNota(id) {
    window.location.href = `?completar=${id}`;
}
<?php else: ?>
function abrirModalNuevo() {
    alert('⚠️ Solo administradores pueden crear notas');
}
<?php endif; ?>

// Filtrar notas
function filtrarNotas() {
    const categoria = document.getElementById('filtroCategoria').value.toLowerCase();
    const prioridad = document.getElementById('filtroPrioridad').value.toLowerCase();
    const estado = document.getElementById('filtroEstado').value;
    
    const cards = document.querySelectorAll('.nota-card');
    
    cards.forEach(card => {
        const cardCategoria = card.dataset.categoria.toLowerCase();
        const cardPrioridad = card.dataset.prioridad.toLowerCase();
        const cardEstado = card.dataset.estado;
        
        const matchCategoria = !categoria || cardCategoria === categoria;
        const matchPrioridad = !prioridad || cardPrioridad === prioridad;
        const matchEstado = !estado || cardEstado === estado;
        
        if (matchCategoria && matchPrioridad && matchEstado) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}
</script>

</body>
</html>