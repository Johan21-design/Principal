
<?php

session_start();

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/conexion_mysql.php";

// Verificar sesión
if (!isset($_SESSION["idUsuario"])) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Debes iniciar sesión."
    ]);

    exit;
}

$idUsuario = (int) $_SESSION["idUsuario"];

// CONSULTAR INGRESOS
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $sql = "SELECT
                idIngreso,
                ingMonto,
                ingFecha,
                ingDescripcion
            FROM ingreso
            WHERE ingUsuario = ?
            ORDER BY idIngreso DESC";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $idUsuario);
    $stmt->execute();

    $resultado = $stmt->get_result();

    $ingresos = [];
    $total = 0;

    while ($fila = $resultado->fetch_assoc()) {

        $total += (float) $fila["ingMonto"];

        $ingresos[] = [
            "id" => $fila["idIngreso"],
            "monto" => $fila["ingMonto"],
            "fecha" => $fila["ingFecha"],
            "descripcion" => $fila["ingDescripcion"]
        ];
    }

    echo json_encode([
        "success" => true,
        "total" => $total,
        "ingresos" => $ingresos
    ]);

    $stmt->close();
    $conexion->close();
    exit;
}


// REGISTRAR INGRESO
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $cantidad = filter_input(
        INPUT_POST,
        "cantidad",
        FILTER_VALIDATE_FLOAT
    );

    $tipo = trim($_POST["tipo"] ?? "");

    $tiposPermitidos = [
        "Salario",
        "Ingreso extra"
    ];

    if ($cantidad === false || $cantidad === null || $cantidad <= 0) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Ingresa una cantidad válida."
        ]);

        $conexion->close();
        exit;
    }

    if (!in_array($tipo, $tiposPermitidos, true)) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Selecciona una categoría válida."
        ]);

        $conexion->close();
        exit;
    }

    $sql = "INSERT INTO ingreso
            (ingMonto, ingFecha, ingDescripcion, ingUsuario)
            VALUES (?, CURDATE(), ?, ?)";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "dsi",
        $cantidad,
        $tipo,
        $idUsuario
    );

    if ($stmt->execute()) {

        echo json_encode([
            "success" => true,
            "message" => "Ingreso registrado correctamente."
        ]);

    } else {

        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "No se pudo registrar el ingreso."
        ]);
    }

    $stmt->close();
    $conexion->close();
    exit;
}

http_response_code(405);

echo json_encode([
    "success" => false,
    "message" => "Método no permitido."
]);

$conexion->close();

?>
