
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

$categorias = $conexion->query("
    SELECT * FROM categorias
    WHERE estado = 1 ORDER BY nombre
")->fetchAll(PDO::FETCH_ASSOC);

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");

    $precio = filter_var(
        $_POST["precio"] ?? "",
        FILTER_VALIDATE_FLOAT
    );

    $minimo = filter_var(
        $_POST["stock_minimo"] ?? "",
        FILTER_VALIDATE_INT
    );

    $categoria = filter_var(
        $_POST["id_categoria"] ?? "",
        FILTER_VALIDATE_INT
    );

    $categoriasValidas = array_map(
        "intval",
        array_column($categorias, "id_categoria")
    );

    if (!hash_equals(
        $_SESSION["csrf"],
        $_POST["csrf"] ?? ""
    )) {

        $error = "Solicitud no válida.";

    } elseif (
        $nombre === "" ||
        mb_strlen($nombre) > 150 ||
        $precio === false ||
        $precio < 0 ||
        $precio > 9999999999.99 ||
        $minimo === false ||
        $minimo < 0 ||
        $minimo > 2147483647 ||
        !in_array($categoria, $categoriasValidas, true)
    ) {

        $error = "Ingresa datos válidos.";

    } else {

        try {

            $sql = "UPDATE productos
                    SET nombre = ?,
                        descripcion = ?,
                        precio = ?,
                        stock_minimo = ?,
                        id_categoria = ?
                    WHERE id_producto = ?
                    AND estado = 1";

            $stmt = $conexion->prepare($sql);

            $stmt->execute([
                $nombre,
                $descripcion,
                $precio,
                $minimo,
                $categoria,
                $id
            ]);

            header("Location: panel.php?editado=1");
            exit;

        } catch (PDOException $e) {

            $error = "No se pudo actualizar el producto.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TecnoStock | Editar producto</title>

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

<main class="container py-5" style="max-width: 850px;">

    <h1>Editar producto</h1>

    <p class="texto-secundario mb-4">
        Modifica la información del producto seleccionado.
    </p>

    <div class="card p-4">

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="formEditar">

            <input type="hidden" name="csrf"
                   value="<?= htmlspecialchars($_SESSION["csrf"]) ?>">

            <div class="row g-3">

                <div class="col-md-6">

                    <label class="form-label">
                        Código del producto
                    </label>

                    <input class="form-control"
                           value="<?= htmlspecialchars($producto["codigo"]) ?>"
                           readonly>

                </div>

                <div class="col-md-6">

                    <label class="form-label">
                        Nombre del producto
                    </label>

                    <input type="text"
                           name="nombre"
                           class="form-control"
                           maxlength="150"
                           value="<?= htmlspecialchars($_POST["nombre"] ?? $producto["nombre"]) ?>"
                           required>

                </div>

                <div class="col-12">

                    <label class="form-label">Categoría</label>

                    <select name="id_categoria"
                            class="form-select"
                            required>

                        <?php foreach ($categorias as $c): ?>

                            <option value="<?= $c["id_categoria"] ?>"
                                <?= ($_POST["id_categoria"] ?? $producto["id_categoria"]) == $c["id_categoria"] ? "selected" : "" ?>>

                                <?= htmlspecialchars($c["nombre"]) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-12">

                    <label class="form-label">Descripción</label>

                    <textarea name="descripcion"
                              class="form-control"
                              rows="3"><?= htmlspecialchars($_POST["descripcion"] ?? $producto["descripcion"] ?? "") ?></textarea>

                </div>

                <div class="col-md-4">

                    <label class="form-label">Precio ($)</label>

                    <input type="number"
                           name="precio"
                           class="form-control"
                           min="0"
                           max="9999999999.99"
                           step="0.01"
                           value="<?= htmlspecialchars($_POST["precio"] ?? $producto["precio"]) ?>"
                           required>

                </div>

                <div class="col-md-4">

                    <label class="form-label">Stock actual</label>

                    <input type="number"
                           class="form-control"
                           value="<?= $producto["stock_actual"] ?>"
                           readonly>

                </div>

                <div class="col-md-4">

                    <label class="form-label">Stock mínimo</label>

                    <input type="number"
                           name="stock_minimo"
                           class="form-control"
                           min="0"
                           max="2147483647"
                           step="1"
                           value="<?= htmlspecialchars($_POST["stock_minimo"] ?? $producto["stock_minimo"]) ?>"
                           required>

                </div>

                <div class="col-12">

                    <p class="texto-secundario small">
                        El stock actual se modifica mediante entradas
                        y salidas de inventario.
                    </p>

                </div>

                <div class="col-12 mt-3">

                    <button type="submit" class="btn btn-primary">
                        Guardar cambios
                    </button>

                    <a href="panel.php"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                </div>

            </div>

        </form>

    </div>

</main>

<script>
document.getElementById("formEditar")
.addEventListener("submit", function(event) {

    const nombre = this.elements["nombre"].value.trim();
    const precio = Number(this.elements["precio"].value);
    const minimo = Number(this.elements["stock_minimo"].value);

    if (!nombre) {
        event.preventDefault();
        alert("El nombre es obligatorio.");
        return;
    }

    if (precio < 0 || minimo < 0) {
        event.preventDefault();
        alert("No se permiten valores negativos.");
    }

});
</script>

</body>
</html>
