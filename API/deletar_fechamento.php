<?php
header('Content-Type: application/json');
require_once 'db.php';

// 1. Verificação de Autenticação (SaaS Security)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Usuário não autenticado."]);
    exit;
}

// 2. Recebimento do ID do Agendamento
$id_agendamento = (int)($_POST['id'] ?? 0);

if ($id_agendamento <= 0) {
    echo json_encode(["success" => false, "message" => "ID do agendamento inválido."]);
    exit;
}

try {
    // 3. Delete com trava de Tenant (estabelecimento_id)
    // Isso impede que o Estabelecimento A delete agendamentos do Estabelecimento B
    $sql = "DELETE FROM agendamentos WHERE id = ? AND estabelecimento_id = ?";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception("Erro interno no servidor.");
    }

    $id_loja = TENANT_ID;
    $stmt->bind_param("ii", $id_agendamento, $id_loja);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(["success" => true, "message" => "Agendamento removido com sucesso!"]);
        } else {
            // Se o ID existir mas for de outra empresa, affected_rows será 0
            echo json_encode(["success" => false, "message" => "Agendamento não encontrado ou sem permissão."]);
        }
    } else {
        throw new Exception("Erro ao excluir do banco de dados.");
    }

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}