
<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

require_once "conexion.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$tipo = $_GET["tipo"] ?? "";

if (!in_array($tipo, ["ENTRADA", "SALIDA"], true)) {
    exit("Tipo de movimiento no válido.");
}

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

    $cantidad = filter_var(
        $_POST["cantidad"] ?? "",
        FILTER_VALIDATE_INT
    );

    $observacion = trim($_POST["observacion"] ?? "");

    if (!hash_equals(
        $_SESSION["csrf"],
        $_POST["csrf"] ?? ""
    )) {

        $error = "Solicitud no válida.";

    } elseif (
        $cantidad === false ||
        $cantidad <= 0 ||
        $cantidad > 2147483647
    ) {

        $error = "Ingresa una cantidad válida.";

    } else {

        try {

            $conexion->beginTransaction();

            $stmt = $conexion->prepare("
                SELECT stock_actual FROM productos
                WHERE id_producto = ? AND estado = 1
                FOR UPDATE
            ");

            $stmt->execute([$id]);

            $actual = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                throw new DomainException(
                    "El producto no está disponible."
                );
            }

            $stock = (int) $actual["stock_actual"];

            if ($tipo === "ENTRADA") {
                $nuevoStock = $stock + $cantidad;
            } else {
                $nuevoStock = $stock - $cantidad;
            }

            if ($nuevoStock < 0) {
                throw new DomainException(
                    "Stock insuficiente. Solo hay "
                    . $stock . " unidades disponibles."
                );
            }

            if ($nuevoStock > 2147483647) {
                throw new DomainException(
                    "Se supera el límite de stock permitido."
                );
            }

            $stmt = $conexion->prepare("
                UPDATE productos
                SET stock_actual = ?
                WHERE id_producto = ?
            ");

            $stmt->execute([
                $nuevoStock,
                $id
            ]);

            $stmt = $conexion->prepare("
                INSERT INTO movimientos
                (tipo, cantidad, observacion,
                 id_producto, id_usuario)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $tipo,
                $cantidad,
                $observacion,
                $id,
                $_SESSION["id_usuario"]
            ]);

            $conexion->commit();

            header("Location: panel.php?movimiento=1");
            exit;

        } catch (DomainException $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            $error = $e->getMessage();

        } catch (PDOException $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            $error = "No se pudo registrar el movimiento.";
        }
    }

    $stmt = $conexion->prepare("
        SELECT * FROM productos
        WHERE id_producto = ? AND estado = 1
    ");

    $stmt->execute([$id]);
    $producto = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$producto) {
        exit("Producto no disponible.");
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TecnoStock | Movimiento de inventario</title>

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

<main class="container py-5" style="max-width: 750px;">

    <h1>
        Registrar <?= strtolower($tipo) ?>
    </h1>

    <p class="texto-secundario mb-4">
        Actualiza las existencias del producto.
    </p>

    <div class="card p-4">

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <p>
            <strong>Producto:</strong>
            <?= htmlspecialchars($producto["nombre"]) ?>
        </p>

        <p>
            <strong>Código:</strong>
            <?= htmlspecialchars($producto["codigo"]) ?>
        </p>

        <div class="card estadistica mb-4">

            <p>Stock actual</p>

            <h2>
                <?= $producto["stock_actual"] ?> unidades
            </h2>

        </div>

        <form method="POST" id="formMovimiento">

            <input type="hidden" name="csrf"
                   value="<?= htmlspecialchars($_SESSION["csrf"]) ?>">

            <div class="mb-3">

                <label class="form-label">
                    Cantidad de <?= strtolower($tipo) ?>
                </label>

                <input type="number"
                       name="cantidad"
                       id="cantidad"
                       class="form-control"
                       min="1"
                       max="2147483647"
                       step="1"
                       placeholder="Ingresa la cantidad"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Observación</label>

                <textarea name="observacion"
                          class="form-control"
                          rows="3"
                          placeholder="Motivo del movimiento"></textarea>

            </div>

            <div class="card p-3 mb-4">

                <span class="texto-secundario">
                    Stock después del movimiento
                </span>

                <h3 id="stockResultado">
                    <?= $producto["stock_actual"] ?>
                </h3>

            </div>

            <button type="submit"
                    class="btn <?= $tipo === "ENTRADA" ? "btn-success" : "btn-warning" ?>">

                Confirmar <?= strtolower($tipo) ?>

            </button>

            <a href="panel.php"
               class="btn btn-outline-secondary">
                Cancelar
            </a>

        </form>

    </div>

</main>

<script>

const stockActual = <?= (int) $producto["stock_actual"] ?>;
const tipo = <?= json_encode($tipo) ?>;

const campo = document.getElementById("cantidad");
const resultado = document.getElementById("stockResultado");

campo.addEventListener("input", function() {

    const cantidad = Number(this.value);

    const nuevoStock = tipo === "ENTRADA"
        ? stockActual + cantidad
        : stockActual - cantidad;

    resultado.textContent = nuevoStock;

    resultado.style.color =
        nuevoStock < 0 ? "#ff7777" : "#86efac";

});

document.getElementById("formMovimiento")
.addEventListener("submit", function(event) {

    const cantidad = Number(campo.value);

    if (!Number.isInteger(cantidad) || cantidad <= 0) {

        event.preventDefault();
        alert("Ingresa una cantidad válida.");

    } else if (
        tipo === "SALIDA" &&
        cantidad > stockActual
    ) {

        event.preventDefault();
        alert("No hay suficiente stock.");

    }

});

</script>

</body>
</html>
