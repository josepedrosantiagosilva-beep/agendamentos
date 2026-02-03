<?php
header('Content-Type: application/json');
require_once 'db.php';

// 1. Verificação de Identificação (Sessão Admin)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(["success" => false, "message" => "Acesso negado."]);
    exit;
}

$id_loja = TENANT_ID;
$data = $_POST['data'] ?? '';
$hora = $_POST['hora'] ?? '';

if (empty($data) || empty($hora)) {
    echo json_encode(["success" => false, "message" => "Data ou hora não informadas."]);
    exit;
}

try {
    // 2. Verifica se o bloqueio já existe especificamente para ESTA loja
    $check = $conn->prepare("SELECT id FROM horarios_bloqueados WHERE data_bloqueio = ? AND hora_bloqueio = ? AND estabelecimento_id = ?");
    $check->bind_param("ssi", $data, $hora, $id_loja);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        // 3. Já está bloqueado: Vamos DESBLOQUEAR
        $stmt = $conn->prepare("DELETE FROM horarios_bloqueados WHERE data_bloqueio = ? AND hora_bloqueio = ? AND estabelecimento_id = ?");
        $acao = "desbloqueado";
    } else {
        // 4. Não está bloqueado: Vamos BLOQUEAR
        $stmt = $conn->prepare("INSERT INTO horarios_bloqueados (data_bloqueio, hora_bloqueio, estabelecimento_id) VALUES (?, ?, ?)");
        $acao = "bloqueado";
    }

    $stmt->bind_param("ssi", $data, $hora, $id_loja);
    
    if ($stmt->execute()) {
        echo json_encode([
            "success" => true, 
            "acao" => $acao,
            "message" => "Horário $acao com sucesso!"
        ]);
    } else {
        throw new Exception($conn->error);
    }

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erro: " . $e->getMessage()]);
}