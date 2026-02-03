<?php
header('Content-Type: application/json');
require_once 'db.php'; // Já contém a conexão e a lógica do TENANT_ID

try {
    // 1. Verifica se o estabelecimento foi identificado pelo db.php
    if (!defined('TENANT_ID') || TENANT_ID === null) {
        echo json_encode([
            "success" => false,
            "nome" => "Sistema de Agendamento",
            "logo" => "default.png",
            "message" => "Estabelecimento não identificado."
        ]);
        exit;
    }

    $id_loja = TENANT_ID;

    // 2. Busca os dados específicos DESTE estabelecimento
    $stmt = $conn->prepare("SELECT * FROM estabelecimentos WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $id_loja);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $dados = $result->fetch_assoc();
        
        // Removemos informações sensíveis (como senhas ou chaves de API) antes de enviar ao Front-end
        unset($dados['senha_admin']); 
        
        echo json_encode([
            "success" => true,
            "data" => $dados
        ]);
    } else {
        // Fallback caso o ID por algum motivo não retorne dados
        echo json_encode([
            "success" => false,
            "nome" => "Estabelecimento não encontrado",
            "logo" => "default.png"
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}

// O fechamento da conexão já é tratado ou pode ser deixado para o fim do script
mysqli_close($conn);
?>