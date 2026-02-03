<?php
header('Content-Type: application/json');
require_once 'db.php'; // O db.php já inicia a sessão e define o TENANT_ID

// 1. Verificação de Autenticação (SaaS)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Acesso negado."]);
    exit;
}

// 2. Coleta o ID de forma segura
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;

if ($id > 0) {
    // 3. O SEGREDO DO SAAS: 
    // Além do ID do agendamento, filtramos pelo ID do estabelecimento logado.
    $stmt = $conn->prepare("DELETE FROM agendamentos WHERE id = ? AND estabelecimento_id = ?");
    
    // Pegamos o TENANT_ID que o seu db.php já preparou
    $id_loja = TENANT_ID;
    $stmt->bind_param("ii", $id, $id_loja);

    if ($stmt->execute()) {
        // Se affected_rows for 0, significa que o ID não existe OU não pertence a essa loja
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Agendamento não encontrado ou permissão negada.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro interno: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'ID do agendamento inválido.']);
}

$conn->close();