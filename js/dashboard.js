// 1. Variáveis Globais para instâncias do Chart.js
window.instanceRadial = window.instanceRadial || null;
window.instanceBarras = window.instanceBarras || null;
/**
 * INICIALIZAÇÃO
 */
document.addEventListener('DOMContentLoaded', () => {
    console.log("🚀 Dashboard iniciado...");
    
    // Configura Meta Inicial
    const metaInput = document.getElementById('input-meta-valor');
    const metaSalva = localStorage.getItem('meta_financeira');
    if (metaInput && metaSalva) {
        metaInput.value = metaSalva;
    }

    // Carregamento de dados
    carregarAgendamentos();
    atualizarGraficoBarrasReal();
    
    // Ouvinte para mudança de meta
    if (metaInput) {
        metaInput.addEventListener('input', () => {
            localStorage.setItem('meta_financeira', metaInput.value);
            recalcularRadialComDadosAtuais();
        });
    }
});

/**
 * CARREGAMENTO DA TABELA E CARDS SUPERIORES
 */
function carregarAgendamentos() {
    fetch('API/get_agendamentos.php?t=' + Date.now())
        .then(res => res.json())
        .then(data => {
            const tbody = document.querySelector('#agendamentos-table tbody');
            const totalAgendadosHojeElem = document.getElementById('total-agendados');
            const totalGeralElem = document.getElementById('total-agendamentos-financeiro');
            
            let saldoTotal = 0;
            let contadorHoje = 0;
            const hoje = new Date().toISOString().split('T')[0];

            if (tbody) tbody.innerHTML = '';

            if (!data || data.length === 0) {
                if (tbody) tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Nenhum agendamento.</td></tr>';
                atualizarCardsFinanceiros(0, 0, 0);
                return;
            }

            const rows = data.map(a => {
                // Contagem para o card "Hoje"
                if (a.data === hoje) contadorHoje++;

                // Soma financeira
                const valor = parseFloat(a.valor_servico || a.valor || a.preco || 0);
                saldoTotal += valor;

                const dataBr = a.data.split('-').reverse().join('/');
                const servicoNome = a.nome_do_servico || "Serviço";

                return `
                    <tr>
                        <td>${a.nome_cliente}</td>
                        <td>
                            <a href="https://wa.me/55${a.telefone_cliente.replace(/\D/g, '')}" target="_blank" style="color:#2ecc71; text-decoration:none; font-weight:600;">
                                <i class="fa-brands fa-whatsapp"></i> ${a.telefone_cliente}
                            </a>
                        </td>
                        <td><span class="badge-servico">${servicoNome}</span></td>
                        <td>${dataBr}</td>
                        <td style="color:#b57ae6; font-weight:700;">${a.hora}</td>
                        <td>
                            <div class="acoes-buttons">
                                <button onclick="alterarStatus('${a.id}', 'concluido')" class="btn-acao-check" title="Concluir">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                                <button onclick="deletarAgendamento('${a.id}')" class="btn-acao-cancelar" title="Excluir">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </td>
                    </tr>`;
            }).join('');

            if (tbody) tbody.innerHTML = rows;
            atualizarCardsFinanceiros(contadorHoje, data.length, saldoTotal);
        })
        .catch(err => console.error("❌ Erro ao carregar agendamentos:", err));
}

/**
 * ATUALIZAÇÃO DOS TEXTOS E GRÁFICO RADIAL
 */
function atualizarCardsFinanceiros(hoje, total, saldo) {
    // Atualiza números simples
    document.getElementById('total-agendados').innerText = hoje;
    document.getElementById('total-agendamentos-financeiro').innerText = total;

    // Atualiza valores em R$
    const formatoMoeda = saldo.toLocaleString('pt-br', { style: 'currency', currency: 'BRL' });
    document.getElementById('receita-estimada').innerText = formatoMoeda;
    document.getElementById('saldo-estimado').innerText = formatoMoeda;

    // Atualiza o Gráfico de Meta (Radial)
    const meta = parseFloat(document.getElementById('input-meta-valor').value) || 1000;
    renderizarRadial(saldo, meta);
}

/**
 * GRÁFICOS (CHART.JS)
 */
function renderizarRadial(atual, meta) {
    const ctx = document.getElementById('graficoMetaRadial').getContext('2d');
    
    const porcentagemReal = meta > 0 ? (atual / meta) * 100 : 0;
    const porcentagemFormatada = porcentagemReal.toFixed(0);
    
    const labelPorcentagem = document.getElementById('texto-porcentagem-radial');
    if (labelPorcentagem) labelPorcentagem.innerText = `${porcentagemFormatada}%`;

    // ALTERAÇÃO AQUI: Usa window. para garantir escopo global
    if (window.instanceRadial) {
        window.instanceRadial.destroy();
    }

    const dadosGrafico = atual >= meta ? [100, 0] : [atual, meta - atual];

    window.instanceRadial = new Chart(ctx, {
        type: 'doughnut',
        data: {
            datasets: [{
                data: dadosGrafico,
                backgroundColor: ['#2ecc71', '#2d2d2d'],
                borderWidth: 0
            }]
        },
        options: {
            cutout: '80%',
            responsive: true,
            plugins: { legend: { display: false }, tooltip: { enabled: false } }
        }
    });
}

function atualizarGraficoBarrasReal() {
    const canvasBarras = document.getElementById('graficoSemanalBarras');
    if (!canvasBarras) return;

    fetch(`API/get_estatisticas_semanais.php?t=${Date.now()}`)
        .then(res => res.json())
        .then(dados => {
            const ctx = canvasBarras.getContext('2d');
            
            // ALTERAÇÃO AQUI: Usa window. para não conflitar com outros scripts
            if (window.instanceBarras) {
                window.instanceBarras.destroy();
            }

            let valores = Array.isArray(dados) ? dados : Object.values(dados);
            valores = valores.map(v => Number(v) || 0);

            window.instanceBarras = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'],
                    datasets: [{
                        label: 'Receita R$',
                        data: valores,
                        backgroundColor: '#2ecc71',
                        borderRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, ticks: { color: '#888' } },
                        x: { ticks: { color: '#888' } }
                    },
                    plugins: { legend: { display: false } }
                }
            });
        })
        .catch(err => console.error("Erro ao carregar barras:", err));
}
/**
 * AÇÕES DA TABELA (BOTÕES)
 */
window.alterarStatus = function(id, status) {
    const fd = new FormData();
    fd.append('id', id);
    fd.append('status', status);

    fetch('API/update_status_agendamento.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                carregarAgendamentos(); // Recarrega tudo para atualizar gráficos
                atualizarGraficoBarrasReal();
            }
        });
};

window.deletarAgendamento = function(id) {
    if (!confirm("Deseja realmente excluir este agendamento?")) return;

    const fd = new FormData();
    fd.append('id', id);

    fetch('API/remover_agendamento.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                carregarAgendamentos();
                atualizarGraficoBarrasReal();
            }
        });
};

// Auxiliar para recalcular o radial sem nova requisição
function recalcularRadialComDadosAtuais() {
    // Tenta pegar o saldo-estimado, se não existir, pega o receita-estimada
    const elemento = document.getElementById('saldo-estimado') || document.getElementById('receita-estimada');
    const textoSaldo = elemento ? elemento.innerText : "0";
    
    const saldoNum = parseFloat(textoSaldo.replace(/[^\d,]/g, '').replace(',', '.')) || 0;
    const metaNum = parseFloat(document.getElementById('input-meta-valor').value) || 0;
    renderizarRadial(saldoNum, metaNum);
}