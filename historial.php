
<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

require_once "conexion.php";

$tipo = $_GET["tipo"] ?? "";

if (!in_array($tipo, ["ENTRADA", "SALIDA"], true)) {
    $tipo = "";
}

$sql = "SELECT m.*, 
               p.nombre AS producto,
               p.codigo,
               p.estado AS estado_producto,
               u.nombre AS responsable
        FROM movimientos m
        INNER JOIN productos p
        ON m.id_producto = p.id_producto
        INNER JOIN usuarios u
        ON m.id_usuario = u.id_usuario";

if ($tipo !== "") {
    $sql .= " WHERE m.tipo = ?";
}

$sql .= " ORDER BY m.fecha_hora DESC,
                   m.id_movimiento DESC";

$stmt = $conexion->prepare($sql);

if ($tipo !== "") {
    $stmt->execute([$tipo]);
} else {
    $stmt->execute();
}

$movimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$estadisticas = $conexion->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(
            CASE WHEN tipo = 'ENTRADA'
            THEN cantidad ELSE 0 END
        ), 0) AS entradas,
        COALESCE(SUM(
            CASE WHEN tipo = 'SALIDA'
            THEN cantidad ELSE 0 END
        ), 0) AS salidas
    FROM movimientos
")->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TecnoStock | Historial de movimientos</title>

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

<main class="container py-5">

    <h1>Historial de movimientos</h1>

    <p class="texto-secundario mb-4">
        Consulta las entradas y salidas del inventario.
    </p>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card estadistica">

                <p>Movimientos registrados</p>
                <h2><?= $estadisticas["total"] ?></h2>

            </div>
        </div>

        <div class="col-md-4">
            <div class="card estadistica">

                <p>Unidades ingresadas</p>

                <h2 style="color: #86efac;">
                    <?= $estadisticas["entradas"] ?>
                </h2>

            </div>
        </div>

        <div class="col-md-4">
            <div class="card estadistica">

                <p>Unidades retiradas</p>

                <h2 style="color: #ffc107;">
                    <?= $estadisticas["salidas"] ?>
                </h2>

            </div>
        </div>

    </div>

    <div class="card p-4">

        <h3 class="mb-4">Registro de operaciones</h3>

        <div class="d-flex flex-wrap gap-2 mb-4">

            <a href="historial.php"
               class="btn <?= $tipo === "" ? "btn-primary" : "btn-outline-light" ?>">
                Todos
            </a>

            <a href="historial.php?tipo=ENTRADA"
               class="btn <?= $tipo === "ENTRADA" ? "btn-success" : "btn-outline-success" ?>">
                Entradas
            </a>

            <a href="historial.php?tipo=SALIDA"
               class="btn <?= $tipo === "SALIDA" ? "btn-warning" : "btn-outline-warning" ?>">
                Salidas
            </a>

        </div>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>
                    <tr>
                        <th>Fecha y hora</th>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Tipo</th>
                        <th>Cantidad</th>
                        <th>Observación</th>
                        <th>Responsable</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($movimientos as $m): ?>

                        <tr>

                            <td>
                                <?= date(
                                    "d/m/Y H:i",
                                    strtotime($m["fecha_hora"])
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($m["codigo"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($m["producto"]) ?>

                                <?php if (!$m["estado_producto"]): ?>
                                    <small class="d-block texto-secundario">
                                        Desactivado
                                    </small>
                                <?php endif; ?>
                            </td>

                            <td>

                                <?php if ($m["tipo"] === "ENTRADA"): ?>

                                    <span class="stock-normal">
                                        Entrada
                                    </span>

                                <?php else: ?>

                                    <span style="color: #ffc107;">
                                        Salida
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= $m["tipo"] === "ENTRADA" ? "+" : "-" ?>
                                <?= $m["cantidad"] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($m["observacion"] ?? "") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($m["responsable"]) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($movimientos)): ?>

                        <tr>
                            <td colspan="7" class="text-center py-5">
                                No hay movimientos registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <p class="pie">
        TecnoStock © 2026 | Historial de inventario
    </p>

</main>

</body>
</html>
