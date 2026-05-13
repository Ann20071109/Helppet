<?php
include("conexion.php");

header('Content-Type: application/json');

// Cambiar de 'qr' a 'mascota_id' para usar directamente el UUID
$mascota_id = $_POST['mascota_id'] ?? '';
$lat        = $_POST['lat'] ?? '';
$lon        = $_POST['lon'] ?? '';

// Validar que los campos no estén vacíos
if (!$mascota_id || !$lat || !$lon) {
    echo json_encode(['ok' => false, 'msg' => 'Datos incompletos']);
    exit;
}

// Validar formato UUID
if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $mascota_id)) {
    echo json_encode(['ok' => false, 'msg' => 'ID de mascota inválido']);
    exit;
}

// Validar que lat/lon sean números
if (!is_numeric($lat) || !is_numeric($lon)) {
    echo json_encode(['ok' => false, 'msg' => 'Coordenadas inválidas']);
    exit;
}

// Verificar que la mascota existe y obtener nombre (opcional, para logging)
$stmt = $conn->prepare("SELECT id FROM mascotas WHERE id = ?");
$stmt->bind_param("s", $mascota_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if (!$result) {
    echo json_encode(['ok' => false, 'msg' => 'Mascota no encontrada']);
    exit;
}
$stmt->close();

// Insertar ubicación usando el UUID directamente
$ins = $conn->prepare("INSERT INTO ubicaciones (mascota_id, lat, lon) VALUES (?, ?, ?)");
$ins->bind_param("sdd", $mascota_id, $lat, $lon);

if ($ins->execute()) {
    echo json_encode(['ok' => true]);
} else {
    echo json_encode(['ok' => false, 'msg' => 'Error al guardar: ' . $conn->error]);
}
$ins->close();
?>