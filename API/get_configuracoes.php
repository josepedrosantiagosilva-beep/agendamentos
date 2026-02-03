<?php
// 1. Configurações de Ambiente
ini_set('display_errors', 0);
error_reporting(E_ALL); // Reportar tudo internamente, mas não exibir

header('Content-Type: application/json');

try {
    // O db.php já faz parte da lógica de identificação do slug
    require_once 'db.php'; 

    // 2. Verificação de Identificação
    // Usamos a constante TENANT_ID que definimos no db.php para garantir consistência
    if (!defined('TENANT_ID') || TENANT_ID === null) {
        throw new Exception("Estabelecimento não identificado. Verifique a URL.");
    }

    $id_loja = TENANT_ID;

    // 3. Busca Completa de Configurações
    // Note que usamos nomes genéricos (nome_estabelecimento em vez de nome_barbearia)
    $stmt = $conn->prepare("SELECT * FROM estabelecimentos WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $id_loja);
    $stmt->execute();
    $result = $stmt->get_result();
    $dados = $result->fetch_assoc();

    if (!$dados) {
        throw new Exception("Configurações não encontradas no sistema.");
    }

    // 4. Resposta JSON Estruturada
    echo json_encode([
        "success" => true,
        "id"      => $dados['id'],
        "nome"    => $dados['nome'] ?? 'Agendamento Online',
        "slug"    => $dados['slug'],
        "logo"    => $dados['logo_path'] ?? null,
        "banner"  => $dados['banner_path'] ?? null,
        "status"  => $dados['status'] ?? 'ativo',
        "tema"   => [
            "primario"    => $dados['cor_primary']     ?? '#888888',
            "fundo"       => $dados['cor_bg']          ?? '#000000',
            "card"        => $dados['cor_card']        ?? '#1a1a1a',
            "texto_btn"   => $dados['cor_btn_text']    ?? '#ffffff',
            "borda"       => $dados['cor_border']      ?? '#333333'
        ],
        "contato" => [
            "telefone" => $dados['telefone'] ?? null,
            "endereco" => $dados['endereco'] ?? null
        ]
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}