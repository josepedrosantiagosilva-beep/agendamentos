<?php
header('Content-Type: application/json');
require_once 'db.php';

// 1. Verificação de Identificação (SaaS)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(["success" => false, "message" => "Estabelecimento não identificado."]);
    exit;
}

$id_loja = TENANT_ID;

try {
    // 2. Busca a grade de horários específica DESTE estabelecimento
    // Ordenamos para que o seletor no Front-end fique na sequência correta
    $sql = "SELECT DATE_FORMAT(hora, '%H:%i') as hora 
            FROM horarios_config 
            WHERE estabelecimento_id = ? 
            ORDER BY hora ASC";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_loja);
    $stmt->execute();
    $result = $stmt->get_result();

    $horarios = [];
    while($row = $result->fetch_assoc()) {
        $horarios[] = $row['hora'];
    }

    // 3. Retorno do array de horários (Ex: ["08:00", "08:30", "09:00"...])
    echo json_encode($horarios);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}