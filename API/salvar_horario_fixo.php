<?php
header('Content-Type: application/json');
require_once 'db.php'; 

// 1. Verificação de Identificação (Sessão Admin)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(["success" => false, "message" => "Acesso negado."]);
    exit;
}

$id_loja = TENANT_ID;
$hora = $_POST['hora'] ?? '';

if (!empty($hora)) {
    try {
        // 2. Inserção vinculada ao estabelecimento
        // Usamos INSERT IGNORE para não duplicar o mesmo horário para a mesma loja
        $stmt = $conn->prepare("INSERT IGNORE INTO horarios_config (hora, estabelecimento_id) VALUES (?, ?)");
        $stmt->bind_param("si", $hora, $id_loja);
        
        if ($stmt->execute()) {
            echo json_encode(["success" => true]);
        } else {
            throw new Exception($conn->error);
        }
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Erro ao salvar: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Hora não informada."]);
}
?>