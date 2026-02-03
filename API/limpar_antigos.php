<?php
header('Content-Type: application/json');
require_once 'db.php';

// 1. Verificação de Autenticação (Sessão Administrativa)
// Somente o dono logado pode limpar seus próprios dados.
if (!defined('TENANT_ID') || TENANT_ID === null) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Acesso negado. Faça login novamente."]);
    exit;
}

$id_loja = TENANT_ID;

try {
    // 2. SQL de Limpeza Seletiva
    // Filtramos pelo ID numérico (muito mais rápido que JOIN com slug)
    // Deletamos apenas o que já passou (data/hora) OU o que foi cancelado.
    $sql = "DELETE FROM agendamentos 
            WHERE estabelecimento_id = ? 
            AND (
                CONCAT(data, ' ', hora) < NOW() 
                OR status = 'cancelado'
            )";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_loja);
    
    if ($stmt->execute()) {
        $removidos = $stmt->affected_rows;
        echo json_encode([
            "success" => true, 
            "message" => "Limpeza realizada com sucesso!",
            "registros_removidos" => $removidos
        ]);
    } else {
        throw new Exception("Erro ao executar limpeza no banco de dados.");
    }

} catch (Exception $e) {
    echo json_encode([
        "success" => false, 
        "message" => $e->getMessage()
    ]);
}