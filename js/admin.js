// ==========================================
// ADMIN.JS - Interface e Identidade
// ==========================================

// Preview da logo
document.getElementById('logo-input')?.addEventListener('change', function (event) {
    const img = document.getElementById('preview-barbearia');
    if (img && event.target.files.length > 0) {
        img.src = URL.createObjectURL(event.target.files[0]);
        img.style.display = 'block';
    }
});
function salvarIdentidade() {
    const nomeInput = document.getElementById('edit-nome-barbearia');
    const logoInput = document.getElementById('logo-input');
    const bannerInput = document.getElementById('banner-input');

    const nome = nomeInput.value.trim();
    if (!nome) return alert("O nome da unidade é obrigatório.");

    const formData = new FormData();
    formData.append('nome', nome);

    // As cores foram removidas daqui para não serem enviadas ao servidor

    // Adiciona arquivos se existirem
    if (logoInput.files.length > 0) {
        formData.append('logo', logoInput.files[0]);
    }
    if (bannerInput.files.length > 0) {
        formData.append('banner', bannerInput.files[0]);
    }

    // Feedback visual
    const btn = document.querySelector('.btn-save');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Salvando...';

    fetch('API/config_estabelecimento.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('✅ Identidade atualizada com sucesso!');
            location.reload(); 
        } else {
            alert('❌ Erro: ' + data.message);
        }
    })
    .catch(err => {
        console.error('Erro na requisição:', err);
        alert('Erro ao conectar com o servidor.');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = originalText;
    });
}
// Preview instantâneo para qualquer input de arquivo
function setupPreview(inputId, previewId) {
    document.getElementById(inputId).addEventListener('change', function () {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = (e) => document.getElementById(previewId).src = e.target.result;
            reader.readAsDataURL(this.files[0]);
        }
    });
}

setupPreview('logo-input', 'preview-barbearia');
setupPreview('banner-input', 'preview-banner-admin');

/**
 * RENDERIZAÇÃO DE AGENDAMENTOS
 */
function renderAdminAgendamentos() {
    // Adicionamos um timestamp para evitar cache do navegador
    fetch('API/get_agendamentos.php?t=' + Date.now())
        .then(res => res.json())
        .then(agendamentos => {
            const tbody = document.querySelector('#agendamentos-table tbody');
            if (!tbody) return;

            tbody.innerHTML = '';
            let saldoTotal = 0;

            agendamentos.forEach(a => {
                // Formatação de dados
                const dataBR = a.data ? a.data.split('-').reverse().join('/') : '---';
                const statusOriginal = a.status ? a.status.toLowerCase().trim() : 'pendente';
                
                // Lógica de tempo para determinar se o serviço já foi prestado
                const agora = new Date();
                const dataAgendamento = new Date(a.data + 'T' + (a.hora || '00:00:00'));
                const horarioJaPassou = agora >= dataAgendamento;

                // Consideramos concluído se o horário já passou
                const mostrarConcluido = horarioJaPassou;

                if (mostrarConcluido) {
                    saldoTotal += parseFloat(a.preco || 0);
                }

                // Codificamos os dados para passar via atributo HTML com segurança
                const dadosBase64 = btoa(unescape(encodeURIComponent(JSON.stringify(a))));
                const tr = document.createElement('tr');

                tr.innerHTML = `
                    <td>${a.nome_cliente || 'Sem nome'}</td>
                    <td style="color: #2ecc71; font-weight: bold;">${a.telefone_cliente || '---'}</td>
                    <td><span class="badge-servico">${a.nome_do_servico || "Serviço"}</span></td>
                    <td>${dataBR}</td>
                    <td style="color: #2ecc71; font-weight: bold;">${a.hora || '--:--'}</td>
                    <td>
                        <div class="acoes-buttons" style="display: flex; gap: 8px; align-items: center;">
                            ${!mostrarConcluido ? `
                                <button onclick="alterarStatus('${a.id}', 'remarcado', '${dadosBase64}')" class="btn-acao-remarcar" title="Remarcar">
                                    <i class="fa-solid fa-calendar-days"></i>
                                </button>
                                
                                <button onclick="alterarStatus('${a.id}', 'agendado', '${dadosBase64}')" class="btn-acao-check" title="Confirmar Agendamento">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                                
                                <button onclick="cancelarAgendamento('${a.id}')" class="btn-acao-cancelar" title="Excluir">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>

                                ${statusOriginal === 'agendado' ? '<span class="badge-status-ok">AGENDADO</span>' : ''}
                                ${statusOriginal === 'remarcado' ? '<span class="badge-status-warn">REMARCADO</span>' : ''}
                            ` : `
                                <span class="status-finalizado">
                                    <i class="fa-solid fa-circle-check"></i> CONCLUÍDO
                                </span>
                            `}
                        </div>
                    </td>`;
                tbody.appendChild(tr);
            });

            // Atualiza o gráfico financeiro com o saldo dos serviços passados
            if (typeof renderizarGraficoMeta === "function") {
                const metaSalva = parseFloat(localStorage.getItem('metaBarbearia')) || 1000;
                renderizarGraficoMeta(saldoTotal, metaSalva);
            }
            
            // Atualiza o texto do saldo no topo do painel
            const saldoElement = document.getElementById('saldo-estimado');
            if (saldoElement) {
                saldoElement.innerText = saldoTotal.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
            }
        })
        .catch(err => console.error("Erro ao renderizar agendamentos:", err));
}
function acaoAprovar(id, status, dadosCoded) {
    // Decodifica os dados recebidos
    const dados = JSON.parse(decodeURIComponent(escape(atob(dadosCoded))));

    const fd = new FormData();
    fd.append('id', id);
    fd.append('status', status);

    // 1. Atualiza no Banco
    fetch('API/update_status_agendamento.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            if (data.success || data.status === 'success') {
                // 2. Dispara o WhatsApp (usa template 'concluido' ou 'remarcado')
                const tipoTemplate = (status === 'concluido') ? 'concluido' : 'remarcado';
                dispararWhatsApp(dados, tipoTemplate);

                // 3. Atualiza a tela
                renderAdminAgendamentos();
            } else {
                alert("Erro ao atualizar status no banco.");
            }
        })
        .catch(err => console.error("Erro:", err));
}

function dispararWhatsApp(dados, tipo) {
    if (!dados || !dados.telefone_cliente) {
        console.error("Dados do cliente ou telefone ausentes.");
        return;
    }

    const telefone = dados.telefone_cliente.replace(/\D/g, '');
    const dataBR = dados.data.split('-').reverse().join('/');
    const primeiroNome = dados.nome_cliente.split(' ')[0];
    const servico = dados.nome_do_servico || "seu horário";
    const barbearia = "NK do Corte"; // Ou use dados.nome_barbearia se vier do banco

    const templates = {
        confirmado: `✅ * AGENDAMENTO CONFIRMADO! *\n\nOlá, * ${primeiroNome}* !Seu horário para * ${servico}* está garantido.\n\n📅 * Data:* ${dataBR} \n⏰ * Hora:* ${dados.hora} \n📍 * Local:* ${barbearia} \n\nEstamos preparando tudo para sua chegada.Até logo! 💈`,

        concluido: `Obrigado pela preferência, * ${primeiroNome}* ! 🏆\n\nEsperamos que tenha gostado do resultado do seu * ${servico} *.Sua presença é sempre um prazer.Até a próxima! 👊`,

        remarcado: `🔔 * ATUALIZAÇÃO DE HORÁRIO *\n\nOlá, * ${primeiroNome}* !Seu agendamento foi atualizado com sucesso.\n\n🗓 * Nova Data:* ${dataBR} \n⏰ * Novo Horário:* ${dados.hora} \n\nConfirmado ? Nos vemos lá! ✂️`,

        cancelado: `Prezado * ${primeiroNome}*, informamos que seu agendamento para * ${servico}* em ${dataBR} foi * cancelado * em nosso sistema.Caso tenha dúvidas ou queira reagendar, estamos à disposição. 🤜🤛`
    };

    const mensagem = encodeURIComponent(templates[tipo] || `Olá * ${primeiroNome}*, houve uma atualização no seu agendamento.`);
    const link = `https://api.whatsapp.com/send?phone=55${telefone}&text=${mensagem}`;

    window.open(link, '_blank');
}

function cancelarAgendamento(id) {
    if (!confirm("Tem certeza que deseja excluir este agendamento?")) return;

    const formData = new FormData();
    formData.append('id', id);

    // Alterado para o nome correto: delete_agendamento.php
    fetch('API/delete_agendamento.php', { 
        method: 'POST',
        body: formData
    })
    .then(res => {
        if (!res.ok) {
            throw new Error(`Arquivo não encontrado: API/delete_agendamento.php (Erro ${res.status})`);
        }
        return res.json();
    })
    .then(data => {
        if (data.success) {
            alert("Agendamento excluído com sucesso!");
            renderAdminAgendamentos(); // Recarrega a lista na tela
        } else {
            alert("Erro: " + data.message);
        }
    })
    .catch(err => {
        console.error("Erro técnico:", err);
        alert(err.message);
    });
}
/**
 * ALTERAR STATUS (APENAS ESTA VERSÃO)
 */
/**
 * ALTERAR STATUS (MANTER ESTA VERSÃO)
 */
async function alterarStatus(id, novoStatus, dadosCoded = null) {
    const fd = new FormData();
    fd.append('id', id);
    fd.append('status', novoStatus);

    try {
        const res = await fetch('API/update_status_agendamento.php', {
            method: 'POST',
            body: fd
        });
        const data = await res.json();

        if (data.success) {
            // Dispara o WhatsApp se os dados estiverem presentes
            if (dadosCoded) {
                const dados = JSON.parse(decodeURIComponent(escape(atob(dadosCoded))));
                dispararWhatsApp(dados, novoStatus);
            }
            renderAdminAgendamentos();
        } else {
            alert("Erro: " + data.message);
        }
    } catch (err) {
        console.error("Erro na requisição:", err);
    }
}

// ==========================================
// GESTÃO DE AGENDA
// ==========================================

document.addEventListener('DOMContentLoaded', () => {
    renderAdminAgendamentos();
    carregarGradeFixa();
    const inputData = document.getElementById('data-excecao');
    if (inputData) {
        inputData.value = new Date().toISOString().split('T')[0];
        carregarHorariosParaBloqueio();
    }
});

async function carregarGradeFixa() {
    const res = await fetch('API/get_horarios_config.php');
    const horarios = await res.json();
    const container = document.getElementById('grade-horarios-fixos');
    if (!container) return;
    container.innerHTML = horarios.map(h => `
        <div class="card-horario-fixo">
            <span>${h}</span>
            <button onclick="removerHorarioFixo('${h}')" class="btn-delete-hora"><i class="fa-solid fa-trash"></i></button>
        </div>
    `).join('');
}

async function adicionarHorarioFixo() {
    const hora = document.getElementById('novo-horario-fixo').value;
    if (!hora) return alert("Selecione uma hora");
    const fd = new FormData(); fd.append('hora', hora);
    const res = await fetch('API/salvar_horario_fixo.php', { method: 'POST', body: fd });
    const dados = await res.json();
    if (dados.success) { carregarGradeFixa(); } else { alert(dados.message); }
}

async function carregarHorariosParaBloqueio() {
    const data = document.getElementById('data-excecao').value;
    const container = document.getElementById('grade-bloqueio-diario');
    if (!data || !container) return;

    atualizarBotaoFecharDia(data);

    try {
        const [resFixos, resBloqueados] = await Promise.all([
            fetch('API/get_horarios_config.php'),
            fetch(`API/get_horarios_bloqueados.php?data=${data}`)
        ]);
        const fixos = await resFixos.json();
        const bloqueados = await resBloqueados.json();

        container.innerHTML = fixos.map(hora => {
            const isBloqueado = bloqueados.includes(hora);
            // Aplicamos 'bloqueado' ou 'liberado' para o CSS estilizar
            return `
                <div onclick="alternarBloqueioHora('${hora}')" 
                     class="horario-card-mini ${isBloqueado ? 'bloqueado' : 'liberado'}">
                    <span>${hora}</span>
                    <i class="fa-solid ${isBloqueado ? 'fa-lock' : 'fa-check'}"></i>
                </div>
            `;
        }).join('');
    } catch (err) { console.error("Erro ao carregar grade:", err); }
}

async function alternarBloqueioHora(hora) {
    const data = document.getElementById('data-excecao').value;
    const fd = new FormData(); fd.append('data', data); fd.append('hora', hora);
    await fetch('API/toggle_bloqueio_diario.php', { method: 'POST', body: fd });
    carregarHorariosParaBloqueio();
}

window.alternarFechamentoDia = async function () {
    const data = document.getElementById('data-excecao').value;
    if (!data) return alert("⚠️ Selecione uma data primeiro.");

    const fd = new FormData(); fd.append('data', data);
    const res = await fetch('API/toggle_dia_fechado.php', { method: 'POST', body: fd });
    const dados = await res.json();

    if (dados.success) {
        carregarHorariosParaBloqueio();
    }
};

async function atualizarBotaoFecharDia(data) {
    const btn = document.querySelector('.btn-fechar-dia');
    if (!btn) return;
    try {
        const res = await fetch('API/get_dias_fechados.php');
        const diasFechados = await res.json();
        if (diasFechados.includes(data)) {
            btn.innerHTML = '<i class="fa-solid fa-calendar-check"></i> Reabrir Dia';
        } else {
            btn.innerHTML = '<i class="fa-solid fa-calendar-xmark"></i> Fechar Dia';

        }
    } catch (e) { console.error(e); }
}

function mudarAba(aba) {
    document.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    const targetAba = document.getElementById(`aba-${aba}`);
    if (targetAba) targetAba.style.display = 'block';

    // Pequeno ajuste para garantir que o botão da aba fique roxo
    const botoes = document.querySelectorAll('.tab-btn');
    botoes.forEach(btn => {
        if (btn.innerText.toLowerCase().includes(aba)) btn.classList.add('active');
    });
}

window.renderAdminAgendamentos = renderAdminAgendamentos;
window.cancelarAgendamento = cancelarAgendamento;
window.alterarStatus = alterarStatus;

// Força o carregamento ao abrir
document.addEventListener('DOMContentLoaded', () => {
    mudarAba('agendamentos'); // Garante que começa na aba certa
    renderAdminAgendamentos();
});

function executarFaxina() {
    if (!confirm("Isso apagará permanentemente todos os registros concluídos e antigos desta unidade. Confirmar?")) return;

    // 1. Captura o slug da URL (ex: ?b=ze)
    const params = new URLSearchParams(window.location.search);
    const slug = params.get('b');

    if (!slug) {
        alert("❌ Erro: Unidade não identificada. Ação cancelada.");
        return;
    }

    // 2. Usamos FormData para enviar o slug via POST (mais seguro)
    const formData = new FormData();
    formData.append('slug', slug);

    fetch('API/limpar_antigos.php', {
        method: 'POST',
        body: formData
    })
    .then(res => {
        if (!res.ok) throw new Error("Erro de rede ou arquivo não encontrado");
        return res.json();
    })
    .then(data => {
        if (data.success) {
            alert("✨ " + data.message);
            // Recarrega a lista de agendamentos para refletir a limpeza
            if (typeof renderAdminAgendamentos === "function") {
                renderAdminAgendamentos();
            }
        } else {
            alert("⚠️ Atenção: " + (data.error || data.message || "Erro desconhecido"));
        }
    })
    .catch(err => {
        console.error("Erro na faxina:", err);
        alert("Não foi possível completar a limpeza. Verifique o console.");
    });
}

function previewImage(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            const img = document.getElementById(previewId);
            if (img) img.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
