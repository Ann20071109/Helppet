<?php
include("conexion.php");
session_start();

if (isset($_SESSION['usuario_id'])) {
    header("Location: panel.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = "Completá todos los campos.";
    } else {
        $stmt = $conn->prepare("SELECT id, nombre, password FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();

        if ($usuario && password_verify($password, $usuario['password'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            header("Location: panel.php");
            exit;
        } else {
            $error = "Email o contraseña incorrectos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — HelPPet</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<header class="header">
    <a href="index.php" class="header-logo">🐾 HelPPet</a>
    <nav class="header-nav">
        <a href="registro.php">Registrarse</a>
    </nav>
</header>

<div class="page-center">
    <div class="container">
        <div class="card">
            <div class="card-title">¡Bienvenido! 👋</div>
            <div class="card-subtitle">Ingresá a tu cuenta para gestionar tus mascotas.</div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="tu@email.com"
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label>Contraseña</label>
                    <input type="password" name="password" placeholder="Tu contraseña" required>
                </div>

                <button type="submit" class="btn btn-primary">Ingresar</button>
            </form>

            <div class="divider">o</div>
            <p style="text-align:center;font-size:14px;color:var(--text-muted)">
                ¿No tenés cuenta? <a href="registro.php" class="link">Registrate gratis</a>
            </p>
        </div>
    </div>
</div>

</body>
</html>