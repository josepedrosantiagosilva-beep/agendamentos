<?php
header('Content-Type: application/json');
require_once 'db.php'; 

if (!defined('TENANT_ID') || TENANT_ID === null) {
    http_response_code(400);
    echo json_encode(['error' => 'Estabelecimento não identificado']);
    exit;
}

try {
    $id_loja = TENANT_ID;

    $query = "SELECT id, nome, preco, duracao, imagem 
              FROM servicos 
              WHERE estabelecimento_id = ? 
              ORDER BY nome ASC";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_loja);
    $stmt->execute();
    $result = $stmt->get_result();

    $servicos = [];
    
    // Configuração de caminhos
    $pasta_base = 'uploads/servicos/';
    $fallback = $pasta_base . 'default-service.png';

    while($row = $result->fetch_assoc()) {
        $row['preco'] = (float)$row['preco'];
        $row['duracao'] = (int)$row['duracao'];
        
        $nomeArquivo = trim($row['imagem']);
        
        // 1. Limpa o nome (remove caminhos antigos se houver)
        // Se no banco estiver "uploads/servicos/foto.jpg", pegamos só "foto.jpg"
        $nomeLimpo = basename($nomeArquivo);
        
        // 2. Monta o caminho que o PHP vai checar no disco
        // ../ pois o PHP está dentro da pasta /API/
        $caminhoFisico = "../" . $pasta_base . $nomeLimpo;

        // 3. Verifica se o arquivo existe e não é uma pasta
        if (!empty($nomeLimpo) && file_exists($caminhoFisico) && !is_dir($caminhoFisico)) {
            $row['imagem'] = $pasta_base . $nomeLimpo;
        } else {
            $row['imagem'] = $fallback;
        }
        
        $servicos[] = $row;
    }

    echo json_encode($servicos);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao carregar serviços']);
}