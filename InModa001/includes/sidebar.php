<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($base === '') $base = '.';
$nombre = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Invitado';
$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'Vendedor';
?>

<aside class="sidebar">
    <!-- Encabezado -->
    <div>
        <div class="sidebar-header">
            <img src="<?= $base ?>/assets/images/inmoda-logo.png" alt="Logo" class="logo-main">
            <h2>InModa</h2>
        </div>

        <!-- Menú principal -->
        <nav class="sidebar-nav">
            <ul>
                <li><a href="<?= $base ?>/index.php">🏠 Inicio</a></li>

                <!-- Productos -->
                <li class="has-submenu sidebar-toggle">
                    <a href="#">🛍️ Productos <span class="dropdown-arrow">▼</span></a>
                    <ul class="submenu">
                        <li><a href="<?= $base ?>/modules/productos.php">Ver Productos</a></li>
                        <li><a href="<?= $base ?>/modules/agregar_producto.php">Agregar</a></li>
                        <li><a href="<?= $base ?>/modules/modificar_producto.php">Modificar</a></li>
                        <li><a href="<?= $base ?>/modules/eliminar_producto.php">Eliminar</a></li>
                    </ul>
                </li>

                <!-- Inventario -->
                <li><a href="<?= $base ?>/modules/inventario.php">📦 Inventario</a></li>

                <!-- Ventas -->
                <li><a href="<?= $base ?>/modules/ventas.php">💰 Ventas</a></li>

                <!-- Proveedores -->
                <li class="has-submenu sidebar-toggle">
                    <a href="#">🚚 Proveedores <span class="dropdown-arrow">▼</span></a>
                    <ul class="submenu">
                        <li><a href="<?= $base ?>/modules/proveedores.php">Ver Proveedores</a></li>
                        <li><a href="<?= $base ?>/modules/agregar_proveedores.php">Agregar</a></li>
                        <li><a href="<?= $base ?>/modules/modificar_proveedores.php">Modificar</a></li>
                        <li><a href="<?= $base ?>/modules/eliminar_proveedores.php">Eliminar</a></li>
                    </ul>
                </li>

                <!-- Usuarios (solo admin) -->
                <?php if ($rol === 'Administrador'): ?>
                    <li><a href="<?= $base ?>/modules/usuarios.php">👥 Usuarios</a></li>
                <?php endif; ?>

                <!-- Reportes -->
                <li><a href="<?= $base ?>/modules/reportes.php">📊 Reportes</a></li>

                <!-- Notas -->
                <li><a href="<?= $base ?>/modules/notas.php">🗒️ Notas</a></li>

                <!-- Calendario -->
                <li><a href="#" id="calendarBtn">📅 Calendario</a></li>
            </ul>
        </nav>
    </div>

    <!-- Iconos inferiores -->
    <div class="sidebar-footer-icons">
        <span class="icon user-icon" title="Perfil">👤</span>
        <span class="icon settings-icon" title="Ajustes">⚙️</span>
        <span class="icon logout-icon" title="Salir">🔒</span>
    </div>
</aside>

<!-- Panel de usuario -->
<div class="user-panel" id="userPanel">
    <img src="<?= $base ?>/assets/images/profile-default.png" alt="Usuario" class="user-avatar">
    <h3><?= htmlspecialchars($nombre) ?></h3>
    <p><span class="status-dot online"></span> En línea</p>
    <p><strong>Rol:</strong> <?= htmlspecialchars($rol) ?></p>
</div>

<!-- Modal calendario -->
<div id="calendarModal" class="calendar-modal">
    <div class="calendar-content">
        <h3>📅 Turnos del Personal</h3>
        <div id="calendar"></div>
        <button id="editCalendar" class="btn-update">✏️ Modificar Turnos</button>
        <button id="closeCalendar" class="btn-cancel-notes">Cerrar</button>
    </div>
</div>

<!-- === JS Funcionalidad === -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Submenús desplegables
    document.querySelectorAll('.sidebar-toggle > a').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const li = link.parentElement;
            const submenu = li.querySelector('.submenu');
            li.classList.toggle('active');
            submenu.classList.toggle('active');
        });
    });

    // Icono de ajustes
    document.querySelector('.settings-icon').addEventListener('click', () => {
        window.location.href = "<?= $base ?>/modules/ajustes.php";
    });

    // Icono de logout
    document.querySelector('.logout-icon').addEventListener('click', () => {
        window.location.href = "<?= $base ?>/logout.php";
    });

    // Panel de usuario
    const userIcon = document.querySelector('.user-icon');
    const userPanel = document.getElementById('userPanel');
    userIcon.addEventListener('click', () => {
        userPanel.classList.toggle('active');
    });

    // Calendario funcional
    const calendarBtn = document.getElementById('calendarBtn');
    const calendarModal = document.getElementById('calendarModal');
    const closeCalendar = document.getElementById('closeCalendar');

    calendarBtn.addEventListener('click', () => {
        calendarModal.classList.add('active');
    });
    closeCalendar.addEventListener('click', () => {
        calendarModal.classList.remove('active');
    });

    // Placeholder calendario
    const calendarContainer = document.getElementById('calendar');
    calendarContainer.innerHTML = "<p>📆 Aquí se mostrarán los turnos del personal.</p>";
});
</script>

<!-- === Estilos Sidebar y animaciones === -->
<style>
/* === Panel usuario === */
.user-panel {
    position: fixed;
    bottom: 70px;
    left: 270px;
    background-color: var(--color-white);
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    border-radius: 8px;
    padding: 15px;
    width: 230px;
    text-align: center;
    display: none;
    z-index: 1000;
}
.user-panel.active { display: block; }
.user-avatar {
    width: 70px;
    border-radius: 50%;
    margin-bottom: 10px;
}
.status-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    display: inline-block;
}
.status-dot.online { background-color: #28a745; }

/* === Modal calendario === */
.calendar-modal {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background-color: rgba(0,0,0,0.5);
    justify-content: center;
    align-items: center;
    z-index: 2000;
}
.calendar-modal.active { display: flex; }
.calendar-content {
    background-color: var(--color-white);
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    width: 500px;
    max-width: 90%;
    text-align: center;
}
#calendar { margin: 20px 0; color: var(--color-text-black); }

/* === Submenús === */
.submenu {
    display: none;
    background-color: #2a2a3d;
    padding-left: 15px;
    overflow: hidden;
    transition: max-height 0.3s ease-in-out, opacity 0.3s ease;
    opacity: 0;
    max-height: 0;
}
.submenu.active {
    display: block;
    opacity: 1;
    max-height: 400px;
}
.submenu li a {
    display: block;
    color: #ddd;
    padding: 8px 0;
    text-decoration: none;
    font-size: 0.95em;
}
.submenu li a:hover {
    color: #fff;
}

/* Indicador visual del submenú activo */
.sidebar-toggle.active > a {
    background-color: #34344e;
}
.dropdown-arrow {
    float: right;
    transition: transform 0.3s ease;
}
.sidebar-toggle.active .dropdown-arrow {
    transform: rotate(180deg);
}
</style>
