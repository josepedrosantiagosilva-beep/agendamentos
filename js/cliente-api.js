/**
 * API DO CLIENTE - BARBEARIA NK
 * Gerencia chamadas de dados e Agendamentos
 */
const urlParams = new URLSearchParams(window.location.search);
const slugBarbearia = urlParams.get('b');

if (!slugBarbearia) {
    console.warn("Nenhuma barbearia identificada na URL.");
}
window.servicoSelecionadoId = null;

// 1. CARREGA IDENTIDADE
function carregarIdentidade() {
    const params = new URLSearchParams(window.location.search);
    const slug = params.get('b');

    if (!slug) {
        console.error("Nenhuma barbearia na URL.");
        return;
    }

    fetch(`API/get_configuracoes.php?b=${slug}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // ESSENCIAL: Salva o ID da loja para usar no agendamento depois
                if (data.id) {
                    window.CURRENT_ESTABELECIMENTO_ID = data.id;
                }

                const nomeEl = document.getElementById('nome-barbearia');
                const logoEl = document.getElementById('logo-barbearia');
                const placeholder = document.getElementById('logo-placeholder');

                if (data.nome && nomeEl) nomeEl.innerText = data.nome.toUpperCase();
                
                if (data.logo && logoEl) {
                    logoEl.src = data.logo + '?t=' + Date.now();
                    logoEl.style.display = 'block';
                    if (placeholder) placeholder.style.display = 'none';
                }

                if (data.cores) aplicarCores(data.cores);

                // Avisa que a loja está pronta para carregar os serviços
                document.dispatchEvent(new Event('lojaPronta'));
            }
        })
        .catch(err => {
            console.error("Erro ao carregar identidade:", err);
            document.body.classList.add('colors-loaded');
        });
}
// 2. CARREGA SERVIÇOS (Versão Final sem caracteres quebrados)
// 2. CARREGA SERVIÇOS (Versão Black Emerald Compatível)
/**
 * 2. CARREGA SERVIÇOS (Versão Black Emerald v6.0)
 * Renderiza os serviços com suporte a ID Global ou Slug da URL
 */
async function carregarServicos() {
    const box = document.getElementById('services-list');
    if (!box) return;

    const params = new URLSearchParams(window.location.search);
    const slug = params.get('b');
    const idLoja = window.CURRENT_ESTABELECIMENTO_ID;

    if (!idLoja && !slug) {
        box.innerHTML = '<p class="section-subtitle">Identificando unidade...</p>';
        return;
    }

    try {
        const query = idLoja ? `estabelecimento_id=${idLoja}` : `b=${slug}`;
        const response = await fetch(`API/get_servicos.php?${query}&t=${Date.now()}`);
        
        const lista = await response.json();
        box.innerHTML = '';

        if (!lista || lista.length === 0) {
            box.innerHTML = '<p class="section-subtitle">Nenhum serviço disponível no momento.</p>';
            return;
        }

        const baseUrl = window.location.origin + '/';

        lista.forEach(s => {
            const card = document.createElement('div');
            card.className = 'service-item';
            card.id = `servico-${s.id}`;

            // Define os caminhos das imagens
            const caminhoLimpo = s.imagem ? s.imagem.replace(/^\//, '') : '';
            const fotoUrl = caminhoLimpo ? baseUrl + caminhoLimpo : baseUrl + 'uploads/servicos/default-service.png';
            const defaultUrl = baseUrl + 'uploads/servicos/default-service.png';

            card.innerHTML = `
                <img src="${fotoUrl}" 
                     alt="${s.nome}" 
                     class="service-img"
                     onerror="this.onerror=null;this.src='${defaultUrl}'"
                     onclick="event.stopPropagation(); window.abrirZoom('${fotoUrl}')" 
                     style="display: block !important; width: 65px; height: 65px; object-fit: cover; flex-shrink: 0; cursor: zoom-in;">
                
                <div class="service-main-info">
                    <h4>${s.nome}</h4>
                    <span><i class="fa-solid fa-clock"></i> ${s.duracao} min</span>
                </div>
                <div class="service-price-info">
                    R$ ${parseFloat(s.preco).toFixed(2).replace('.', ',')}
                </div>
            `;

            card.onclick = () => {
                document.querySelectorAll('.service-item').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
                window.servicoSelecionadoId = s.id;
                console.log(`🎯 Selecionado: ${s.nome} (ID: ${s.id})`);
            };

            box.appendChild(card);
        });

    } catch (err) {
        console.error("❌ Erro ao carregar serviços:", err);
        box.innerHTML = '<p class="section-subtitle" style="color: #ff4d4d;">Erro de conexão com a unidade.</p>';
    }
}
// Garante que a função seja chamada assim que a página estiver pronta
document.addEventListener('DOMContentLoaded', () => {
    // Se a identidade demorar, chamamos manualmente após 1 segundo como garantia
    setTimeout(carregarServicos, 1000);
});

// Mantém o gatilho do evento para quando o sistema SaaS disparar a loja
document.addEventListener('lojaPronta', carregarServicos);
// 3. FUNÇÕES DE ZOOM (Fora de outras funções para funcionar globalmente)
window.abrirZoom = function(src) {
    const modal = document.getElementById('modal-zoom');
    const img = document.getElementById('img-ampliada');
    if(modal && img) {
        img.src = src;
        modal.style.display = 'flex'; // Isso ativa o alinhamento central do CSS
        document.body.style.overflow = 'hidden'; // Trava o scroll da página
    }
};

window.fecharZoom = function() {
    const modal = document.getElementById('modal-zoom');
    if(modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto'; // Devolve o scroll
    }
};
// 4. ENVIA AGENDAMENTO
/**
 * ENVIA O AGENDAMENTO PARA O BANCO
 * Esta função é chamada pelo botão 'btn-finalizar'
 */
async function enviarAgendamento() {
    // Captura os dados das variáveis globais
    const servicoId = window.servicoSelecionadoId;
    const estabelecimentoId = window.CURRENT_ESTABELECIMENTO_ID;
    const dataAg = window.diaSelecionado;
    const horaAg = window.horarioSelecionado;

    // Validação: Se algo for null/undefined, avisa o usuário
    if (!servicoId || !estabelecimentoId || !dataAg || !horaAg) {
        alert("⚠️ Por favor, selecione o serviço, o dia e o horário antes de confirmar.");
        console.warn("Dados faltantes:", { servicoId, estabelecimentoId, dataAg, horaAg });
        return;
    }

    const btn = document.getElementById('btn-finalizar');
    if (btn) { btn.disabled = true; btn.innerHTML = "Salvando..."; }

    const formData = new FormData();
    formData.append('estabelecimento_id', estabelecimentoId);
    formData.append('servico_id', servicoId);
    formData.append('data', dataAg);
    formData.append('hora', horaAg);
    formData.append('nome_cliente', localStorage.getItem('cliente_nome') || 'Cliente');
    formData.append('telefone_cliente', localStorage.getItem('cliente_telefone') || '');

    try {
        const response = await fetch('API/salvar_agendamento.php', {
            method: 'POST',
            body: formData
        });

        const resultado = await response.json();

        if (resultado.success) {
            alert("✅ Agendamento realizado com sucesso!");
            location.reload();
        } else {
            alert("❌ Erro: " + resultado.message);
        }
    } catch (error) {
        console.error("Erro crítico:", error);
        alert("⚠️ Erro de conexão com o servidor.");
    } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = "CONFIRMAR AGENDAMENTO"; }
    }
}
// 5. CARREGA LISTA DE AGENDAMENTOS DO CLIENTE
/**
 * BUSCA E RENDERIZA OS AGENDAMENTOS DO CLIENTE NA UNIDADE ATUAL
 * Consome o endpoint: API/get_meus_agendamentos.php
 */
async function carregarMeusAgendamentos() {
    const listaContainer = document.getElementById('lista-meus-agendamentos');
    if (!listaContainer) return;

    // 1. Recupera o telefone do localStorage (salvo no login/cadastro)
    const telefone = localStorage.getItem('cliente_telefone');
    
    // O slug 'b' precisa estar na URL para o db.php identificar a loja
    const params = new URLSearchParams(window.location.search);
    const slug = params.get('b');

    if (!telefone || !slug) {
        listaContainer.innerHTML = '<p class="empty-msg">Identificando seus dados...</p>';
        return;
    }

    listaContainer.innerHTML = '<p class="empty-msg">Carregando seus horários...</p>';

    try {
        // 2. Chamada para a API passando o telefone e o slug 'b'
        // O slug é necessário para que o seu db.php defina o TENANT_ID corretamente
        const response = await fetch(`API/get_meus_agendamentos.php?telefone=${telefone}&b=${slug}&t=${Date.now()}`);
        
        if (!response.ok) throw new Error("Erro na requisição");
        
        const agendamentos = await response.json();
        listaContainer.innerHTML = '';

        // 3. Verifica se existem agendamentos
        if (!agendamentos || agendamentos.length === 0) {
            listaContainer.innerHTML = '<p class="empty-msg">Você não possui agendamentos nesta unidade.</p>';
            return;
        }

        // 4. Renderização dos Cards
        agendamentos.forEach(ag => {
            const card = document.createElement('div');
            card.className = 'cliente-agendamento-item';
            
            // Tratamento de Status para CSS
            const statusLower = (ag.status || 'pendente').toLowerCase();
            let classeStatus = 'status-agendado'; 
            let textoStatus = 'AGENDADO';

            if (statusLower === 'concluido' || statusLower === 'finalizado') {
                classeStatus = 'status-concluido';
                textoStatus = 'CONCLUÍDO';
            } else if (statusLower === 'cancelado') {
                classeStatus = 'status-cancelado';
                textoStatus = 'CANCELADO';
            } else if (statusLower === 'remarcado') {
                classeStatus = 'status-remarcado';
                textoStatus = 'REMARCADO';
            }

            // Usa 'data_formatada' que seu PHP já envia, ou formata no JS
            const dataExibicao = ag.data_formatada || ag.data.split('-').reverse().join('/');

            card.innerHTML = `
                <div class="ag-info-container">
                    <div class="ag-main-data">
                        <strong class="servico-titulo">${ag.nome_do_servico || "Serviço"}</strong>
                        <div class="ag-detalhes-linha">
                            <span><i class="fa-regular fa-calendar"></i> ${dataExibicao}</span>
                            <span><i class="fa-regular fa-clock"></i> ${ag.hora}</span>
                        </div>
                        ${ag.preco ? `<span class="ag-preco">R$ ${parseFloat(ag.preco).toFixed(2)}</span>` : ''}
                    </div>
                    <div class="badge-status ${classeStatus}">${textoStatus}</div>
                </div>`;
            
            listaContainer.appendChild(card);
        });

    } catch (err) {
        console.error("Erro ao carregar agendamentos:", err);
        listaContainer.innerHTML = '<p class="empty-msg" style="color: #ff4444;">Erro ao carregar seus horários.</p>';
    }
}

// Vincula o botão finalizador
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('btn-finalizar');
    if (btn) btn.onclick = enviarAgendamento;
});

document.addEventListener('DOMContentLoaded', () => {
    carregarIdentidade(); // Esta função deve definir o ID da loja
    
    // Tenta carregar os serviços após um pequeno delay se o evento falhar
    setTimeout(() => {
        if (document.getElementById('services-list')?.innerHTML === "" || 
            document.getElementById('services-list')?.innerHTML.includes('Identificando')) {
            console.log("Tentativa de carregamento forçado...");
            carregarServicos();
        }
    }, 1500); 
});

document.addEventListener('lojaPronta', () => {
    carregarServicos();
});
