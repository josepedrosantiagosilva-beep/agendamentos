<?php
header('Content-Type: application/json');
require_once 'db.php';

// 1. Verificação de Identificação (SaaS)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(["success" => false, "message" => "Estabelecimento não identificado."]);
    exit;
}

$id_loja = TENANT_ID;
$data = $_GET['data'] ?? '';
$bloqueados = [];

if (!empty($data)) {
    try {
        // 2. SQL com trava de segurança (estabelecimento_id)
        // Filtramos para que os bloqueios de um dono não afetem os outros
        $sql = "SELECT DATE_FORMAT(hora_bloqueio, '%H:%i') as hora 
                FROM horarios_bloqueados 
                WHERE data_bloqueio = ? AND estabelecimento_id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $data, $id_loja);
        $stmt->execute();
        $result = $stmt->get_result();

        while($row = $result->fetch_assoc()) {
            $bloqueados[] = $row['hora'];
        }

    } catch (Exception $e) {
        // Em caso de erro, retornamos um array vazio para não travar o front-end
        $bloqueados = [];
    }
}

// 3. Retorno do JSON (Ex: ["09:00", "13:30"])
echo json_encode($bloqueados);