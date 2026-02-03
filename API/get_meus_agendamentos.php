<?php
header('Content-Type: application/json');
require_once "db.php";

// 1. Verificação de Identificação (SaaS)
// O db.php já processou o 'slug' e definiu o TENANT_ID
if (!defined('TENANT_ID') || TENANT_ID === null) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Estabelecimento não identificado."]);
    exit;
}

$id_loja = TENANT_ID;
$telefone = filter_var($_GET['telefone'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);

if (empty($telefone)) {
    echo json_encode([]);
    exit;
}

try {
    // 2. SQL Seguro com Filtro de Tenant (estabelecimento_id)
    // Isso garante que o cliente veja apenas o histórico DESTA loja específica
    $sql = "SELECT a.id, a.data, a.hora, a.status, s.nome AS nome_do_servico, s.preco
            FROM agendamentos a 
            LEFT JOIN servicos s ON a.servico_id = s.id 
            WHERE a.telefone_cliente = ? AND a.estabelecimento_id = ?
            ORDER BY a.data DESC, a.hora DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $telefone, $id_loja);
    $stmt->execute();
    $result = $stmt->get_result();

    $agendamentos = [];
    while($row = $result->fetch_assoc()) {
        // Formatação amigável para o Front-end
        $row['data_formatada'] = date('d/m/Y', strtotime($row['data']));
        $row['preco'] = (float)$row['preco'];
        $agendamentos[] = $row;
    }

    echo json_encode($agendamentos);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Erro ao buscar agendamentos."]);
}