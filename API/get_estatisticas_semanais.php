<?php
session_start();
require_once "db.php";
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Não autorizado"]);
    exit;
}

$id_loja = $_SESSION['admin_id'];

// SQL para buscar total por dia da semana atual
$sql = "SELECT DAYOFWEEK(data) as dia, SUM(s.preco) as total 
        FROM agendamentos a 
        JOIN servicos s ON a.servico_id = s.id 
        WHERE a.estabelecimento_id = ? AND a.data >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY dia";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_loja);
$stmt->execute();
$res = $stmt->get_result();

$stats = array_fill(1, 7, 0); // Inicializa os 7 dias com zero
while($row = $res->fetch_assoc()) {
    $stats[$row['dia']] = (float)$row['total'];
}

echo json_encode(array_values($stats));