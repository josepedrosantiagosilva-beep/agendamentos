<?php
header('Content-Type: application/json');
require_once 'db.php';

// 1. Verificação de Identificação (Sessão Admin)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(["success" => false, "message" => "Acesso negado. Faça login novamente."]);
    exit;
}

$id_loja = TENANT_ID;
$data = $_POST['data'] ?? '';

if (empty($data)) {
    echo json_encode(["success" => false, "message" => "Data não informada."]);
    exit;
}

try {
    // 2. Verifica se o dia já está fechado PARA ESTA LOJA específica
    $check = $conn->prepare("SELECT id FROM dias_fechados WHERE data_fechada = ? AND estabelecimento_id = ?");
    $check->bind_param("si", $data, $id_loja);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        // 3. O dia já estava fechado: Vamos REABRIR (Deletar o registro)
        $stmt = $conn->prepare("DELETE FROM dias_fechados WHERE data_fechada = ? AND estabelecimento_id = ?");
        $acao = "reaberto";
    } else {
        // 4. O dia estava aberto: Vamos FECHAR (Inserir o registro)
        $stmt = $conn->prepare("INSERT INTO dias_fechados (data_fechada, estabelecimento_id) VALUES (?, ?)");
        $acao = "fechado";
    }

    $stmt->bind_param("si", $data, $id_loja);
    
    if ($stmt->execute()) {
        echo json_encode([
            "success" => true, 
            "status" => $acao,
            "message" => "O dia foi $acao com sucesso!"
        ]);
    } else {
        throw new Exception($conn->error);
    }

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erro ao processar: " . $e->getMessage()]);
}