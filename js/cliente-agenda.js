/**
 * SISTEMA DE AGENDAMENTO - BARBEARIA NK
 * Gerencia Calendário, Serviços e Horários
 */

const HOJE_REAL = new Date();
HOJE_REAL.setHours(0, 0, 0, 0);

let dataBase = new Date(); 
window.diaSelecionado = null;
window.horarioSelecionado = null;
window.servicoSelecionadoId = null;

/**
 * 1. GERAR OS DIAS DO CALENDÁRIO
 */
async function gerarDias(direcao = 0) {
    let novaData = new Date(dataBase);
    novaData.setDate(dataBase.getDate() + (direcao * 7));

    let limiteSemana = new Date(HOJE_REAL);
    limiteSemana.setDate(HOJE_REAL.getDate() - HOJE_REAL.getDay());
    if (direcao < 0 && novaData < limiteSemana) return;

    dataBase = novaData;

    let diasBloqueados = [];
    try {
        // CORREÇÃO: Adicionado o prefixo API/
        const response = await fetch('API/get_dias_fechados.php');
        diasBloqueados = await response.json(); 
    } catch (err) {
        console.error("Erro ao buscar dias fechados:", err);
    }

    const meses = ["Janeiro", "Fevereiro", "Março", "Abril", "Maio", "Junho", "Julho", "Agosto", "Setembro", "Outubro", "Novembro", "Dezembro"];
    const elemMesAno = document.getElementById('month-year');
    if (elemMesAno) elemMesAno.innerText = `${meses[dataBase.getMonth()]} ${dataBase.getFullYear()}`;

    const listaDias = document.getElementById('days-list');
    if (!listaDias) return;
    listaDias.innerHTML = "";

    for (let i = 0; i < 7; i++) {
        let d = new Date(dataBase);
        d.setDate(dataBase.getDate() + i);
        d.setHours(0, 0, 0, 0);

        const dataIso = d.toISOString().split('T')[0];
        const isPassado = d < HOJE_REAL;
        const isHoje = d.getTime() === HOJE_REAL.getTime();
        const isBloqueado = diasBloqueados.includes(dataIso); 

        let classe = "day-item";
        if (isPassado || isBloqueado) classe += " disabled"; 
        if (isHoje) classe += " today";
        if (isBloqueado) classe += " locked-day"; 

        const acaoClique = (isPassado || isBloqueado) ? '' : `clicouNoDia(this, '${d.toISOString()}')`;
        const infoExtra = isBloqueado ? '<span style="font-size: 8px; color: #ff4444; display:block;">FECHADO</span>' : '';

        listaDias.innerHTML += `
        <div class="${classe}" onclick="${acaoClique}">
            <span class="day-name">${d.toLocaleDateString('pt-BR', { weekday: 'short' }).replace('.', '').toLowerCase()}</span>
            <strong class="day-number">${d.getDate()}</strong>
            ${infoExtra}
        </div>`;
    }
}

/**
 * 2. SELEÇÃO DE DIA
 */
function clicouNoDia(elemento, dataIso) {
    document.querySelectorAll('.day-item').forEach(item => item.classList.remove('selected'));
    elemento.classList.add('selected');

    // SALVA APENAS A DATA (YYYY-MM-DD)
    window.diaSelecionado = dataIso.split('T')[0]; 
    
    const dataObj = new Date(dataIso);
    const diaNome = dataObj.toLocaleDateString('pt-BR', { weekday: 'long' });
    const displayDia = document.getElementById('day-name-display');
    if (displayDia) displayDia.innerText = diaNome.charAt(0).toUpperCase() + diaNome.slice(1);

    window.horarioSelecionado = null;
    carregarHorarios(dataIso);
}
/**
 * 3. CARREGAR HORÁRIOS
 */
async function carregarHorarios(dataIso) {
    const timesGrid = document.getElementById('times-list');
    if (!timesGrid) return;

    // Feedback visual de carregamento
    timesGrid.innerHTML = '<p style="grid-column: 1/-1; text-align:center; color:var(--primary);">Carregando horários...</p>';
    const dataApenas = dataIso.split('T')[0];

    try {
        console.log("🔍 Sincronizando horários para:", dataApenas);

        // Busca simultânea para melhor performance
        const [resConfig, resBloqueados, resAgendados] = await Promise.all([
            fetch('API/get_horarios_config.php'),
            fetch(`API/get_horarios_bloqueados.php?data=${dataApenas}&t=${Date.now()}`),
            fetch(`API/get_agendamentos.php?t=${Date.now()}`) // Cache-buster para agendamentos recentes
        ]);

        const horariosBase = await resConfig.json() || [];
        const bloqueados = await resBloqueados.json() || [];
        const agendamentosExistentes = await resAgendados.json() || [];

        const agora = new Date();
        const dataSelecionada = new Date(dataIso);
        const ehHoje = dataSelecionada.toDateString() === agora.toDateString();

        timesGrid.innerHTML = '';

        if (horariosBase.length === 0) {
            timesGrid.innerHTML = '<p style="grid-column: 1/-1; text-align:center;">Nenhum horário disponível.</p>';
            return;
        }

        horariosBase.forEach(horaOriginal => {
            // Limpeza de string para evitar erros de comparação (ex: "09:00 " vs "09:00")
            const hora = horaOriginal.trim().substring(0, 5);

            // 1. FILTRO: Horários bloqueados pelo barbeiro
            if (bloqueados.includes(hora)) return;

            // 2. FILTRO: Horários agendados (Admin ou outros Clientes)
            const jaOcupado = agendamentosExistentes.some(a => {
                // Garante que a comparação ignore segundos se existirem no banco
                const horaAgendada = a.hora.trim().substring(0, 5);
                return a.data === dataApenas && horaAgendada === hora;
            });
            if (jaOcupado) return;

            // 3. FILTRO: Horários que já passaram (se for hoje)
            const [h, m] = hora.split(':').map(Number);
            const tempoAgendamento = new Date(dataSelecionada);
            tempoAgendamento.setHours(h, m, 0, 0);

            if (ehHoje && tempoAgendamento < new Date(agora.getTime() - 5 * 60000)) {
                return;
            }

            // CRIAÇÃO DO ELEMENTO (Com as classes para o seu CSS novo)
            const btn = document.createElement('div');
            btn.className = 'time-item';
            btn.innerText = hora;
            
            // Estilo inline caso o CSS demore a carregar (Opcional, mas seguro)
            btn.style.backgroundColor = 'var(--bg-card)';
            btn.style.borderColor = 'var(--border)';

            btn.onclick = () => {
                document.querySelectorAll('.time-item').forEach(t => {
                    t.classList.remove('selected');
                    t.style.backgroundColor = 'var(--bg-card)';
                });
                btn.classList.add('selected');
                btn.style.backgroundColor = 'var(--primary)'; // Cor de destaque do Admin
                window.horarioSelecionado = hora;
            };
            
            timesGrid.appendChild(btn);
        });

        if (timesGrid.innerHTML === "") {
            timesGrid.innerHTML = '<p style="grid-column: 1/-1; text-align:center;">Indisponível para este dia.</p>';
        }

    } catch (err) {
        console.error("❌ Erro ao carregar horários:", err);
        timesGrid.innerHTML = '<p style="grid-column: 1/-1; text-align:center; color:red;">Erro ao sincronizar agenda.</p>';
    }
}
/**
 * 4. INICIALIZAÇÃO E NAVEGAÇÃO DE TELAS
 * Controla o clique nos botões e a troca de visões (vistas)
 */
document.addEventListener('DOMContentLoaded', () => {
    // 0. CAPTURA DO ID DA LOJA (Crucial para não dar erro de validação)
    const paramsUrl = new URLSearchParams(window.location.search);
    window.CURRENT_ESTABELECIMENTO_ID = window.CURRENT_ESTABELECIMENTO_ID || paramsUrl.get('b') || paramsUrl.get('id');

    // 1. Inicia o calendário na semana atual
    gerarDias(0);

    // 2. Controles de setas do calendário
    const btnPrev = document.getElementById('prev-week');
    const btnNext = document.getElementById('next-week');
    if (btnPrev) btnPrev.onclick = () => gerarDias(-1);
    if (btnNext) btnNext.onclick = () => gerarDias(1);

    // 3. Lógica do botão "Ver horários disponíveis" (Validação de Passo 1)
    const btnIrHorarios = document.getElementById('btn-ir-para-horarios');
    if (btnIrHorarios) {
        btnIrHorarios.onclick = () => {
            if (!window.servicoSelecionadoId) {
                alert("⚠️ Por favor, selecione um serviço primeiro.");
                document.getElementById('services-list')?.scrollIntoView({ behavior: 'smooth' });
                return;
            }
            if (!window.diaSelecionado) {
                alert("⚠️ Por favor, selecione um dia no calendário.");
                return;
            }

            const viewCalendar = document.getElementById('calendar');
            const viewTimes = document.getElementById('times-view');

            if (viewCalendar && viewTimes) {
                viewCalendar.classList.add('hidden');
                viewTimes.classList.remove('hidden');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        };
    }

    // 4. BOTÃO FINAL DE AGENDAMENTO (Onde o erro costuma acontecer)
    // Certifique-se que o ID do botão na última tela é 'btn-finalizar'
    const btnFinalizar = document.getElementById('btn-finalizar');
    if (btnFinalizar) {
        btnFinalizar.onclick = () => {
            // Chamamos a função de envio que valida tudo
            if (typeof enviarAgendamento === 'function') {
                enviarAgendamento();
            } else {
                console.error("A função enviarAgendamento não foi encontrada no script.");
            }
        };
    }

    // 5. Lógica de Voltar
    const btnVoltar = document.getElementById('btn-voltar-passo');
    if (btnVoltar) {
        btnVoltar.onclick = () => {
            const viewCalendar = document.getElementById('calendar');
            const viewTimes = document.getElementById('times-view');
            if (viewCalendar && viewTimes) {
                viewTimes.classList.add('hidden');
                viewCalendar.classList.remove('hidden');
            }
        };
    }

    // 6. Botão de Voltar Geral
    document.querySelectorAll('.btn-back').forEach(btn => {
        btn.addEventListener('click', () => {
            const calendar = document.getElementById('calendar');
            const dashboard = document.getElementById('view-dashboard');
            if (calendar && !calendar.classList.contains('hidden')) {
                calendar.classList.add('hidden');
                dashboard?.classList.remove('hidden');
            }
        });
    });
});

/**
 * 5. SELEÇÃO DE SERVIÇO (Auxiliar)
 * Certifique-se de que seus cards de serviço chamam essa função
 */
function selecionarServico(elemento, id) {
    // Remove seleção de todos os outros cards
    document.querySelectorAll('.service-card').forEach(card => card.classList.remove('selected'));
    
    // Adiciona seleção ao card clicado
    elemento.classList.add('selected');

    // Salva o ID globalmente para o agendamento
    window.servicoSelecionadoId = id;
    console.log("✂️ Serviço selecionado ID:", id);
}