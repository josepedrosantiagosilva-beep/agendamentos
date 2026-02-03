<?php
require_once 'db.php';
header('Content-Type: application/json');

// 1. Identificação do Tenant (Via Slug na URL ou Sessão)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(["success" => false, "message" => "Estabelecimento não identificado."]);
    exit;
}

$id_loja = TENANT_ID;

try {
    // 2. Busca apenas as datas que pertencem a este estabelecimento
    // Adicionamos uma trava de data para não carregar datas do ano passado desnecessariamente
    $stmt = $conn->prepare("SELECT data_fechada FROM dias_fechados WHERE estabelecimento_id = ? AND data_fechada >= CURDATE()");
    $stmt->bind_param("i", $id_loja);
    $stmt->execute();
    $result = $stmt->get_result();

    $datas = [];
    while($row = $result->fetch_assoc()) {
        $datas[] = $row['data_fechada'];
    }

    // 3. Retorna o array de strings (Ex: ["2026-12-25", "2026-01-01"])
    echo json_encode($datas);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>