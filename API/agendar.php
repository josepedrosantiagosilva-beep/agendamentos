<?php
header('Content-Type: application/json');
require_once 'db.php';

// 1. Recebimento de dados
$telefone   = filter_var($_POST['telefone'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
$servico_id = (int)($_POST['servico_id'] ?? 0);
$data       = $_POST['data'] ?? '';
$hora       = $_POST['hora'] ?? '';

// 2. Validação básica
if (empty($telefone) || $servico_id <= 0 || empty($data) || empty($hora)) {
    echo json_encode(["success" => false, "message" => "Preencha todos os campos corretamente."]);
    exit;
}

try {
    // 3. Descobrir qual estabelecimento é dono deste serviço
    // Isso é vital para o SaaS não misturar os agendamentos
    $sql_servico = "SELECT estabelecimento_id FROM servicos WHERE id = ? LIMIT 1";
    $stmt_s = $conn->prepare($sql_servico);
    $stmt_s->bind_param("i", $servico_id);
    $stmt_s->execute();
    $res_s = $stmt_s->get_result();
    $servico = $res_s->fetch_assoc();

    if (!$servico) {
        throw new Exception("Serviço não encontrado.");
    }

    $estabelecimento_id = $servico['estabelecimento_id'];

    // 4. Verificação de Conflito (Evitar agendamento duplicado no mesmo horário)
    $sql_conflito = "SELECT id FROM agendamentos WHERE estabelecimento_id = ? AND data = ? AND hora = ? LIMIT 1";
    $stmt_c = $conn->prepare($sql_conflito);
    $stmt_c->bind_param("iss", $estabelecimento_id, $data, $hora);
    $stmt_c->execute();
    if ($stmt_c->get_result()->num_rows > 0) {
        throw new Exception("Este horário já foi preenchido. Escolha outro.");
    }

    // 5. Inserção final com o estabelecimento_id
    $sql_insert = "INSERT INTO agendamentos (estabelecimento_id, servico_id, telefone_cliente, data, hora, status) VALUES (?, ?, ?, ?, ?, 'pendente')";
    $stmt_i = $conn->prepare($sql_insert);
    $stmt_i->bind_param("iisss", $estabelecimento_id, $servico_id, $telefone, $data, $hora);

    if ($stmt_i->execute()) {
        echo json_encode([
            "success" => true, 
            "message" => "Agendamento realizado com sucesso!",
            "protocolo" => $stmt_i->insert_id
        ]);
    } else {
        throw new Exception("Erro ao processar agendamento.");
    }

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}