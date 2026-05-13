<?php
include("conexion.php");
session_start();

if (isset($_SESSION['usuario_id'])) {
    header("Location: panel.php");
    exit;
}

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre   = trim($_POST['nombre'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$nombre || !$email || !$telefono || !$password) {
        $error = "Por favor completá todos los campos.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El email no es válido.";
    } else {
        // Verificar si el email ya existe
        $check = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "Ya existe una cuenta con ese email.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, telefono, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $nombre, $email, $telefono, $hash);

            if ($stmt->execute()) {
                $success = "¡Cuenta creada! Ya podés iniciar sesión.";
            } else {
                $error = "Error al crear la cuenta. Intentá de nuevo.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrarse — HelPPet</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<header class="header">
    <a href="index.php" class="header-logo">🐾 HelPPet</a>
    <nav class="header-nav">
        <a href="login.php">Iniciar sesión</a>
    </nav>
</header>

<div class="page-center">
    <div class="container">
        <div class="card">
            <div class="card-title">Crear cuenta</div>
            <div class="card-subtitle">Registrate para proteger a tus mascotas 🐶🐱</div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <a href="login.php" class="btn btn-primary">Ir a iniciar sesión</a>
            <?php else: ?>

            <form method="POST">
                <div class="form-group">
                    <label>Tu nombre</label>
                    <input type="text" name="nombre" placeholder="Ej: María García"
                           value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="tu@email.com"
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Teléfono WhatsApp</label>
                    <input type="tel" name="telefono" placeholder="Ej: 5491123456789"
                           value="<?php echo htmlspecialchars($_POST['telefono'] ?? ''); ?>"
                           required>
                    <small style="color:var(--text-muted);font-size:12px;margin-top:5px;display:block">
                        Incluí el código de país sin el +. Ej: 5491123456789
                    </small>
                </div>
                <div class="form-group">
                    <label>Contraseña</label>
                    <input type="password" name="password" placeholder="Mínimo 6 caracteres" required>
                </div>

                <button type="submit" class="btn btn-primary">Crear cuenta</button>
            </form>

            <div class="divider">o</div>
            <p style="text-align:center;font-size:14px;color:var(--text-muted)">
                ¿Ya tenés cuenta? <a href="login.php" class="link">Iniciá sesión</a>
            </p>

            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>