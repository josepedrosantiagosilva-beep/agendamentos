<?php
header('Content-Type: application/json');
require_once 'db.php'; 

// 1. Verificação de Autenticação (Sessão Admin)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(["success" => false, "message" => "Acesso negado."]);
    exit;
}

$id_loja = TENANT_ID;
$nome = trim($_POST['nome'] ?? '');

if (empty($nome)) {
    echo json_encode(["success" => false, "message" => "O nome é obrigatório."]);
    exit;
}

// 2. Gerenciamento de Upload da Logo
$logoPath = $_POST['logo_atual'] ?? ''; // Valor padrão vindo do banco

if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {
    $permitidos = ['jpg', 'jpeg', 'png', 'webp'];
    $extensao = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));

    if (!in_array($extensao, $permitidos)) {
        echo json_encode(["success" => false, "message" => "Formato de imagem inválido."]);
        exit;
    }

    $novoNome = "logo_{$id_loja}_" . time() . "." . $extensao;
    $diretorio = 'uploads/';
    
    if (!is_dir($diretorio)) mkdir($diretorio, 0755, true);

    $destino = $diretorio . $novoNome;

    if (move_uploaded_file($_FILES['logo']['tmp_name'], $destino)) {
        // Se subiu uma nova, podemos remover a antiga para economizar espaço (opcional)
        if (!empty($logoPath) && file_exists($logoPath)) {
            // unlink($logoPath); 
        }
        $logoPath = $destino;
    } else {
        echo json_encode(["success" => false, "message" => "Erro ao salvar a imagem."]);
        exit;
    }
}

try {
    // 3. Atualização Segura (Somente para o ID da loja logada)
    // Trocamos 'id = 1' pelo TENANT_ID
    $stmt = $conn->prepare("UPDATE estabelecimentos SET nome = ?, logo = ? WHERE id = ?");
    $stmt->bind_param("ssi", $nome, $logoPath, $id_loja);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true, 
            "message" => "Dados atualizados com sucesso!",
            "logo_url" => $logoPath
        ]);
    } else {
        throw new Exception($stmt->error);
    }

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erro no banco: " . $e->getMessage()]);
}