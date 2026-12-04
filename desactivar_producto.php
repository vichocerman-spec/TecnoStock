
<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

require_once "conexion.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

$stmt = $conexion->prepare("
    SELECT * FROM productos
    WHERE id_producto = ? AND estado = 1
");

$stmt->execute([$id]);

$producto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$producto) {
    exit("Producto no encontrado.");
}

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["csrf"],
        $_POST["csrf"] ?? ""
    )) {

        $error = "Solicitud no válida.";

    } else {

        try {

            $stmt = $conexion->prepare("
                UPDATE productos
                SET estado = 0
                WHERE id_producto = ?
                AND estado = 1
            ");

            $stmt->execute([$id]);

            header("Location: panel.php?desactivado=1");
            exit;

        } catch (PDOException $e) {

            $error = "No se pudo desactivar el producto.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TecnoStock | Desactivar producto</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="estilos.css">
</head>

<body>

<nav class="navbar navbar-dark">
    <div class="container">

        <a class="navbar-brand" href="panel.php">
            TecnoStock
        </a>

        <a href="panel.php"
           class="btn btn-outline-light btn-sm">
            Volver al inventario
        </a>

    </div>
</nav>

<main class="container py-5" style="max-width: 650px;">

    <div class="card p-4">

        <h2 class="text-danger mb-3">
            Desactivar producto
        </h2>

        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <p>¿Estás seguro de que deseas desactivar este producto?</p>

        <hr>

        <p>
            <strong>Código:</strong>
            <?= htmlspecialchars($producto["codigo"]) ?>
        </p>

        <p>
            <strong>Producto:</strong>
            <?= htmlspecialchars($producto["nombre"]) ?>
        </p>

        <p>
            <strong>Stock disponible:</strong>
            <?= $producto["stock_actual"] ?> unidades
        </p>

        <div class="alert alert-warning">

            El producto dejará de aparecer en el inventario
            activo, pero sus datos y movimientos permanecerán
            guardados en la base de datos.

        </div>

        <form method="POST">

            <input type="hidden" name="csrf"
                   value="<?= htmlspecialchars($_SESSION["csrf"]) ?>">

            <button type="submit" class="btn btn-danger">
                Confirmar desactivación
            </button>

            <a href="panel.php"
               class="btn btn-outline-secondary">
                Cancelar
            </a>

        </form>

    </div>

</main>

</body>
</html>
