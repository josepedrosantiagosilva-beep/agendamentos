<?php
header('Content-Type: application/json');
require_once 'db.php';

session_start();
// No SaaS, precisamos saber quem é o dono logado
$estabelecimento_id = $_SESSION['estabelecimento_id'] ?? null;

if (!$estabelecimento_id) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Não autorizado"]);
    exit;
}

// 1. Recebimento de dados
$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

// 2. Validação de Status Permitidos
$status_permitidos = ['confirmado', 'cancelado', 'concluido', 'pendente'];
if (!in_array($status, $status_permitidos)) {
    echo json_encode(["success" => false, "message" => "Status inválido"]);
    exit;
}

try {
    // 3. UPDATE com trava de segurança (WHERE id AND estabelecimento_id)
    // Isso garante que um dono de estabelecimento não altere agendamentos de outro.
    $sql = "UPDATE agendamentos SET status = ? WHERE id = ? AND estabelecimento_id = ?";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception("Erro interno no servidor.");
    }

    $stmt->bind_param("sii", $status, $id, $estabelecimento_id);

    if ($stmt->execute()) {
        // Verifica se alguma linha foi realmente alterada
        if ($stmt->affected_rows > 0) {
            echo json_encode(["success" => true, "message" => "Status atualizado!"]);
        } else {
            throw new Exception("Agendamento não encontrado ou sem permissão.");
        }
    } else {
        throw new Exception("Erro ao atualizar status.");
    }

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}