
<?php
session_start();
require_once "conexion.php";

if (isset($_SESSION["id_usuario"])) {
    header("Location: panel.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $correo = trim($_POST["correo"] ?? "");
    $clave = $_POST["clave"] ?? "";

    $sql = "SELECT * FROM usuarios
            WHERE correo = ? AND estado = 1";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([$correo]);

    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario && password_verify($clave, $usuario["clave"])) {

        session_regenerate_id(true);

        $_SESSION["id_usuario"] = $usuario["id_usuario"];
        $_SESSION["nombre"] = $usuario["nombre"];

        header("Location: panel.php");
        exit;

    } else {
        $error = "Correo o contraseña incorrectos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TecnoStock | Iniciar sesión</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="estilos.css">
</head>

<body class="login-body">

    <div class="login-card">

        <div class="logo">TS</div>

        <h1>TecnoStock</h1>
        <p class="subtitulo">Sistema de gestión de inventario</p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">Correo electrónico</label>
                <input type="email" name="correo"
                       class="form-control"
                       placeholder="Correo electrónico"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Contraseña</label>
                <input type="password" name="clave"
                       class="form-control"
                       placeholder="Ingresa tu contraseña"
                       required>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Iniciar sesión
            </button>

        </form>

        <p class="pie">TecnoStock © 2026</p>

    </div>

</body>
</html>
