<?php
// 1. Configurações de Erro e Cabeçalho
header('Content-Type: application/json');
ini_set('display_errors', 0); 
error_reporting(E_ALL);

session_start();

try {
    require_once 'db.php'; 

    $estabelecimento_id = $_SESSION['admin_id'] ?? null; 

    if (!$estabelecimento_id) {
        http_response_code(401);
        throw new Exception("Sessão expirada. Por favor, faça login novamente.");
    }

    // 2. Recebimento e Sanitização
    $nome = filter_var($_POST['nome'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
    
    // CORREÇÃO PREÇO: Converte "10,50" em "10.50" para o banco não salvar 0
    $preco_raw = $_POST['preco'] ?? '0';
    $preco = (float) str_replace(',', '.', $preco_raw);
    
    $duracao = (int)($_POST['duracao'] ?? 0);
    $caminho_imagem = 'uploads/servicos/default-service.png'; // Valor padrão inicial

    if (empty($nome)) {
        throw new Exception("O nome do serviço é obrigatório.");
    }

    // 3. Tratamento da Imagem
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['foto']['tmp_name'];
        
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime_type = $finfo->file($file_tmp);
        $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];

        if (!in_array($mime_type, $allowed_mimes)) {
            throw new Exception("Arquivo inválido. Apenas JPG, PNG ou WEBP.");
        }

        // Limite de 2MB para evitar erros de servidor
        if ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
            throw new Exception("A imagem é muito grande. Máximo 2MB.");
        }

        $extensao = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $nome_arquivo = "serv_" . $estabelecimento_id . "_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $extensao;
        
        // Caminho físico para o PHP mover o arquivo
        $diretorio_upload = "../uploads/servicos/";

        if (!is_dir($diretorio_upload)) {
            mkdir($diretorio_upload, 0755, true);
        }

        if (move_uploaded_file($file_tmp, $diretorio_upload . $nome_arquivo)) {
            // CORREÇÃO: Caminho que o HTML vai usar (relativo à raiz)
            $caminho_imagem = "uploads/servicos/" . $nome_arquivo;
        }
    }

    // 4. Inserção no Banco
    $sql = "INSERT INTO servicos (estabelecimento_id, nome, preco, duracao, imagem) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception("Erro no banco: " . $conn->error);
    }

    $stmt->bind_param("isdis", $estabelecimento_id, $nome, $preco, $duracao, $caminho_imagem);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true, 
            "message" => "Serviço cadastrado com sucesso!",
            "data" => [
                "id" => $stmt->insert_id,
                "imagem" => $caminho_imagem
            ]
        ]);
    } else {
        throw new Exception("Erro ao salvar no banco de dados.");
    }

} catch (Exception $e) {
    echo json_encode([
        "success" => false, 
        "message" => $e->getMessage()
    ]);
}