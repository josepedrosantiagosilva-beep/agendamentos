<?php
ini_set('display_errors', 0);
header('Content-Type: application/json');
require_once 'db.php'; 

// 1. Verificação de Identificação (SaaS)
if (!defined('TENANT_ID') || TENANT_ID === null) {
    echo json_encode(["success" => false, "message" => "Acesso negado."]);
    exit;
}

$id_loja = TENANT_ID;
$response = ["success" => false, "message" => "Erro desconhecido"];

try {
    $nome = trim($_POST['nome'] ?? '');
    if (!$nome) throw new Exception("O nome da unidade é obrigatório.");

    // Cores (vêm via POST)
    $cores = [
        'bg'      => $_POST['cor_bg'] ?? '#000000',
        'card'    => $_POST['cor_card'] ?? '#1a1a1a',
        'btn_d'   => $_POST['cor_btn_dark'] ?? '#888888',
        'btn_o'   => $_POST['cor_btn_outline'] ?? '#888888',
        'primary' => $_POST['cor_primary'] ?? '#888888',
        'border'  => $_POST['cor_border'] ?? '#333333'
    ];

    // 2. Busca dados atuais do Tenant específico
    $stmt_busca = $conn->prepare("SELECT logo, banner_path FROM estabelecimentos WHERE id = ?");
    $stmt_busca->bind_param("i", $id_loja);
    $stmt_busca->execute();
    $dados_atuais = $stmt_busca->get_result()->fetch_assoc();
    
    $logoPathFinal = $dados_atuais['logo'] ?? '';
    $bannerPathFinal = $dados_atuais['banner_path'] ?? '';

    $diretorio_upload = '../uploads/'; 
    if (!is_dir($diretorio_upload)) mkdir($diretorio_upload, 0755, true);

    // 3. Processar NOVA LOGO
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) throw new Exception("Logo: formato inválido.");

        $novoNomeLogo = "logo_{$id_loja}_" . time() . "." . $ext;
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $diretorio_upload . $novoNomeLogo)) {
            // Remove antiga se existir
            if (!empty($dados_atuais['logo']) && file_exists('../' . $dados_atuais['logo'])) {
                @unlink('../' . $dados_atuais['logo']);
            }
            $logoPathFinal = 'uploads/' . $novoNomeLogo;
        }
    }

    // 4. Processar NOVO BANNER
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] === 0) {
        $extB = strtolower(pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION));
        if (!in_array($extB, ['jpg', 'jpeg', 'png', 'webp'])) throw new Exception("Banner: formato inválido.");

        $novoNomeBanner = "banner_{$id_loja}_" . time() . "." . $extB;
        if (move_uploaded_file($_FILES['banner']['tmp_name'], $diretorio_upload . $novoNomeBanner)) {
            if (!empty($dados_atuais['banner_path']) && file_exists('../' . $dados_atuais['banner_path'])) {
                @unlink('../' . $dados_atuais['banner_path']);
            }
            $bannerPathFinal = 'uploads/' . $novoNomeBanner;
        }
    }

    // 5. Atualizar Banco de Dados usando Prepared Statements
    $sql_update = "UPDATE estabelecimentos SET 
                   nome = ?, logo = ?, banner_path = ?,
                   cor_bg = ?, cor_card = ?, cor_btn_dark = ?, 
                   cor_btn_outline = ?, cor_primary = ?, cor_border = ?
                   WHERE id = ?";
    
    $stmt = $conn->prepare($sql_update);
    $stmt->bind_param("sssssssssi", 
        $nome, $logoPathFinal, $bannerPathFinal,
        $cores['bg'], $cores['card'], $cores['btn_d'], 
        $cores['btn_o'], $cores['primary'], $cores['border'],
        $id_loja
    );
    
    if ($stmt->execute()) {
        $response = [
            "success" => true,
            "logo" => $logoPathFinal,
            "banner" => $bannerPathFinal,
            "nome" => $nome,
            "message" => "Identidade visual e cores atualizadas!"
        ];
    } else {
        throw new Exception("Erro ao salvar configurações.");
    }

} catch (Exception $e) {
    $response["message"] = $e->getMessage();
}

echo json_encode($response);
mysqli_close($conn);