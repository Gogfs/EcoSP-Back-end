<?php
require_once __DIR__ . '/cors.php';

header("Content-Type: application/json; charset=UTF-8");

require_once "../conexao.php";

// Este endpoint disponibiliza os ecopontos cadastrados no banco,
// incluindo as categorias relacionadas a cada local.
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    header("Allow: GET");
    echo json_encode(
        ["erro" => "Método HTTP não permitido."],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

try {
    $sql = "
        SELECT
            e.id,
            e.name,
            e.address,
            e.neighborhood,
            e.latitude,
            e.longitude,
            e.operating_hours,
            e.contact_phone,
            c.id AS category_id,
            c.name AS category_name,
            c.slug AS category_slug,
            c.icon_name AS category_icon
        FROM ecopoints AS e
        LEFT JOIN ecopoint_categories AS ec
            ON ec.ecopoint_id = e.id
        LEFT JOIN categories AS c
            ON c.id = ec.category_id
        ORDER BY e.id ASC, c.id ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Agrupa as linhas para devolver um único objeto por ecoponto.
    $ecopontos = [];

    foreach ($linhas as $linha) {
        $id = (int) $linha["id"];

        if (!isset($ecopontos[$id])) {
            $ecopontos[$id] = [
                "id" => $id,
                "name" => $linha["name"],
                "address" => $linha["address"],
                "neighborhood" => $linha["neighborhood"],
                "latitude" => (float) $linha["latitude"],
                "longitude" => (float) $linha["longitude"],
                "operating_hours" => $linha["operating_hours"],
                "contact_phone" => $linha["contact_phone"],
                "accepted_categories" => []
            ];
        }

        // Como os JOINs são LEFT, um ecoponto sem categoria
        // também será retornado, com a lista de categorias vazia.
        if ($linha["category_id"] !== null) {
            $ecopontos[$id]["accepted_categories"][] = [
                "id" => (int) $linha["category_id"],
                "name" => $linha["category_name"],
                "slug" => $linha["category_slug"],
                "icon_name" => $linha["category_icon"]
            ];
        }
    }

    http_response_code(200);
    echo json_encode(
        array_values($ecopontos),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

} catch (PDOException $e) {
    error_log("Erro ao consultar ecopontos: " . $e->getMessage());

    http_response_code(500);
    echo json_encode(
        ["erro" => "Erro interno ao consultar os ecopontos."],
        JSON_UNESCAPED_UNICODE
    );
}
