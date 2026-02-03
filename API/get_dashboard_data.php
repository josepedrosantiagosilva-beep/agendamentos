<?php
header('Content-Type: application/json');
require_once 'db.php';

// 1. Verificação de Autenticação SaaS
if (!defined('TENANT_ID') || TENANT_ID === null) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Sessão expirada."]);
    exit;
}

$id_loja = TENANT_ID;

try {
    // 2. Consulta Financeira (Filtro por Estabelecimento e Mês Atual)
    $sql_financeiro = "SELECT 
        COALESCE(SUM(CASE WHEN DATE(a.data) = CURDATE() THEN s.preco ELSE 0 END), 0) as faturamento_hoje,
        COALESCE(SUM(CASE WHEN MONTH(a.data) = MONTH(CURDATE()) AND YEAR(a.data) = YEAR(CURDATE()) THEN s.preco ELSE 0 END), 0) as faturamento_mes,
        COUNT(a.id) as total_agendamentos
        FROM agendamentos a
        JOIN servicos s ON a.servico_id = s.id
        WHERE a.estabelecimento_id = ? AND a.status = 'concluido'";

    $stmt = $conn->prepare($sql_financeiro);
    $stmt->bind_param("i", $id_loja);
    $stmt->execute();
    $dados_fin = $stmt->get_result()->fetch_assoc();

    // 3. Consulta para o Gráfico (Últimos 7 dias)
    $dias = [];
    $valores = [];
    
    $sql_grafico = "SELECT DATE(a.data) as dia, SUM(s.preco) as total 
                    FROM agendamentos a 
                    JOIN servicos s ON a.servico_id = s.id 
                    WHERE a.estabelecimento_id = ? AND a.status = 'concluido'
                    AND a.data >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                    GROUP BY DATE(a.data) ORDER BY DATE(a.data) ASC";
    
    $stmt_g = $conn->prepare($sql_grafico);
    $stmt_g->bind_param("i", $id_loja);
    $stmt_g->execute();
    $res_g = $stmt_g->get_result();

    while($row = $res_g->fetch_assoc()) {
        $dias[] = date('d/m', strtotime($row['dia']));
        $valores[] = (float)$row['total'];
    }

    // 4. Resposta JSON
    echo json_encode([
        "success" => true,
        "hoje" => (float)$dados_fin['faturamento_hoje'],
        "total_mes" => (float)$dados_fin['faturamento_mes'],
        "total_agendamentos" => (int)$dados_fin['total_agendamentos'],
        "grafico" => [
            "labels" => $dias,
            "data" => $valores
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}