<?php
session_start();

// Solo el administrador puede eliminar proveedores
if (!isset($_SESSION['user_id']) || $_SESSION['rol'] !== 'Administrador') {
    header("Location: ../index.php");
    exit();
}

require_once "../config/conexion.php";

$id = $_GET['id'] ?? 0;

if ($id > 0) {
    try {
        // Eliminar el proveedor
        $stmt = $mysqli->prepare("DELETE FROM proveedores WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        $_SESSION['mensaje_exito'] = "Proveedor eliminado correctamente";
    } catch (Exception $e) {
        $_SESSION['mensaje_error'] = "Error al eliminar el proveedor";
    }
}

header("Location: proveedores.php");
exit();
?>