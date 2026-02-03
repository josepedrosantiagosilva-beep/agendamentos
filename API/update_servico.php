<?php
header('Content-Type: application/json');
require_once 'db.php';

if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(['success' => false, 'message' => 'Acesso negado.']);
    exit;
}

$id_loja = TENANT_ID;

$id_servico = intval($_POST['id'] ?? 0);
$nome_novo  = trim($_POST['nome'] ?? '');
$preco_raw  = $_POST['preco'] ?? '0';
$preco      = floatval(str_replace(',', '.', $preco_raw)); 
$duracao    = intval($_POST['duracao'] ?? 0);
$caminho_imagem = null;

if ($id_servico <= 0 || empty($nome_novo)) {
    echo json_encode(['success' => false, 'message' => 'Dados incompletos.']);
    exit;
}

if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
    $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'webp'];
    $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

    if (in_array($extensao, $extensoes_permitidas)) {
        // Nome único para evitar cache do navegador
        $nome_arquivo = "servico_{$id_loja}_" . time() . "_" . md5(uniqid()) . "." . $extensao;
        
        // Caminho físico correto saindo da pasta /API/
        $diretorio_fisico = "../uploads/servicos/"; 
        
        if (!is_dir($diretorio_fisico)) mkdir($diretorio_fisico, 0755, true);

        if (move_uploaded_file($_FILES['foto']['tmp_name'], $diretorio_fisico . $nome_arquivo)) {
            // SALVAMOS APENAS O NOME DO ARQUIVO NO BANCO
            // Isso evita confusão de caminhos (uploads/servicos/...)
            $caminho_imagem = $nome_arquivo;

            // Deletar antiga com Prepared Statement (Segurança)
            $stmt_old = $conn->prepare("SELECT imagem FROM servicos WHERE id = ? AND estabelecimento_id = ?");
            $stmt_old->bind_param("ii", $id_servico, $id_loja);
            $stmt_old->execute();
            $res = $stmt_old->get_result();
            
            if ($row = $res->fetch_assoc()) {
                if (!empty($row['imagem']) && strpos($row['imagem'], 'default') === false) {
                    $caminho_antigo = $diretorio_fisico . $row['imagem'];
                    if (file_exists($caminho_antigo)) @unlink($caminho_antigo);
                }
            }
            $stmt_old->close();
        }
    }
}

try {
    if ($caminho_imagem) {
        $query = "UPDATE servicos SET nome = ?, preco = ?, duracao = ?, imagem = ? 
                  WHERE id = ? AND estabelecimento_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sdisii", $nome_novo, $preco, $duracao, $caminho_imagem, $id_servico, $id_loja);
    } else {
        $query = "UPDATE servicos SET nome = ?, preco = ?, duracao = ? 
                  WHERE id = ? AND estabelecimento_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sdiii", $nome_novo, $preco, $duracao, $id_servico, $id_loja);
    }

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => "Serviço atualizado!", 
            'nova_imagem' => $caminho_imagem // O JS usará isso para dar refresh na tela
        ]);
    } else {
        throw new Exception($stmt->error);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
}

$conn->close();