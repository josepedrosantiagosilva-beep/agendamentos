// ==========================================
// MAIN.JS - Orquestrador Único do Painel
// ==========================================

// Variáveis Globais para não dar conflito entre gráficos

window.dbServicos = [];
async function inicializarPainel() {
    console.log("🚀 Painel Admin Iniciado...");

    try {
        // 1. Carrega Serviços
        const res = await fetch('API/get_servicos.php');
        dbServicos = await res.json();

        // 2. Renderiza Tabelas e Gráfico de Meta (Rosca)
        if (typeof renderAdminServices === "function") renderAdminServices();
        if (typeof renderAdminAgendamentos === "function") renderAdminAgendamentos();

        // 3. Renderiza Gráfico de Barras Semanal
        if (typeof atualizarGraficoBarrasReal === "function") {
            atualizarGraficoBarrasReal();
        }

        // 4. Configura Previews de Imagem (Logo/Banner)
        if (typeof setupPreview === "function") {
            setupPreview('logo-input', 'preview-barbearia');
            setupPreview('banner-input', 'preview-banner-admin');
        }

    } catch (err) {
        console.error("❌ Erro ao carregar dados do painel:", err);
    }
}

// Executa quando a página carrega
window.addEventListener('DOMContentLoaded', () => {
    inicializarPainel();

    // Configuração do Input de Meta
    const inputMeta = document.getElementById('input-meta-valor');
    if (inputMeta) {
        inputMeta.value = localStorage.getItem('metaBarbearia') || "1000";
        inputMeta.addEventListener('input', (e) => {
            localStorage.setItem('metaBarbearia', e.target.value);
            if (typeof renderAdminAgendamentos === "function") renderAdminAgendamentos();
        });
    }
});

// Atualização Automática a cada 60 segundos
setInterval(() => {
    if (typeof renderAdminAgendamentos === "function") renderAdminAgendamentos();
    if (typeof atualizarGraficoBarrasReal === "function") atualizarGraficoBarrasReal();
}, 60000);

// --- Funções de Suporte para os Botões da Tabela ---

function alterarStatus(id, novoStatus) {
    fetch('API/alterar_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}&status=${novoStatus}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            if (typeof renderAdminAgendamentos === "function") renderAdminAgendamentos();
            if (typeof atualizarGraficoBarrasReal === "function") atualizarGraficoBarrasReal();
        }
    })
    .catch(err => console.error("Erro ao alterar status:", err));
}

function cancelarAgendamento(id) {
    if (!confirm("Deseja realmente cancelar este agendamento?")) return;

    fetch(`API/cancelar_agendamento.php?id=${id}`)
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            if (typeof renderAdminAgendamentos === "function") renderAdminAgendamentos();
            if (typeof atualizarGraficoBarrasReal === "function") atualizarGraficoBarrasReal();
        }
    })
    .catch(err => console.error("Erro ao cancelar:", err));
}