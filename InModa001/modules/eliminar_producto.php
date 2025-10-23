<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/conexion.php";

$id = $_GET['id'] ?? 0;

if ($id > 0) {
    try {
        // Verificar si el producto existe
        $stmt = $mysqli->prepare("SELECT nombre FROM productos WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $producto = $result->fetch_assoc();
            
            // Eliminar el producto
            $stmt = $mysqli->prepare("DELETE FROM productos WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $_SESSION['mensaje_exito'] = "Producto '" . $producto['nombre'] . "' eliminado correctamente";
            } else {
                $_SESSION['mensaje_error'] = "Error al eliminar el producto";
            }
        } else {
            $_SESSION['mensaje_error'] = "Producto no encontrado";
        }
    } catch (Exception $e) {
        $_SESSION['mensaje_error'] = "Error: " . $e->getMessage();
    }
}

header("Location: productos.php");
exit();
?>