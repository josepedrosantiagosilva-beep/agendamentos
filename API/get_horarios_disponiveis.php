<?php
require_once 'db.php';
header('Content-Type: application/json');

// 1. Verificação de Identificação (SaaS)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(["error" => "Estabelecimento não identificado."]);
    exit;
}

$id_loja = TENANT_ID;
$data = $_GET['data'] ?? '';

if (!$data) {
    echo json_encode([]);
    exit;
}

try {
    // 2. Pega a Grade Mestra específica DESTE estabelecimento
    $stmtFixos = $conn->prepare("SELECT DATE_FORMAT(hora, '%H:%i') as hora FROM horarios_config WHERE estabelecimento_id = ? ORDER BY hora ASC");
    $stmtFixos->bind_param("i", $id_loja);
    $stmtFixos->execute();
    $resFixos = $stmtFixos->get_result();
    $todosHorarios = [];
    while($row = $resFixos->fetch_assoc()) { 
        $todosHorarios[] = $row['hora']; 
    }

    // 3. Busca horários bloqueados manualmente pelo dono da loja
    $stmtBloqueados = $conn->prepare("SELECT DATE_FORMAT(hora_bloqueio, '%H:%i') as hora FROM horarios_bloqueados WHERE data_bloqueio = ? AND estabelecimento_id = ?");
    $stmtBloqueados->bind_param("si", $data, $id_loja);
    $stmtBloqueados->execute();
    $resBloqueados = $stmtBloqueados->get_result();
    $bloqueados = [];
    while($row = $resBloqueados->fetch_assoc()) { 
        $bloqueados[] = $row['hora']; 
    }

    // 4. Busca horários OCUPADOS por outros clientes NESTA loja
    $stmtOcupados = $conn->prepare("SELECT DATE_FORMAT(hora, '%H:%i') as hora FROM agendamentos WHERE data = ? AND estabelecimento_id = ? AND status != 'cancelado'");
    $stmtOcupados->bind_param("si", $data, $id_loja);
    $stmtOcupados->execute();
    $resOcupados = $stmtOcupados->get_result();
    $ocupados = [];
    while($row = $resOcupados->fetch_assoc()) { 
        $ocupados[] = $row['hora']; 
    }

    // 5. Filtra a lista final (Apenas horários que estão na grade e NÃO estão bloqueados ou ocupados)
    $disponiveis = array_filter($todosHorarios, function($h) use ($bloqueados, $ocupados) {
        return !in_array($h, $bloqueados) && !in_array($h, $ocupados);
    });

    // array_values reseta os índices para manter o formato de lista [0, 1, 2...] no JSON
    echo json_encode(array_values($disponiveis));

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Erro ao processar horários."]);
}