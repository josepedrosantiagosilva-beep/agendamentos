<?php
session_start();
require_once "db.php";

// 1. Bloqueio de Segurança
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Sessão expirada. Faça login novamente.']);
    exit;
}

$id_loja = $_SESSION['admin_id'];

// 2. Recebimento dos dados
// Usamos o operador ?? para garantir que não dê erro se algum campo vier vazio
$nome   = $_POST['nome'] ?? '';
$bg     = $_POST['cor_bg'] ?? '#000000';
$card   = $_POST['cor_card'] ?? '#1a1a1a';
$prim   = $_POST['cor_primary'] ?? '#888888';
$bord   = $_POST['cor_border'] ?? '#333333';
$btn_d  = $_POST['cor_btn_dark'] ?? '#888888';
$btn_o  = $_POST['cor_btn_outline'] ?? '#ffffff';

// 3. Processamento de Imagens (Uploads)
$logo_path = null;
$banner_path = null;
$upload_dir = "../uploads/";

if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Lógica para Logo
if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {
    $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
    $nome_logo = "logo_" . $id_loja . "_" . time() . "." . $ext;
    if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_dir . $nome_logo)) {
        $logo_path = "uploads/" . $nome_logo;
    }
}

// Lógica para Banner
if (isset($_FILES['banner']) && $_FILES['banner']['error'] === 0) {
    $ext = pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION);
    $nome_banner = "banner_" . $id_loja . "_" . time() . "." . $ext;
    if (move_uploaded_file($_FILES['banner']['tmp_name'], $upload_dir . $nome_banner)) {
        $banner_path = "uploads/" . $nome_banner;
    }
}

// 4. Atualização no Banco de Dados
$sql = "UPDATE estabelecimentos SET 
        nome = ?, cor_bg = ?, cor_card = ?, cor_primary = ?, 
        cor_border = ?, cor_btn_dark = ?, cor_btn_outline = ?";

$params = [$nome, $bg, $card, $prim, $bord, $btn_d, $btn_o];
$types = "sssssss";

if ($logo_path) {
    $sql .= ", logo_path = ?";
    $params[] = $logo_path;
    $types .= "s";
}

if ($banner_path) {
    $sql .= ", banner_path = ?";
    $params[] = $banner_path;
    $types .= "s";
}

$sql .= " WHERE id = ?";
$params[] = $id_loja;
$types .= "i";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);

header('Content-Type: application/json');
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Configurações salvas!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao atualizar banco.']);
}