<?php
include("conexion.php");
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$error = "";

/**
 * Genera un UUID v4 (RFC 4122) version 4
 * @return string UUID válido
 */
function generarUUIDv4() {
    // Generar 16 bytes de datos aleatorios
    $data = random_bytes(16);
    
    // Modificar los bits para indicar versión 4 y variante RFC 4122
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // versión 4
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // variante RFC 4122
    
    // Formatear como UUID
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre      = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');

    if (!$nombre) {
        $error = "El nombre de la mascota es obligatorio.";
    } else {
        // Generar UUID v4 único (no predecible ni enumerable)
        $uuid = generarUUIDv4();
        
        // Verificar que el UUID no exista (por si acaso, aunque es prácticamente imposible)
        $checkStmt = $conn->prepare("SELECT id FROM mascotas WHERE id = ?");
        $checkStmt->bind_param("s", $uuid);
        $checkStmt->execute();
        $checkStmt->store_result();
        
        if ($checkStmt->num_rows > 0) {
            // Colisión extremadamente rara, generar otro
            $uuid = generarUUIDv4();
        }
        $checkStmt->close();

        $stmt = $conn->prepare("INSERT INTO mascotas (id, nombre, descripcion, usuario_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $uuid, $nombre, $descripcion, $usuario_id);

        if ($stmt->execute()) {
            // Redirigir a ver_qr.php con el UUID
            header("Location: ver_qr.php?id=" . urlencode($uuid) . "&nuevo=1");
            exit;
        } else {
            $error = "Error al guardar. Intentá de nuevo: " . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar mascota — HelPPet</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<header class="header">
    <a href="panel.php" class="header-logo">🐾 HelPPet</a>
    <nav class="header-nav">
        <a href="panel.php">← Volver al panel</a>
        <a href="logout.php">Salir</a>
    </nav>
</header>

<div class="page-center">
    <div class="container">
        <div class="card">
            <div class="card-title">Nueva mascota 🐾</div>
            <div class="card-subtitle">Completá los datos y generamos el QR automáticamente.</div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Nombre de la mascota</label>
                    <input type="text" name="nombre" placeholder="Ej: Firulais, Michi..."
                           value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label>Descripción (opcional)</label>
                    <textarea name="descripcion" placeholder="Raza, color, señas particulares..."><?php echo htmlspecialchars($_POST['descripcion'] ?? ''); ?></textarea>
                </div>

                <div class="alert alert-info" style="margin-bottom:20px">
                    🔑 Se va a generar automáticamente un código QR único para esta mascota.
                </div>

                <button type="submit" class="btn btn-primary">Guardar y generar QR</button>
                <a href="panel.php" class="btn btn-outline" style="margin-top:10px">Cancelar</a>
            </form>
        </div>
    </div>
</div>

</body>
</html>