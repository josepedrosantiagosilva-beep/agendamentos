<?php
/**
 * API de Salvamento de Agendamentos - Black Emerald Edition
 */

// 1. Configurações de Erro para Debug
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); 
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

try {
    // 2. Importação do Banco (Mesma pasta API)
    if (!file_exists('db.php')) {
        throw new Exception("Arquivo db.php nao encontrado na pasta API.");
    }
    require_once 'db.php'; 

    if (!isset($conn)) {
        throw new Exception("Variavel de conexao \$conn nao definida.");
    }

    // 3. Captura dos Dados
    $id_loja     = isset($_POST['estabelecimento_id']) ? intval($_POST['estabelecimento_id']) : null;
    $servico_id  = isset($_POST['servico_id']) ? intval($_POST['servico_id']) : 0;
    $nome        = filter_var(trim($_POST['nome_cliente'] ?? ''), FILTER_SANITIZE_SPECIAL_CHARS);
    $telefone    = preg_replace('/\D/', '', $_POST['telefone_cliente'] ?? '');
    $data        = $_POST['data'] ?? '';
    $hora        = $_POST['hora'] ?? '';

    // 4. Validação
    if (!$id_loja || !$servico_id || empty($nome) || empty($data) || empty($hora)) {
        echo json_encode(['success' => false, 'message' => 'Dados incompletos enviados ao servidor.']);
        exit;
    }

    // 5. Gestão de Cliente (Removida busca por 'id' para evitar erro)
    // Buscamos apenas o telefone para ver se o cliente já existe
    $stmt_check = $conn->prepare("SELECT telefone FROM clientes WHERE telefone = ? AND estabelecimento_id = ? LIMIT 1");
    $stmt_check->bind_param("si", $telefone, $id_loja);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();

    if ($res_check->num_rows == 0) {
        $stmt_cad = $conn->prepare("INSERT INTO clientes (nome, telefone, estabelecimento_id) VALUES (?, ?, ?)");
        $stmt_cad->bind_param("ssi", $nome, $telefone, $id_loja);
        $stmt_cad->execute();
    }

    // 6. Verificação de Conflito (Removida busca por 'id')
    $stmt_conf = $conn->prepare("SELECT data FROM agendamentos WHERE data = ? AND hora = ? AND estabelecimento_id = ? AND status != 'cancelado' LIMIT 1");
    $stmt_conf->bind_param("ssi", $data, $hora, $id_loja);
    $stmt_conf->execute();
    
    if ($stmt_conf->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Este horário já foi ocupado. Escolha outro.']);
        exit;
    }

    // 7. Inserção do Agendamento
    $status_inicial = 'pendente';
    $stmt_ins = $conn->prepare("INSERT INTO agendamentos (estabelecimento_id, nome_cliente, telefone_cliente, servico_id, data, hora, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    $stmt_ins->bind_param("ississs", $id_loja, $nome, $telefone, $servico_id, $data, $hora, $status_inicial);

    if ($stmt_ins->execute()) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['cliente_nome'] = $nome;
        $_SESSION['cliente_telefone'] = $telefone;

        echo json_encode([
            'success' => true, 
            'message' => 'Agendamento confirmado!',
            'protocolo' => date('Ymd') . rand(10, 99) // Protocolo gerado sem depender de coluna ID
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Erro de Banco: ' . $e->getMessage()
    ]);
} finally {
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
}