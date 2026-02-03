<?php
header('Content-Type: application/json');
require_once 'db.php';

// 1. Verificação de Identificação do Estabelecimento (Sessão do Admin)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(['success' => false, 'message' => 'Acesso negado. Faça login novamente.']);
    exit;
}

$id_loja = TENANT_ID;
$id_servico = isset($_POST['id']) ? intval($_POST['id']) : 0;

if ($id_servico > 0) {
    try {
        // 2. Trava de Segurança SaaS:
        // O DELETE só ocorre se o ID do serviço E o ID do estabelecimento baterem.
        // Isso impede que a Loja A delete serviços da Loja B.
        $stmt = $conn->prepare("DELETE FROM servicos WHERE id = ? AND estabelecimento_id = ?");
        $stmt->bind_param("ii", $id_servico, $id_loja);

        if ($stmt->execute()) {
            // Verificamos se alguma linha foi de fato deletada
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Serviço removido com sucesso.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Serviço não encontrado ou você não tem permissão para removê-lo.']);
            }
        } else {
            throw new Exception($stmt->error);
        }
        $stmt->close();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro interno: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID do serviço inválido.']);
}

$conn->close();
?>