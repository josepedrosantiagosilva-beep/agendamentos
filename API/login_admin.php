<?php
session_start();
require_once 'db.php'; // Certifique-se que o db.php está na mesma pasta API

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';

    if (empty($email) || empty($senha)) {
        echo json_encode(['success' => false, 'message' => 'Preencha todos os campos.']);
        exit;
    }

    // 1. Busca o usuário pelo e-mail
    $stmt = $conn->prepare("SELECT id, senha FROM estabelecimentos WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // 2. Verifica se o usuário existe e se a senha bate
    // Nota: Se você usou password_hash no cadastro, use password_verify aqui.
    // Se usou texto puro (não recomendado), use: if ($user && $senha === $user['senha'])
    if ($user && password_verify($senha, $user['senha'])) {
        
        // 3. CRÍTICO: Define as variáveis de sessão que o admin.php procura
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['logado'] = true;

        echo json_encode([
            'success' => true, 
            'message' => 'Login realizado com sucesso!',
            'redirect' => 'admin.php'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'E-mail ou senha incorretos.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método não permitido.']);
}