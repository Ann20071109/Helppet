<?php
include("conexion.php");
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];

// Obtener UUID de la URL y validar formato
$id = isset($_GET['id']) ? trim($_GET['id']) : '';

// Validar formato UUID
if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)) {
    header("Location: panel.php?error=ID de mascota inválido");
    exit;
}

$nuevo = isset($_GET['nuevo']);

// Usar prepared statement con UUID
$stmt = $conn->prepare("SELECT * FROM mascotas WHERE id = ? AND usuario_id = ?");
$stmt->bind_param("si", $id, $usuario_id);
$stmt->execute();
$mascota = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$mascota) {
    header("Location: panel.php?error=Mascota no encontrada");
    exit;
}

// URL que va a quedar en el QR (apunta a mascota.php, no a redireccion.php)
$base_url = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$ruta = dirname($_SERVER['REQUEST_URI']);
$qr_url = $base_url . $ruta . '/mascota.php?id=' . urlencode($mascota['id']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR de <?php echo htmlspecialchars($mascota['nombre']); ?> — HelPPet</title>
    <link rel="stylesheet" href="estilos.css">
    <!-- Librería qrcode.js para generar QR dinámicamente -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        .qr-container {
            display: flex;
            justify-content: center;
            margin: 20px auto;
        }
        #qrcode {
            padding: 16px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            display: inline-block;
        }
        #qrcode img {
            display: block;
            margin: 0 auto;
        }
        .url-box {
            background: var(--bg);
            border-radius: var(--radius-sm);
            padding: 10px 14px;
            font-size: 11px;
            color: var(--text-muted);
            font-family: monospace;
            word-break: break-all;
            margin-bottom: 20px;
        }
        .btn-download {
            background: #2d3748;
            margin-top: 10px;
        }
        .btn-download:hover {
            background: #1a202c;
        }
        @media print {
            .header, .no-print, .btn-download { display: none !important; }
            body { background: white; }
            .card { box-shadow: none; border: 1px solid #ddd; }
            #qrcode { box-shadow: none; }
        }
    </style>
</head>
<body>

<header class="header">
    <a href="panel.php" class="header-logo">🐾 HelPPet</a>
    <nav class="header-nav">
        <a href="panel.php">← Panel</a>
        <a href="logout.php">Salir</a>
    </nav>
</header>

<div class="page-center">
    <div class="container">

        <?php if ($nuevo): ?>
            <div class="alert alert-success" style="margin-bottom:16px">
                ✅ ¡Mascota registrada! Imprimí o guardá el QR para ponerlo en la chapita.
            </div>
        <?php endif; ?>

        <div class="card" style="text-align:center">
            <div class="card-title">QR de <?php echo htmlspecialchars($mascota['nombre']); ?></div>
            <div class="card-subtitle">
                Escaneá este código con la cámara para ver cómo se ve desde la perspectiva de quien encontró la mascota.
            </div>

            <!-- Contenedor donde se generará el QR con qrcode.js -->
            <div class="qr-container">
                <div id="qrcode"></div>
            </div>

            <div class="url-box"><?php echo htmlspecialchars($qr_url); ?></div>

            <p style="font-size:13px;color:var(--text-muted);margin-bottom:20px">
                ID único: <strong><?php echo htmlspecialchars($mascota['id']); ?></strong>
            </p>

            <div class="no-print" style="display:flex;gap:10px;flex-direction:column">
                <button id="btnDescargarQR" class="btn btn-primary btn-download">⬇️ Descargar QR como imagen</button>
                <button onclick="window.print()" class="btn btn-primary">🖨️ Imprimir QR</button>
                <a href="panel.php" class="btn btn-outline">← Volver al panel</a>
            </div>
        </div>
    </div>
</div>

<script>
// Esperar a que el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    const qrUrl = <?php echo json_encode($qr_url); ?>;
    const qrContainer = document.getElementById('qrcode');
    
    // Limpiar contenedor por si acaso
    qrContainer.innerHTML = '';
    
    // Generar QR con qrcode.js
    // Parámetros: contenedor, texto, ancho, alto (opcional)
    const qr = new QRCode(qrContainer, {
        text: qrUrl,
        width: 250,
        height: 250,
        colorDark: "#000000",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H  // Alta corrección de errores
    });
    
    // Función para descargar el QR como PNG
    const btnDescargar = document.getElementById('btnDescargarQR');
    btnDescargar.addEventListener('click', function() {
        // Buscar el canvas o la imagen dentro del contenedor del QR
        const qrCanvas = qrContainer.querySelector('canvas');
        const qrImg = qrContainer.querySelector('img');
        
        let imagenURL = null;
        
        if (qrCanvas) {
            // Si es canvas, podemos obtener los datos directamente
            imagenURL = qrCanvas.toDataURL('image/png');
        } else if (qrImg) {
            // Si es imagen, necesitamos crear un canvas temporal
            const canvas = document.createElement('canvas');
            canvas.width = qrImg.width;
            canvas.height = qrImg.height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(qrImg, 0, 0);
            imagenURL = canvas.toDataURL('image/png');
        }
        
        if (imagenURL) {
            const enlaceDescarga = document.createElement('a');
            const nombreMascota = <?php echo json_encode($mascota['nombre']); ?>;
            enlaceDescarga.download = `qr_${nombreMascota}_${Date.now()}.png`;
            enlaceDescarga.href = imagenURL;
            enlaceDescarga.click();
        } else {
            alert('No se pudo generar la imagen del QR. Intentá nuevamente.');
        }
    });
});
</script>

</body>
</html>