<?php
header('Content-Type: application/json');
require_once 'db.php';

// 1. Verificação de Identificação (Sessão Administrativa)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(["success" => false, "message" => "Acesso negado. Faça login novamente."]);
    exit;
}

$id_loja = TENANT_ID;
$hora = $_POST['hora'] ?? '';

if (!empty($hora)) {
    try {
        // 2. SQL Seguro: Remove o horário APENAS para este estabelecimento
        // Usamos estabelecimento_id para garantir que um dono não afete a grade do outro
        $stmt = $conn->prepare("DELETE FROM horarios_config WHERE hora = ? AND estabelecimento_id = ?");
        $stmt->bind_param("si", $hora, $id_loja);
        
        if ($stmt->execute()) {
            // Verificamos se alguma linha foi realmente removida
            if ($stmt->affected_rows > 0) {
                echo json_encode(["success" => true, "message" => "Horário removido da sua grade."]);
            } else {
                echo json_encode(["success" => false, "message" => "Horário não encontrado na sua configuração."]);
            }
        } else {
            throw new Exception($conn->error);
        }
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Erro ao processar: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Hora não especificada."]);
}
?>