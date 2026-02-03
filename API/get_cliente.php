<?php
header('Content-Type: application/json');
require_once 'db.php';

// 1. O TENANT_ID deve estar definido (pelo slug na URL ou sessão)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(['success' => false, 'message' => 'Estabelecimento não identificado.']);
    exit;
}

$id_loja = TENANT_ID;
$telefone = $_GET['telefone'] ?? '';

if (!$telefone) {
    echo json_encode(['success' => false, 'message' => 'Telefone não fornecido']);
    exit;
}

try {
    // 2. Busca o cliente específico DESTE estabelecimento
    // Note: Sua tabela 'clientes' também precisará da coluna 'estabelecimento_id'
    $stmt = $conn->prepare("SELECT * FROM clientes WHERE telefone = ? AND estabelecimento_id = ? LIMIT 1");
    $stmt->bind_param("si", $telefone, $id_loja);
    $stmt->execute();
    $res_cliente = $stmt->get_result();
    $cliente = $res_cliente->fetch_assoc();

    if (!$cliente) {
        echo json_encode(['success' => false, 'message' => 'Cliente não encontrado neste estabelecimento.']);
        exit;
    }

    // 3. Busca agendamentos do cliente APENAS deste estabelecimento
    $sql_agendamentos = "
        SELECT a.id, s.nome as servico, a.data, a.hora, a.status
        FROM agendamentos a
        JOIN servicos s ON s.id = a.servico_id
        WHERE a.telefone_cliente = ? AND a.estabelecimento_id = ?
        ORDER BY a.data DESC, a.hora DESC
    ";
    
    $stmt2 = $conn->prepare($sql_agendamentos);
    $stmt2->bind_param("si", $telefone, $id_loja);
    $stmt2->execute();
    $res_agendamentos = $stmt2->get_result();
    
    $agendamentos = [];
    while ($row = $res_agendamentos->fetch_assoc()) {
        $agendamentos[] = $row;
    }

    echo json_encode([
        'success' => true,
        'cliente' => $cliente,
        'agendamentos' => $agendamentos
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro interno: ' . $e->getMessage()]);
}