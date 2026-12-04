
<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

require_once "conexion.php";

$buscar = trim($_GET["buscar"] ?? "");

$estadisticas = $conexion->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(stock_actual), 0) AS unidades,
        COALESCE(SUM(stock_actual < stock_minimo), 0) AS alertas,
        COALESCE(SUM(precio * stock_actual), 0) AS valor
    FROM productos
    WHERE estado = 1
")->fetch(PDO::FETCH_ASSOC);

$sql = "SELECT p.*, c.nombre AS categoria
        FROM productos p
        INNER JOIN categorias c
        ON p.id_categoria = c.id_categoria
        WHERE p.estado = 1
        AND (
            p.nombre LIKE ?
            OR p.codigo LIKE ?
            OR c.nombre LIKE ?
        )
        ORDER BY p.id_producto DESC";

$stmt = $conexion->prepare($sql);

$termino = "%" . $buscar . "%";

$stmt->execute([$termino, $termino, $termino]);

$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TecnoStock | Inventario</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="estilos.css">
</head>

<body>

<nav class="navbar navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="panel.php">
            TecnoStock
        </a>

        <div class="d-flex align-items-center gap-3">
            <span class="texto-secundario">
                <?= htmlspecialchars($_SESSION["nombre"]) ?>
            </span>

            <a href="cerrar_sesion.php"
               class="btn btn-outline-light btn-sm">
                Cerrar sesión
            </a>
        </div>
    </div>
</nav>

<main class="container py-5">

    <h1>Panel de inventario</h1>

    <p class="texto-secundario mb-4">
        Administra tus productos y controla tus existencias.
    </p>

    <?php if (isset($_GET["registrado"])): ?>
        <div class="alert alert-success">
            Producto registrado correctamente.
        </div>
    <?php endif; ?>
<?php if (isset($_GET["editado"])): ?>
    <div class="alert alert-success">
        Producto actualizado correctamente.
    </div>
<?php endif; ?>
<?php if (isset($_GET["desactivado"])): ?>
    <div class="alert alert-success">
        Producto desactivado correctamente.
    </div>
<?php endif; ?>
<?php if (isset($_GET["movimiento"])): ?>
    <div class="alert alert-success">
        Movimiento registrado correctamente.
    </div>
<?php endif; ?>
    <div class="row g-3 mb-5">

        <div class="col-6 col-lg-3">
            <div class="card estadistica">
                <p>Productos activos</p>
                <h2><?= $estadisticas["total"] ?></h2>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card estadistica">
                <p>Unidades disponibles</p>
                <h2><?= $estadisticas["unidades"] ?></h2>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card estadistica">
                <p>Alertas de stock</p>
                <h2 class="text-danger">
                    <?= $estadisticas["alertas"] ?>
                </h2>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card estadistica">
                <p>Valor a precio de venta</p>
                <h2 style="font-size: 26px;">
                    $<?= number_format(
                        $estadisticas["valor"], 0, ",", "."
                    ) ?>
                </h2>
            </div>
        </div>

    </div>

    <div class="card p-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h3>Productos</h3>
                <p class="texto-secundario mb-0">
                    Catálogo de accesorios tecnológicos
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">

    <a href="historial.php"
       class="btn btn-outline-light">
        Historial de movimientos
    </a>

    <a href="registrar_producto.php"
       class="btn btn-primary">
        + Nuevo producto
    </a>

</div>
        </div>

        <form method="GET" class="d-flex flex-wrap gap-2 mb-4">

            <input type="search"
                   name="buscar"
                   class="form-control flex-grow-1"
                   style="width: auto;"
                   placeholder="Buscar por nombre, código o categoría..."
                   value="<?= htmlspecialchars($buscar) ?>">

            <button class="btn btn-outline-light">
                Buscar
            </button>

            <a href="panel.php" class="btn btn-outline-secondary">
                Limpiar
            </a>

        </form>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Precio</th>
                        <th>Stock actual</th>
                        <th>Stock mínimo</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($productos as $producto): ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($producto["codigo"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($producto["nombre"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($producto["categoria"]) ?>
                        </td>

                        <td>
                            $<?= number_format(
                                $producto["precio"], 0, ",", "."
                            ) ?>
                        </td>

                        <td><?= $producto["stock_actual"] ?></td>

                        <td><?= $producto["stock_minimo"] ?></td>

                        <td>
                            <?php if (
                                $producto["stock_actual"] <
                                $producto["stock_minimo"]
                            ): ?>

                                <span class="stock-bajo">
                                    Stock bajo
                                </span>

                            <?php else: ?>

                                <span class="stock-normal">
                                    Normal
                                </span>

                            <?php endif; ?>
                        </td>
                        <td>
   <div class="d-flex flex-wrap gap-2">
        <a href="editar_producto.php?id=<?= $producto['id_producto'] ?>"
           class="btn btn-outline-light btn-sm">
            Editar
        </a>
<a href="movimiento.php?id=<?= $producto['id_producto'] ?>&tipo=ENTRADA"
   class="btn btn-outline-success btn-sm">
    Entrada
</a>

<a href="movimiento.php?id=<?= $producto['id_producto'] ?>&tipo=SALIDA"
   class="btn btn-outline-warning btn-sm">
    Salida
</a>
        <a href="desactivar_producto.php?id=<?= $producto['id_producto'] ?>"
           class="btn btn-outline-danger btn-sm">
            Desactivar
        </a>

    </div>
</td>
                    </tr>

                <?php endforeach; ?>

                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5">
                            No se encontraron productos.
                        </td>
                    </tr>
                <?php endif; ?>

                </tbody>

            </table>

        </div>
    </div>

    <p class="pie">
        TecnoStock © 2026 | Sistema de gestión de inventario
    </p>

</main>

</body>
</html>
