
<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

require_once "conexion.php";

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

$error = "";

$categorias = $conexion->query("
    SELECT * FROM categorias
    WHERE estado = 1
    ORDER BY nombre
")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $codigo = strtoupper(trim($_POST["codigo"] ?? ""));
    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");

    $precio = filter_var(
        $_POST["precio"] ?? "",
        FILTER_VALIDATE_FLOAT
    );

    $stock = filter_var(
        $_POST["stock_actual"] ?? "",
        FILTER_VALIDATE_INT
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

    } elseif ($codigo === "" || $nombre === "") {

        $error = "Completa los campos obligatorios.";

    } elseif (
        mb_strlen($codigo) > 50 ||
        mb_strlen($nombre) > 150
    ) {

        $error = "El código o nombre es demasiado largo.";

    } elseif (
        $precio === false ||
        $stock === false ||
        $minimo === false ||
        $precio < 0 ||
        $precio > 9999999999.99 ||
        $stock < 0 ||
        $stock > 2147483647 ||
        $minimo < 0 ||
        $minimo > 2147483647
    ) {

        $error = "Ingresa precios y cantidades válidos.";

    } elseif (!in_array($categoria, $categoriasValidas, true)) {

        $error = "Selecciona una categoría válida.";

    } else {

        try {

            $conexion->beginTransaction();

            $sql = "INSERT INTO productos
                    (codigo, nombre, descripcion, precio,
                     stock_actual, stock_minimo, id_categoria)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conexion->prepare($sql);

            $stmt->execute([
                $codigo,
                $nombre,
                $descripcion,
                $precio,
                $stock,
                $minimo,
                $categoria
            ]);

            $id_producto = $conexion->lastInsertId();

            if ($stock > 0) {

                $movimiento = $conexion->prepare("
                    INSERT INTO movimientos
                    (tipo, cantidad, observacion,
                     id_producto, id_usuario)
                    VALUES ('ENTRADA', ?, ?, ?, ?)
                ");

                $movimiento->execute([
                    $stock,
                    "Stock inicial",
                    $id_producto,
                    $_SESSION["id_usuario"]
                ]);
            }

            $conexion->commit();

            header("Location: panel.php?registrado=1");
            exit;

        } catch (PDOException $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            if (($e->errorInfo[1] ?? 0) == 1062) {
                $error = "El código de producto ya existe.";
            } else {
                $error = "No se pudo registrar el producto.";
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

    <title>TecnoStock | Nuevo producto</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="estilos.css">
</head>

<body>

<nav class="navbar navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="panel.php">
            TecnoStock
        </a>

        <a href="panel.php" class="btn btn-outline-light btn-sm">
            Volver al inventario
        </a>
    </div>
</nav>

<main class="container py-5" style="max-width: 850px;">

    <h1>Registrar producto</h1>

    <p class="texto-secundario mb-4">
        Agrega un nuevo producto al inventario.
    </p>

    <div class="card p-4">

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="formProducto">

            <input type="hidden" name="csrf"
                   value="<?= htmlspecialchars($_SESSION["csrf"]) ?>">

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">Código del producto</label>

                    <input type="text"
                           name="codigo"
                           class="form-control"
                           placeholder="Ejemplo: TEC-001"
                           maxlength="50"
                           value="<?= htmlspecialchars($_POST["codigo"] ?? "") ?>"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Nombre del producto</label>

                    <input type="text"
                           name="nombre"
                           class="form-control"
                           placeholder="Ejemplo: Mouse inalámbrico"
                           maxlength="150"
                           value="<?= htmlspecialchars($_POST["nombre"] ?? "") ?>"
                           required>
                </div>

                <div class="col-12">
                    <label class="form-label">Categoría</label>

                    <select name="id_categoria"
                            class="form-select"
                            required>

                        <option value="">
                            Selecciona una categoría
                        </option>

                        <?php foreach ($categorias as $c): ?>

                            <option value="<?= $c["id_categoria"] ?>"
                                <?= ($_POST["id_categoria"] ?? "") == $c["id_categoria"] ? "selected" : "" ?>>

                                <?= htmlspecialchars($c["nombre"]) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label">Descripción</label>

                    <textarea name="descripcion"
                              class="form-control"
                              rows="3"
                              placeholder="Características del producto"><?= htmlspecialchars($_POST["descripcion"] ?? "") ?></textarea>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Precio ($)</label>

                    <input type="number"
                           name="precio"
                           class="form-control"
                           min="0"
                           max="9999999999.99"
                           step="0.01"
                           value="<?= htmlspecialchars($_POST["precio"] ?? "") ?>"
                           required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Stock actual</label>

                    <input type="number"
                           name="stock_actual"
                           class="form-control"
                           min="0"
                           max="2147483647"
                           step="1"
                           value="<?= htmlspecialchars($_POST["stock_actual"] ?? "0") ?>"
                           required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Stock mínimo</label>

                    <input type="number"
                           name="stock_minimo"
                           class="form-control"
                           min="0"
                           max="2147483647"
                           step="1"
                           value="<?= htmlspecialchars($_POST["stock_minimo"] ?? "5") ?>"
                           required>
                </div>

                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary">
                        Guardar producto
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
document.getElementById("formProducto")
.addEventListener("submit", function(event) {

    const codigo = this.elements["codigo"].value.trim();
    const nombre = this.elements["nombre"].value.trim();

    const precio = Number(this.elements["precio"].value);
    const stock = Number(this.elements["stock_actual"].value);
    const minimo = Number(this.elements["stock_minimo"].value);

    if (!codigo || !nombre) {
        event.preventDefault();
        alert("El código y el nombre son obligatorios.");
        return;
    }

    if (precio < 0 || stock < 0 || minimo < 0) {
        event.preventDefault();
        alert("No se permiten valores negativos.");
    }
});
</script>

</body>
</html>
