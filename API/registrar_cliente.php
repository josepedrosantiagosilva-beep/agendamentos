<?php
ob_start();
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'db.php'; 

if (session_status() === PHP_SESSION_NONE) session_start();

try {
    $nome     = trim($_POST['nome'] ?? '');
    $telefone = preg_replace('/\D/', '', $_POST['telefone'] ?? '');
    $slug     = $_POST['slug'] ?? '';

    if (empty($nome) || strlen($telefone) < 10 || empty($slug)) {
        throw new Exception("Dados incompletos ou telefone inválido.");
    }

    // 1. Buscar Loja
    $stmt_loja = $conn->prepare("SELECT id FROM estabelecimentos WHERE slug = ?");
    $stmt_loja->bind_param("s", $slug);
    $stmt_loja->execute();
    $loja = $stmt_loja->get_result()->fetch_assoc();

    if (!$loja) throw new Exception("Estabelecimento não encontrado.");
    $id_loja = $loja['id'];

    // 2. Onde o erro acontecia (Linha 38)
    // Verifique se os nomes das colunas na tabela 'clientes' estão corretos:
    $sql_ins = "INSERT INTO clientes (nome, telefone, estabelecimento_id) VALUES (?, ?, ?)";
    $stmt_ins = $conn->prepare($sql_ins);

    // Se o prepare falhar, capturamos o erro do MySQL aqui:
    if (!$stmt_ins) {
        throw new Exception("Erro no SQL: " . $conn->error);
    }

    $stmt_ins->bind_param("ssi", $nome, $telefone, $id_loja);
    
    if ($stmt_ins->execute()) {
        $_SESSION['cliente_nome'] = $nome;
        $_SESSION['cliente_telefone'] = $telefone;
        $_SESSION['tenant_auth'] = $id_loja;

        ob_clean();
        echo json_encode(["success" => true, "message" => "Cadastro realizado!"]);
    } else {
        throw new Exception("Erro ao salvar: " . $stmt_ins->error);
    }

} catch (Exception $e) {
    ob_clean();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}