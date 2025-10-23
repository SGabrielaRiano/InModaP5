<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/conexion.php";

$rol_usuario = $_SESSION['rol'] ?? 'Vendedor';
$es_admin = ($rol_usuario === 'Administrador');

// Obtener productos
$productos = [];
try {
    $result = $mysqli->query("SELECT p.*, pr.nombre as proveedor_nombre FROM productos p LEFT JOIN proveedores pr ON p.proveedor_id = pr.id ORDER BY p.nombre ASC");
    while ($row = $result->fetch_assoc()) {
        $productos[] = $row;
    }
} catch (Exception $e) {
    $error = "Error al cargar productos";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>InModa - Productos</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../style.css">
<style>
body {
    background-color: var(--color-background-main);
}

.container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 30px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 3px solid var(--color-primary-blue);
}

.page-header h1 {
    font-size: 2.2em;
    color: var(--color-text-black);
    display: flex;
    align-items: center;
    gap: 15px;
}

.page-header h1 i {
    color: var(--color-primary-blue);
}

.btn-primary {
    background: linear-gradient(135deg, var(--color-primary-blue), #0056b3);
    color: var(--color-white);
    padding: 12px 25px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1em;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 4px 10px rgba(0, 123, 255, 0.3);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(0, 123, 255, 0.4);
}

.btn-back {
    background: var(--color-secondary-grey);
    color: var(--color-text-black);
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    margin-bottom: 20px;
}

.btn-back:hover {
    background: var(--color-hover-grey);
}

.search-filter-container {
    background: var(--color-white);
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.search-box {
    display: flex;
    gap: 15px;
    align-items: center;
}

.search-box input {
    flex: 1;
    padding: 12px 20px;
    border: 2px solid var(--color-secondary-grey);
    border-radius: 8px;
    font-size: 1em;
    transition: all 0.3s ease;
}

.search-box input:focus {
    outline: none;
    border-color: var(--color-primary-blue);
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

.table-container {
    background: var(--color-white);
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    overflow: hidden;
}

.products-table {
    width: 100%;
    border-collapse: collapse;
}

.products-table thead {
    background: linear-gradient(135deg, var(--color-primary-blue), #0056b3);
    color: var(--color-white);
}

.products-table th {
    padding: 15px;
    text-align: left;
    font-weight: 600;
    font-size: 0.95em;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.products-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
}

.products-table tbody tr {
    transition: all 0.3s ease;
}

.products-table tbody tr:hover {
    background-color: #f8f9fa;
    transform: scale(1.01);
}

.stock-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.85em;
    font-weight: 600;
    display: inline-block;
}

.stock-high {
    background: #d4edda;
    color: #155724;
}

.stock-medium {
    background: #fff3cd;
    color: #856404;
}

.stock-low {
    background: #f8d7da;
    color: #721c24;
}

.action-buttons {
    display: flex;
    gap: 8px;
}

.btn-action {
    padding: 8px 12px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.9em;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.btn-edit {
    background: var(--color-button-yellow);
    color: var(--color-text-black);
}

.btn-edit:hover {
    background: #ffc107;
    transform: translateY(-2px);
}

.btn-delete {
    background: var(--color-red);
    color: var(--color-white);
}

.btn-delete:hover {
    background: #c82333;
    transform: translateY(-2px);
}

.no-products {
    text-align: center;
    padding: 60px 20px;
    color: var(--color-light-grey-text);
}

.no-products i {
    font-size: 4em;
    margin-bottom: 15px;
    opacity: 0.3;
}
</style>
</head>
<body>

<div class="container">
    <a href="../index.php" class="btn-back">
        <i class="fas fa-arrow-left"></i> Volver al Panel
    </a>

    <div class="page-header">
        <h1>
            <i class="fas fa-tshirt"></i> Gestión de Productos
        </h1>
        <a href="agregar_producto.php" class="btn-primary">
            <i class="fas fa-plus-circle"></i> Agregar Producto
        </a>
    </div>

    <div class="search-filter-container">
        <div class="search-box">
            <i class="fas fa-search" style="color: var(--color-light-grey-text);"></i>
            <input type="text" id="searchInput" placeholder="Buscar por nombre, código o categoría...">
        </div>
    </div>

    <div class="table-container">
        <?php if (count($productos) > 0): ?>
        <table class="products-table" id="productsTable">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Proveedor</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $producto): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($producto['codigo']) ?></strong></td>
                    <td><?= htmlspecialchars($producto['nombre']) ?></td>
                    <td><?= htmlspecialchars($producto['categoria'] ?? 'Sin categoría') ?></td>
                    <td><strong>$<?= number_format($producto['precio'], 0, ',', '.') ?></strong></td>
                    <td>
                        <?php
                        $stock = $producto['stock'];
                        $class = 'stock-high';
                        if ($stock < 10) $class = 'stock-low';
                        elseif ($stock < 30) $class = 'stock-medium';
                        ?>
                        <span class="stock-badge <?= $class ?>">
                            <?= $stock ?> unidades
                        </span>
                    </td>
                    <td><?= htmlspecialchars($producto['proveedor_nombre'] ?? 'Sin proveedor') ?></td>
                    <td>
                        <div class="action-buttons">
                            <a href="editar_producto.php?id=<?= $producto['id'] ?>" class="btn-action btn-edit">
                                <i class="fas fa-edit"></i> Editar
                            </a>
                            <button onclick="confirmarEliminar(<?= $producto['id'] ?>, '<?= htmlspecialchars($producto['nombre']) ?>')" class="btn-action btn-delete">
                                <i class="fas fa-trash"></i> Eliminar
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="no-products">
            <i class="fas fa-box-open"></i>
            <h2>No hay productos registrados</h2>
            <p>Comienza agregando tu primer producto</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Búsqueda en tiempo real
document.getElementById('searchInput').addEventListener('keyup', function() {
    const searchValue = this.value.toLowerCase();
    const table = document.getElementById('productsTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const text = row.textContent.toLowerCase();
        
        if (text.includes(searchValue)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    }
});

// Confirmar eliminación
function confirmarEliminar(id, nombre) {
    if (confirm('¿Estás seguro de eliminar el producto "' + nombre + '"?\n\nEsta acción no se puede deshacer.')) {
        window.location.href = 'eliminar_producto.php?id=' + id;
    }
}
</script>

</body>
</html>