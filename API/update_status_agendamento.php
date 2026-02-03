<?php
header('Content-Type: application/json');
require_once 'db.php';

// 1. Verificação de Identificação (Sessão Admin)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(['success' => false, 'message' => 'Acesso negado.']);
    exit;
}

$id_loja = TENANT_ID;
$id_agendamento = isset($_POST['id']) ? intval($_POST['id']) : 0;
$novo_status = isset($_POST['status']) ? $_POST['status'] : '';

// Lista de status permitidos para evitar dados inválidos
$status_validos = ['pendente', 'confirmado', 'concluido', 'cancelado'];

if ($id_agendamento > 0 && in_array($novo_status, $status_validos)) {
    try {
        // 2. Atualização Protegida
        // Só atualiza se o agendamento pertencer ao estabelecimento logado
        $stmt = $conn->prepare("UPDATE agendamentos SET status = ? WHERE id = ? AND estabelecimento_id = ?");
        $stmt->bind_param("sii", $novo_status, $id_agendamento, $id_loja);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            
            // 3. Busca Dados para Notificação (WhatsApp/JS)
            // Vinculamos com servicos e estabelecimentos para ter informações completas
            $sql = "SELECT a.nome_cliente, a.telefone_cliente, a.data, a.hora, 
                           s.nome as nome_do_servico, e.nome as nome_estabelecimento
                    FROM agendamentos a 
                    LEFT JOIN servicos s ON a.servico_id = s.id 
                    INNER JOIN estabelecimentos e ON a.estabelecimento_id = e.id
                    WHERE a.id = ? AND a.estabelecimento_id = ?";
            
            $stmt_info = $conn->prepare($sql);
            $stmt_info->bind_param("ii", $id_agendamento, $id_loja);
            $stmt_info->execute();
            $agendamento = $stmt_info->get_result()->fetch_assoc();

            echo json_encode([
                'success' => true,
                'message' => 'Status atualizado para ' . $novo_status,
                'agendamento' => $agendamento 
            ]);
            
            $stmt_info->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Agendamento não encontrado ou sem permissão.']);
        }
        $stmt->close();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro técnico: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos.']);
}

$conn->close();
?>