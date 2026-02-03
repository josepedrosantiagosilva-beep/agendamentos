<?php
// 1. Configurações do Banco
$host = "localhost";
$db   = "barbearia";
$user = "root"; 
$pass = "Pedro@12345"; 

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    header('Content-Type: application/json');
    die(json_encode(["success" => false, "message" => "Erro de conexão com o banco."]));
}

mysqli_set_charset($conn, "utf8mb4");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$id_loja = null;
$config = null;
$hoje = date('Y-m-d');

// --- LÓGICA DE IDENTIFICAÇÃO ---
$slug = $_GET['b'] ?? null;
$session_id = $_SESSION['admin_id'] ?? null; 

if ($session_id) {
    // Se há sessão, priorizamos o Admin
    $stmt = mysqli_prepare($conn, "SELECT * FROM estabelecimentos WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $session_id);
} elseif ($slug) {
    // Se não há sessão, mas há slug, é o cliente final
    $stmt = mysqli_prepare($conn, "SELECT * FROM estabelecimentos WHERE slug = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $slug);
} else {
    $stmt = null;
}

if ($stmt) {
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $config = mysqli_fetch_assoc($res);
    
    if ($config) {
        $id_loja = $config['id'];
        
        // Validação de expiração
        // IMPORTANTE: Verifique se o nome da coluna no seu banco é exatamente 'status_pagamento'
        $status = $config['status_pagamento'] ?? 'ativo';
        $expira = $config['data_expiracao'] ?? null;

        if ($status === 'suspenso' || ($expira && $expira < $hoje)) {
            if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
                die(json_encode(["success" => false, "message" => "Assinatura expirada."]));
            } else {
                // Evite o die aqui se estiver no admin, ou crie uma tela de suspensão
                // die("<h1 style='text-align:center;'>Acesso Suspenso</h1>");
            }
        }
    }
}

// Define o ID global. Se for NULL, as APIs saberão que não há loja selecionada.
if (!defined('TENANT_ID')) {
    define('TENANT_ID', $id_loja);
}