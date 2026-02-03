<?php
session_start(); // OBRIGATÓRIO: Sem isso o PHP não lê o login
require_once "db.php";
header('Content-Type: application/json');

// 1. Verificação de Autenticação via Sessão
// Ajustado para bater com o admin_id que você definiu no login/cadastro
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Sessão expirada ou não autorizado"]);
    exit;
}

$id_loja = $_SESSION['admin_id'];

// 2. SQL com Filtro de Segurança
$sql = "SELECT a.*, s.nome AS nome_do_servico, s.preco,
        CASE 
            WHEN a.status = 'cancelado' THEN 'cancelado'
            WHEN a.status = 'remarcado' THEN 'remarcado'
            WHEN CONCAT(a.data, ' ', a.hora) <= NOW() THEN 'concluido'
            ELSE a.status 
        END AS status_real
        FROM agendamentos a 
        LEFT JOIN servicos s ON a.servico_id = s.id 
        WHERE a.estabelecimento_id = ? 
        ORDER BY a.data ASC, a.hora ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_loja);
$stmt->execute();
$result = $stmt->get_result();

$agendamentos = [];

while($row = $result->fetch_assoc()) {
    $row['preco'] = (float)($row['preco'] ?? 0);
    $row['id'] = (int)$row['id'];
    $agendamentos[] = $row;
}

// 3. Retorno do JSON
echo json_encode($agendamentos);