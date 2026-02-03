<?php
// admin.php - VERSÃO FINAL UNIFICADA
session_start();
require_once "API/db.php";

// 1. Verificação de Acesso
if (!isset($_SESSION['admin_id'])) {
    header("Location: cadastro.php");
    exit;
}

$id_loja = $_SESSION['admin_id'];

// 2. Busca os dados da Barbearia
$stmt = $conn->prepare("SELECT * FROM estabelecimentos WHERE id = ?");
$stmt->bind_param("i", $id_loja);
$stmt->execute();
$dados_atuais = $stmt->get_result()->fetch_assoc();

if (!$dados_atuais) {
    session_destroy();
    header("Location: cadastro.php?erro=unidade_nao_encontrada");
    exit;
}

// 3. Mapeia as cores
$cores = [
    'bg' => $dados_atuais['cor_bg'] ?: '#000000',
    'card' => $dados_atuais['cor_card'] ?: '#1a1a1a',
    'primary' => $dados_atuais['cor_primary'] ?: '#888888',
    'border' => $dados_atuais['cor_border'] ?: '#333333',
    'btn_dark' => $dados_atuais['cor_btn_dark'] ?: '#888888',
    'btn_outline' => $dados_atuais['cor_btn_outline'] ?: '#ffffff'
];

// Ajuste de imagens para evitar erros 404 e ERR_NAME_NOT_RESOLVED
$logo_atual = !empty($dados_atuais['logo_path']) ? $dados_atuais['logo_path'] : 'uploads/default-logo.png';
$banner_atual = !empty($dados_atuais['banner_path']) ? $dados_atuais['banner_path'] : 'https://placehold.co/1200x400/png';

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin - <?php echo htmlspecialchars($dados_atuais['nome']); ?></title>
    <div style="margin-bottom: 20px; text-align: right;">
        <a href="index.php?b=<?php echo $dados_atuais['slug']; ?>" target="_blank"
            style="background: var(--primary-color);margin: 10px; color: #fff; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: bold;">
            <i class="fa-solid fa-eye"></i> Visualizar Meu Site de Agendamento
        </a>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="admin-style.css">

    <style>
        :root {
            --primary-color:
                <?php echo $dados_atuais['cor_primary'] ?: '#16a34a'; ?>
            ;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        // Variáveis globais para os scripts JS
        window.CURRENT_ESTABELECIMENTO_ID = <?php echo $id_loja; ?>;
        window.CURRENT_SLUG = "<?php echo $dados_atuais['slug']; ?>";
    </script>
    <link rel="icon" href="data:;base64,iVBORw0KGgo=">
</head>

<body>
    <div class="admin-dashboard">

        <header class="stats-header">
            <div class="stat-box">
                <span>Saldo / Meta</span>
                <div class="chart-container-radial" style="position: relative; width: 100px; margin: 0 auto;">
                    <canvas id="graficoMetaRadial"></canvas>
                    <div id="texto-porcentagem-radial"
                        style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-size: 1.1rem; font-weight: bold;">
                        0%</div>
                </div>
                <div class="input-group mini-input" style="margin-top: 10px;">
                    <input type="number" id="input-meta-valor" placeholder="Meta R$">
                </div>
                <h2 id="saldo-estimado">R$ 0,00</h2>
            </div>

            <div class="stat-box">
                <i class="fa-solid fa-calendar-day icon-bg"></i>
                <span>Agendados Hoje</span>
                <h2 id="total-agendados">0</h2>
            </div>

            <div class="stat-box">
                <i class="fa-solid fa-scissors icon-bg"></i>
                <span>Total de Serviços</span>
                <h2 id="total-servicos">0</h2>
            </div>
        </header>

        <section class="admin-card">
            <h3><i class="fa-solid fa-pen-to-square"></i> Identidade da Barbearia</h3>
            <div class="grid-2-cols">
                <div class="input-group">
                    <label>Nome da Unidade</label>
                    <input type="text" id="edit-nome-barbearia"
                        value="<?php echo htmlspecialchars($dados_atuais['nome']); ?>">
                </div>

                <div class="input-group">
                    <label>Logo da Barbearia</label>
                    <div class="upload-wrapper">
                        <input type="file" id="logo-input" accept="image/*"
                            onchange="previewImage(this, 'preview-barbearia')">
                        <img id="preview-barbearia" src="<?php echo $logo_atual; ?>" alt="Preview Logo">
                    </div>
                </div>
            </div>

            <div class="input-group" style="margin-top: 20px;">
                <label>Banner Principal (Topo do Site)</label>
                <div class="upload-wrapper banner-upload">
                    <input type="file" id="banner-input" accept="image/*"
                        onchange="previewImage(this, 'preview-banner-admin')">
                    <img id="preview-banner-admin" src="<?php echo $banner_atual; ?>" alt="Preview Banner">
                </div>
            </div>

            <button class="btn-save" onclick="salvarIdentidade()" style="margin-top: 30px; width: 100%;">
                <i class="fa-solid fa-floppy-disk"></i> Atualizar Identidade
            </button>
        </section>

        <section class="admin-card">
            <h3><i class="fa-solid fa-chart-line"></i> Resumo Financeiro</h3>
            <div class="finance-summary">
                <div class="chart-main"><canvas id="graficoSemanalBarras"></canvas></div>
                <div class="summary-details">
                    <div class="summary-item"><span>Total Agendamentos:</span><strong
                            id="total-agendamentos-financeiro">0</strong></div>
                    <div class="summary-item"><span>Receita Estimada:</span><strong id="receita-estimada"
                            class="highlight-text">R$ 0,00</strong></div>
                </div>
            </div>
        </section>

        <section class="admin-card">
            <h3><i class="fa-solid fa-plus"></i> Gerenciar Serviços</h3>
            <div class="service-form-premium">
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <input type="text" id="new-service-name" placeholder="Nome do Serviço">
                    <input type="number" id="new-service-price" placeholder="Preço R$">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 15px; align-items: center;">
                    <input type="number" id="new-service-duration" placeholder="Duração (min)">
                    <div class="upload-wrapper-inline">
                        <label for="new-service-img" style="cursor:pointer; color: #10b981;">📸 Foto</label>
                        <input type="file" id="new-service-img" accept="image/*" style="display:none;"
                            onchange="previewImage(this, 'preview-novo-servico')">
                        <img id="preview-novo-servico" src=""
                            style="width: 40px; height: 40px; border-radius: 5px; display:none;">
                    </div>
                </div>
                <button onclick="adicionarNovoServico()" class="btn-add"
                    style="width: 100%; margin-top: 20px;">ADICIONAR SERVIÇO</button>
                <ul id="admin-services-list" class="list-preview" style="margin-top: 25px;"></ul>
            </div>
        </section>

        <section class="admin-card">
            <h3><i class="fa-solid fa-calendar-check"></i> Cortes Agendados</h3>
            <div class="table-container">
                <table id="agendamentos-table">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Telefone</th>
                            <th>Serviço</th>
                            <th>Data</th>
                            <th>Hora</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
                <button onclick="executarFaxina()" class="btn-faxina" style="margin-top: 15px;"><i
                        class="fa-solid fa-broom"></i> Limpar Histórico</button>
            </div>
        </section>

        <section class="admin-card agenda-manager">
            <div class="admin-tabs">
                <button onclick="mudarAba('fixa')" class="tab-btn active" id="btn-fixa">Grade Padrão</button>
                <button onclick="mudarAba('diaria')" class="tab-btn" id="btn-diaria">Ajuste por Data</button>
            </div>

            <div id="aba-fixa" class="tab-content">
                <div class="setup-row">
                    <input type="time" id="novo-horario-fixo">
                    <button onclick="adicionarHorarioFixo()" class="btn-add-modern">Adicionar</button>
                </div>
                <div id="grade-horarios-fixos" class="grid-horarios-visual"></div>
            </div>

            <div id="aba-diaria" class="tab-content" style="display: none;">
                <input type="date" id="data-excecao" onchange="carregarHorariosParaBloqueio()">
                <button onclick="alternarFechamentoDia()" class="btn-fechar-dia">Fechar Dia</button>
                <div id="grade-bloqueio-diario" class="grid-horarios-visual"></div>
            </div>
        </section>

    </div>

    <div id="modal-editar-servico" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <h3>Editar Serviço</h3>
            <input type="hidden" id="edit-service-id">
            <input type="text" id="edit-service-name" placeholder="Nome">
            <input type="number" id="edit-service-price" placeholder="Preço">
            <input type="number" id="edit-service-duration" placeholder="Duração">
            <div class="upload-wrapper">
                <input type="file" id="edit-service-img" onchange="previewImage(this, 'preview-edit-servico')">
                <img id="preview-edit-servico" src="" style="width: 60px; height: 60px;">
            </div>
            <div class="modal-buttons">
                <button onclick="fecharModal()">Cancelar</button>
                <button onclick="salvarEdicao()" class="btn-save">Salvar</button>
            </div>
        </div>
    </div>

    <script src="js/main.js"></script>
    <script src="js/services.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/admin.js"></script>
</body>

</html>