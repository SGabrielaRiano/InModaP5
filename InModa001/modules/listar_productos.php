<?php
session_start();

// Verificar sesión
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/conexion.php";

// Obtener todos los productos con información del proveedor
$productos = [];
$result = $mysqli->query("SELECT p.*, pr.nombre as proveedor FROM productos p LEFT JOIN proveedores pr ON p.proveedor_id = pr.id ORDER BY p.nombre ASC");
while ($row = $result->fetch_assoc()) {
    $productos[] = $row;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>InModa - Catálogo de Productos</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root {
    --color-primary-blue: #007bff;
    --color-background-main: #f5f5dc;
    --color-secondary-grey: #d3d3d3;
    --color-text-black: #000;
    --color-white: #FFF;
    --color-light-grey-text: #666;
    --color-hover-grey: #bfbfbf;
    --color-green: #28a745;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: var(--color-background-main);
    padding: 30px;
}

.container {
    max-width: 1400px;
    margin: 0 auto;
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
    margin-bottom: 20px;
    transition: all 0.3s ease;
}

.btn-back:hover {
    background: var(--color-hover-grey);
}

.page-header {
    text-align: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 3px solid var(--color-primary-blue);
}

.page-header h1 {
    font-size: 2.2em;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
    color: var(--color-text-black);
}

.page-header i {
    color: var(--color-primary-blue);
}

/* Buscador */
.search-box {
    margin-bottom: 20px;
    background: var(--color-white);
    padding: 15px;
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
}

.search-box input {
    width: 100%;
    padding: 12px 15px;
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

/* Grid de productos */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 25px;
}

.product-card {
    background: var(--color-white);
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0, 123, 255, 0.2);
}

.product-header {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.product-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, var(--color-primary-blue), #0056b3);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--color-white);
    font-size: 1.5em;
    flex-shrink: 0;
}

.product-title {
    flex: 1;
}

.product-title h3 {
    font-size: 1.2em;
    margin-bottom: 5px;
    color: var(--color-text-black);
}

.product-title p {
    font-size: 0.85em;
    color: var(--color-light-grey-text);
}

.product-details {
    margin: 15px 0;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    padding: 8px;
    background: #f8f9fa;
    border-radius: 6px;
}

.detail-label {
    color: var(--color-light-grey-text);
    font-size: 0.9em;
}

.detail-value {
    font-weight: 600;
    color: var(--color-text-black);
}

.price-tag {
    background: var(--color-green);
    color: var(--color-white);
    padding: 10px 20px;
    border-radius: 8px;
    text-align: center;
    font-size: 1.3em;
    font-weight: bold;
    margin-top: 15px;
}

.no-products {
    text-align: center;
    padding: 60px 20px;
    background: var(--color-white);
    border-radius: 12px;
    grid-column: 1 / -1;
}

.no-products i {
    font-size: 4em;
    margin-bottom: 15px;
    opacity: 0.3;
    color: var(--color-light-grey-text);
}

.no-products h2 {
    color: var(--color-text-black);
    margin-bottom: 10px;
}

.no-products p {
    color: var(--color-light-grey-text);
}

/* Responsive */
@media (max-width: 768px) {
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    }
    
    body {
        padding: 15px;
    }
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
            <i class="fas fa-list-alt"></i> Catálogo de Productos
        </h1>
    </div>

    <!-- Buscador -->
    <div class="search-box">
        <input type="text" id="searchInput" placeholder="🔍 Buscar producto por nombre, código o categoría...">
    </div>

    <!-- Grid de productos -->
    <div class="products-grid" id="productsGrid">
        <?php if (count($productos) > 0): ?>
            <?php foreach($productos as $p): ?>
            <div class="product-card">
                <div class="product-header">
                    <div class="product-icon">
                        <i class="fas fa-tshirt"></i>
                    </div>
                    <div class="product-title">
                        <h3><?= htmlspecialchars($p['nombre']) ?></h3>
                        <p>Código: <?= htmlspecialchars($p['codigo']) ?></p>
                    </div>
                </div>
                
                <div class="product-details">
                    <div class="detail-row">
                        <span class="detail-label">Categoría:</span>
                        <span class="detail-value"><?= htmlspecialchars($p['categoria'] ?? '-') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Stock:</span>
                        <span class="detail-value"><?= $p['stock'] ?> unidades</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Proveedor:</span>
                        <span class="detail-value"><?= htmlspecialchars($p['proveedor'] ?? '-') ?></span>
                    </div>
                </div>

                <div class="price-tag">
                    $<?= number_format($p['precio'], 0, ',', '.') ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-products">
                <i class="fas fa-box-open"></i>
                <h2>No hay productos disponibles</h2>
                <p>Comienza agregando productos al catálogo</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Búsqueda en tiempo real
document.getElementById('searchInput').addEventListener('input', function() {
    const search = this.value.toLowerCase();
    const cards = document.querySelectorAll('.product-card');
    
    let visibleCount = 0;
    
    cards.forEach(card => {
        const text = card.textContent.toLowerCase();
        if (text.includes(search)) {
            card.style.display = '';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });
    
    // Mostrar mensaje si no hay resultados
    const grid = document.getElementById('productsGrid');
    const noResults = document.getElementById('noResults');
    
    if (visibleCount === 0 && search.length > 0) {
        if (!noResults) {
            const div = document.createElement('div');
            div.id = 'noResults';
            div.className = 'no-products';
            div.innerHTML = `
                <i class="fas fa-search"></i>
                <h2>No se encontraron resultados</h2>
                <p>Intenta con otros términos de búsqueda</p>
            `;
            grid.appendChild(div);
        }
    } else if (noResults) {
        noResults.remove();
    }
});
</script>

</body>
</html>