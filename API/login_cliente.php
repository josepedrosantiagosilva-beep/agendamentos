<?php
header('Content-Type: application/json');
require_once 'db.php'; 

// 1. Verificação de Identificação (SaaS)
// O db.php já deve ter definido o TENANT_ID via slug ou sessão
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(["success" => false, "message" => "Estabelecimento não identificado."]);
    exit;
}

$id_loja = TENANT_ID;
// Limpa o telefone para garantir que buscaremos apenas números no banco
$telefone = preg_replace('/\D/', '', $_POST['telefone'] ?? '');

// Validação básica de entrada
if (strlen($telefone) < 10) {
    echo json_encode(["success" => false, "message" => "Por favor, informe um telefone válido."]);
    exit;
}

try {
    // 2. Busca o cliente especificamente para este estabelecimento
    // No SaaS, o mesmo telefone pode estar em lojas diferentes, por isso filtramos pelo id_loja
    $stmt = $conn->prepare("SELECT id, nome FROM clientes WHERE telefone = ? AND estabelecimento_id = ? LIMIT 1");
    $stmt->bind_param("si", $telefone, $id_loja);
    $stmt->execute();
    $result = $stmt->get_result();
    $cliente = $result->fetch_assoc();

    if ($cliente) {
        // 3. Login bem-sucedido: Inicia a sessão
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $_SESSION['cliente_id'] = $cliente['id'];
        $_SESSION['cliente_nome'] = $cliente['nome'];
        $_SESSION['cliente_telefone'] = $telefone;
        $_SESSION['tenant_auth'] = $id_loja; // Trava de segurança para não misturar sessões de lojas

        echo json_encode([
            "success" => true, 
            "message" => "Login realizado! Bem-vindo(a), " . $cliente['nome'],
            "nome" => $cliente['nome']
        ]);
    } else {
        // 4. Falha no login: Cliente não existe neste tenant
        echo json_encode([
            "success" => false, 
            "message" => "Telefone não encontrado. Se for sua primeira vez, realize o cadastro."
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Erro interno no servidor."]);
}