<?php
include("conexion.php");
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$nombre_usuario = $_SESSION['usuario_nombre'];

// Obtener mascotas del usuario (id ya es VARCHAR(36) con UUID)
$stmt = $conn->prepare("SELECT * FROM mascotas WHERE usuario_id = ? ORDER BY fecha_registro DESC");
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$mascotas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Obtener últimas ubicaciones de todas sus mascotas
$stmt2 = $conn->prepare("
    SELECT u.lat, u.lon, u.fecha, m.nombre AS mascota_nombre, m.id AS mascota_id
    FROM ubicaciones u
    JOIN mascotas m ON u.mascota_id = m.id
    WHERE m.usuario_id = ?
    ORDER BY u.fecha DESC
    LIMIT 20
");
$stmt2->bind_param("i", $usuario_id);
$stmt2->execute();
$ubicaciones = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt2->close();

// Mostrar mensaje de error si viene de eliminar
$error_msg = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi panel — HelPPet</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<header class="header">
    <a href="panel.php" class="header-logo">🐾 HelPPet</a>
    <nav class="header-nav">
        <span style="color:rgba(255,255,255,0.7);font-size:14px">Hola, <strong style="color:white"><?php echo htmlspecialchars($nombre_usuario); ?></strong></span>
        <a href="logout.php">Salir</a>
    </nav>
</header>

<div class="container-wide">

    <!-- Header del panel -->
    <div class="panel-header">
        <div class="panel-title">Mis mascotas 🐾</div>
        <a href="agregar_mascota.php" class="btn btn-accent btn-sm">+ Agregar mascota</a>
    </div>

    <?php if ($error_msg): ?>
        <div class="alert alert-error"><?php echo $error_msg; ?></div>
    <?php endif; ?>

    <!-- Grid de mascotas -->
    <?php if (empty($mascotas)): ?>
        <div class="empty-state">
            <span class="emoji">🐶</span>
            <h3>Todavía no agregaste mascotas</h3>
            <p>Agregá tu primera mascota para generar su QR y protegerla.</p>
            <a href="agregar_mascota.php" class="btn btn-primary" style="width:auto;padding:13px 28px">+ Agregar mascota</a>
        </div>
    <?php else: ?>
        <div class="mascotas-grid">
            <?php foreach ($mascotas as $m): ?>
                <div class="mascota-card">
                    <span class="mascota-emoji">🐾</span>
                    <div class="mascota-nombre"><?php echo htmlspecialchars($m['nombre']); ?></div>
                    <div class="mascota-desc"><?php echo htmlspecialchars($m['descripcion'] ?: 'Sin descripción'); ?></div>
                    <div class="mascota-qr">ID: <?php echo htmlspecialchars(substr($m['id'], 0, 8) . '...'); ?></div>
                    <div class="mascota-actions">
                        <a href="ver_qr.php?id=<?php echo urlencode($m['id']); ?>" class="btn btn-outline btn-sm" style="flex:1">Ver QR</a>
                        <a href="eliminar_mascota.php?id=<?php echo urlencode($m['id']); ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('¿Eliminar a <?php echo htmlspecialchars($m['nombre']); ?>? Esta acción no se puede deshacer.')"
                           style="flex:1">Eliminar</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Historial de ubicaciones -->
    <div class="ubicaciones-section">
        <div class="section-title">📍 Historial de avistamientos</div>

        <?php if (empty($ubicaciones)): ?>
            <div class="alert alert-info">
                Cuando alguien escanee el QR de tu mascota, acá vas a ver dónde fue encontrada.
            </div>
        <?php else: ?>
            <table class="tabla-ubicaciones">
                <thead>
                    <tr>
                        <th>Mascota</th>
                        <th>Fecha y hora</th>
                        <th>Ubicación</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ubicaciones as $u): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($u['mascota_nombre']); ?></strong></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($u['fecha'])); ?></td>
                            <td>
                                <a href="https://maps.google.com/?q=<?php echo $u['lat']; ?>,<?php echo $u['lon']; ?>"
                                   target="_blank">
                                    🗺️ Ver en mapa
                                </a>
                                <span style="color:var(--text-muted);font-size:12px;margin-left:6px">
                                    (<?php echo round($u['lat'], 5); ?>, <?php echo round($u['lon'], 5); ?>)
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

</div>

</body>
</html>