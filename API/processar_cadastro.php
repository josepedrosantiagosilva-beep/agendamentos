<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $_POST['nome'] ?? '';
    $email = $_POST['email'] ?? '';
    $senhaRaw = $_POST['senha'] ?? '';
    $plano = $_POST['plano'] ?? 'trial';

    // Gerar Slug automático
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $nome)));
    
    // Hash da Senha para segurança
    $senhaHash = password_hash($senhaRaw, PASSWORD_DEFAULT);

    // Data de expiração (ajustado para a coluna data_expiracao do seu print)
    $expiracao = date('Y-m-d H:i:s', strtotime("+7 days"));

    // SQL mapeado para as colunas exatas do seu MySQL Workbench
    $sql = "INSERT INTO estabelecimentos 
            (nome, email, senha, slug, plano, data_expiracao, status, cor_primary, cor_bg, cor_card, cor_border, cor_btn_dark, cor_btn_outline) 
            VALUES (?, ?, ?, ?, ?, ?, 'ativo', '#888888', '#000000', '#1a1a1a', '#333333', '#888888', '#ffffff')";

    try {
        $stmt = $conn->prepare($sql);
        // "ssssss" indica 6 strings
        $stmt->bind_param("ssssss", $nome, $email, $senhaHash, $slug, $plano, $expiracao);

        if ($stmt->execute()) {
            $_SESSION['admin_id'] = $conn->insert_id;
            echo json_encode(['success' => true, 'redirect' => 'admin.php']);
        } else {
            echo json_encode(['success' => false, 'message' => "Erro no banco: " . $stmt->error]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => "Erro fatal: " . $e->getMessage()]);
    }
}