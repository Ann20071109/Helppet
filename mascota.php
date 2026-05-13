<?php
include("conexion.php");

// Obtener UUID de la URL y sanitizar
$id = isset($_GET['id']) ? trim($_GET['id']) : '';

// Validar formato UUID antes de consultar DB
$mascota = null;
if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)) {
    $stmt = $conn->prepare("
        SELECT m.id, m.nombre, m.descripcion, u.telefono, u.nombre as dueno_nombre
        FROM mascotas m
        JOIN usuarios u ON m.usuario_id = u.id
        WHERE m.id = ?
    ");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $mascota = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HelPPet — ¡Mascota encontrada!</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="found-page">
    <div class="found-card">

        <?php if ($mascota): ?>

            <span class="found-paw">🐾</span>
            <div class="found-title">¡Encontraste a <?php echo htmlspecialchars($mascota['nombre']); ?>!</div>
            <div class="found-subtitle">
                <?php if ($mascota['descripcion']): ?>
                    <em><?php echo htmlspecialchars($mascota['descripcion']); ?></em><br><br>
                <?php endif; ?>
                Ayudá a que vuelva a casa 🏠<br>
                Tocá el botón para enviarle tu ubicación al dueño por WhatsApp.
            </div>

            <div class="ubicacion-guardada" id="ubicacionGuardada">
                ✅ Ubicación registrada correctamente
            </div>

            <button class="btn btn-whatsapp" id="btnEnviar">
                📍 Enviar mi ubicación por WhatsApp
            </button>

            <div class="loading-spinner" id="spinner">
                <div class="spinner"></div>
                <span>Obteniendo tu ubicación...</span>
            </div>

            <p style="font-size:12px;color:var(--text-muted);margin-top:20px;line-height:1.6">
                Al tocar el botón se abrirá WhatsApp con un mensaje listo para enviar.<br>
                No compartimos tu información con nadie más.
            </p>

        <?php else: ?>

            <span style="font-size:64px;display:block;margin-bottom:16px">😕</span>
            <div class="found-title">Mascota no encontrada</div>
            <div class="found-subtitle">
                Este código QR no está asociado a ninguna mascota registrada en HelPPet.
                Puede que haya sido dado de baja o el código sea inválido.
            </div>
            <a href="registro.php" class="btn btn-primary" style="margin-top:8px">
                Registrar mi mascota
            </a>

        <?php endif; ?>

        <p style="margin-top:28px;font-size:12px;color:var(--text-muted)">
            <a href="registro.php" style="color:var(--primary);font-weight:700;text-decoration:none">🐾 HelPPet</a>
            — Protegé a tus mascotas con un QR
        </p>
    </div>
</div>

<script>
// Variables para uso en las funciones
const mascotaId = <?php echo json_encode($mascota['id'] ?? ''); ?>;
const telefono = <?php echo json_encode($mascota['telefono'] ?? ''); ?>;
const mascotaNombre = <?php echo json_encode($mascota['nombre'] ?? ''); ?>;

const btn = document.getElementById('btnEnviar');
const spinner = document.getElementById('spinner');
const guardada = document.getElementById('ubicacionGuardada');

// Solo agregar el evento si la mascota existe
if (mascotaId) {
    btn.addEventListener('click', function() {
        enviarUbicacion();
    });
}

function enviarUbicacion() {
    if (!mascotaId) return;
    
    btn.disabled = true;
    btn.style.opacity = '0.6';
    spinner.style.display = 'flex';

    navigator.geolocation.getCurrentPosition(
        function(pos) {
            const lat = pos.coords.latitude;
            const lon = pos.coords.longitude;

            // 1) Guardar ubicación en la BD
            const formData = new FormData();
            formData.append('mascota_id', mascotaId);
            formData.append('lat', lat);
            formData.append('lon', lon);

            fetch('guardar_ubicacion.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.ok) {
                    guardada.style.display = 'block';
                } else {
                    console.warn('No se pudo guardar ubicación:', data.msg);
                }
            })
            .catch(err => {
                console.error('Error al guardar ubicación:', err);
            })
            .finally(() => {
                spinner.style.display = 'none';

                // 2) Abrir WhatsApp con el mensaje y el link a Google Maps
                const mapsLink = `https://maps.google.com/?q=${lat},${lon}`;
                const mensaje = `¡Hola! Encontré a ${mascotaNombre} 🐾\n\n📍 Te mando mi ubicación para que puedas venir a buscarlo/a:\n${mapsLink}\n\n¡Espero que se reencuentren pronto! 🐶🐱`;
                const waUrl = `https://wa.me/${telefono}?text=${encodeURIComponent(mensaje)}`;

                // Pequeña pausa para mostrar el mensaje de éxito
                setTimeout(() => {
                    window.open(waUrl, '_blank');
                    // Opcional: también permitir volver a enviar
                    btn.disabled = false;
                    btn.style.opacity = '1';
                }, 800);
            });
        },
        function(err) {
            spinner.style.display = 'none';
            btn.disabled = false;
            btn.style.opacity = '1';

            let msg = 'No se pudo obtener tu ubicación.';
            if (err.code === 1) msg = '❌ Necesitamos permiso para acceder a tu ubicación. Permití el acceso y volvé a intentarlo.';
            if (err.code === 2) msg = '❌ No se pudo determinar tu ubicación. Verificá tu conexión o activá el GPS.';
            if (err.code === 3) msg = '❌ La solicitud de ubicación tomó demasiado tiempo. Intentá nuevamente.';

            alert(msg);
        },
        {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0
        }
    );
}
</script>

</body>
</html>