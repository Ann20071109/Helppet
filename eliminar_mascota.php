<?php
include("conexion.php");
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];

// Obtener UUID de la URL y sanitizar
$id = isset($_GET['id']) ? trim($_GET['id']) : '';

// Validar formato UUID básico (36 caracteres, formato xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx)
if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)) {
    header("Location: panel.php?error=uuid_invalido");
    exit;
}

// Solo eliminar si pertenece al usuario logueado
$stmt = $conn->prepare("DELETE FROM mascotas WHERE id = ? AND usuario_id = ?");
$stmt->bind_param("si", $id, $usuario_id);

if (!$stmt->execute()) {
    // Log del error si es necesario
    error_log("Error al eliminar mascota: " . $stmt->error);
}

$stmt->close();

header("Location: panel.php");
exit;
?>