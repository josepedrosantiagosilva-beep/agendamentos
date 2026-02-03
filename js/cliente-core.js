/**
 * CORE DO CLIENTE - BARBEARIA SaaS (Unificado e Atualizado)
 * Gerencia Navegação, Sessão, Identidade Visual e Identificação do Estabelecimento
 */

// 1. Variáveis Globais (Mantendo seus padrões originais)
window.telefoneCliente = localStorage.getItem('cliente_telefone') || '';
window.nomeCliente = localStorage.getItem('cliente_nome') || '';
let CURRENT_ESTABELECIMENTO_ID = null; // Para uso em todas as chamadas de API

document.addEventListener('DOMContentLoaded', async () => {
    // Primeiro: Identifica a loja e carrega as cores/logo
    await carregarIdentidadeVisual();

    const ultimaTela = sessionStorage.getItem('ultima_view');

    // Segundo: Verifica login (Sua lógica original)
    if (window.nomeCliente && window.telefoneCliente) {
        atualizarInterfaceUsuario(window.nomeCliente);
        goTo('view-dashboard');
    } else if (ultimaTela) {
        goTo(ultimaTela);
    }

    /** --- ATRIBUIÇÃO DE EVENTOS (Seus botões originais) --- **/

    // Cadastro
    const btnRegister = document.getElementById('btn-register');
    if (btnRegister) btnRegister.onclick = () => goTo('register');
    
    const btnRegisterCont = document.getElementById('btn-register-continue');
    if (btnRegisterCont) btnRegisterCont.onclick = processarCadastro;

    // Login
    const btnLogin = document.getElementById('btn-login');
    if (btnLogin) btnLogin.onclick = () => goTo('login');
    
    const btnLoginConf = document.getElementById('btn-login-confirm');
    if (btnLoginConf) btnLoginConf.onclick = processarLogin;

    // Dashboard
    const btnAgendar = document.getElementById('btn-ir-agendar');
    if (btnAgendar) {
        btnAgendar.onclick = () => {
            goTo('calendar');
            if (typeof gerarDias === 'function') gerarDias(0);
            if (typeof carregarServicos === 'function') carregarServicos();
        };
    }

    const btnVerMeus = document.getElementById('btn-ver-meus-agendamentos');
    if (btnVerMeus) {
        btnVerMeus.onclick = () => {
            goTo('view-meus-agendamentos');
            if (typeof carregarMeusAgendamentos === 'function') carregarMeusAgendamentos();
        };
    }

    // Botões Voltar e Logout
    document.querySelectorAll('.btn-back').forEach(btn => {
        btn.onclick = () => {
            if (btn.id === 'btn-logout') realizarLogout();
            else if (window.telefoneCliente) goTo('view-dashboard');
            else goTo('home');
        };
    });
});

/** --- 2. IDENTIDADE VISUAL E TENANT (Sua lógica unificada) --- **/

async function carregarIdentidadeVisual() {
    const params = new URLSearchParams(window.location.search);
    const slug = params.get('b');

    if (!slug) {
        console.error("Nenhum slug 'b' encontrado.");
        document.body.classList.add('colors-loaded');
        return;
    }

    try {
        // Chamada para sua API get_configuracoes.php
        const response = await fetch(`API/get_configuracoes.php?b=${slug}`);
        if (!response.ok) throw new Error("Erro no servidor");
        
        const dados = await response.json();

        if (dados.success) {
            // Guarda o ID para as outras APIs (Importante para o SaaS)
            CURRENT_ESTABELECIMENTO_ID = dados.id || (dados.data ? dados.data.id : null);

            const root = document.documentElement;

            // Aplicação das cores (Exatamente como estava no seu)
            if (dados.cores) {
                root.style.setProperty('--bg-dark', dados.cores.bg);
                root.style.setProperty('--bg-card', dados.cores.card);
                root.style.setProperty('--primary', dados.cores.primary);
                root.style.setProperty('--border', dados.cores.border);
                root.style.setProperty('--btn-dark-bg', dados.cores.btn_dark);
                root.style.setProperty('--btn-outline-color', dados.cores.btn_outline);
            }

            // Banner, Nome e Logo
            if (dados.banner || (dados.data && dados.data.banner_url)) {
                const bannerUrl = dados.banner || dados.data.banner_url;
                const banner = document.getElementById('dynamic-hero');
                if (banner) banner.style.backgroundImage = `linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)), url('${bannerUrl}')`;
            }

            if (dados.nome || (dados.data && dados.data.nome)) {
                const nomeLoja = dados.nome || dados.data.nome;
                const nomeEl = document.getElementById('nome-barbearia');
                if (nomeEl) nomeEl.innerText = nomeLoja.toUpperCase();
            }

            if (dados.logo || (dados.data && dados.data.url_logo)) {
                const logoUrl = dados.logo || dados.data.url_logo;
                const logoImg = document.getElementById('logo-barbearia');
                const placeholder = document.getElementById('logo-placeholder');
                if (logoImg) {
                    logoImg.src = logoUrl;
                    logoImg.style.display = 'block';
                    if (placeholder) placeholder.style.display = 'none';
                }
            }

            // Notifica os outros scripts que o ID da loja está disponível
            document.dispatchEvent(new CustomEvent('lojaPronta', { detail: dados }));
        }
    } catch (err) {
        console.error("Erro ao carregar identidade:", err);
    } finally {
        document.body.classList.add('colors-loaded');
    }
}

/** --- 3. LOGICA DE CADASTRO E LOGIN (Sua lógica original preservada) --- **/
async function processarCadastro() {
    const nome = document.getElementById('register-nome').value.trim();
    const ddd = document.getElementById('register-ddd').value;
    const telRaw = document.getElementById('register-telefone').value.replace(/\D/g, '');
    
    // Pega o slug da URL (ex: b=jos-)
    const slug = window.CURRENT_SLUG || new URLSearchParams(window.location.search).get('b');

    // Monta o telefone e garante o tamanho mínimo
    const telefoneCompleto = ddd + (telRaw.startsWith(ddd) ? telRaw.substring(ddd.length) : telRaw);

    if (nome.split(' ').length < 2) return alert("⚠️ Digite nome e sobrenome.");
    if (telefoneCompleto.length < 10) return alert("⚠️ Telefone inválido.");
    if (!slug) return alert("⚠️ Erro: Unidade não identificada na URL.");
    
    try {
        const fd = new FormData();
        fd.append('nome', nome);
        fd.append('telefone', telefoneCompleto);
        fd.append('slug', slug); // MUDANÇA AQUI: Enviando 'slug' em vez de id

        const res = await fetch('API/registrar_cliente.php', { method: 'POST', body: fd });
        
        // Se o servidor retornar erro 500, o res.json() pode falhar, por isso checamos:
        if (!res.ok) throw new Error("Erro no servidor");

        const dados = await res.json();
        
        if (dados.success) {
            finalizarLogin(nome, telefoneCompleto, "Cadastro realizado!");
        } else {
            alert("❌ " + dados.message);
        }
    } catch (err) { 
        console.error(err);
        alert("⚠️ Erro de comunicação ou falha no servidor."); 
    }
}

async function processarLogin() {
    const nome = document.getElementById('login-nome').value.trim();
    const ddd = document.getElementById('login-ddd').value;
    const telRaw = document.getElementById('login-telefone').value.replace(/\D/g, '');
    const telefoneCompleto = ddd + (telRaw.startsWith(ddd) ? telRaw.substring(ddd.length) : telRaw);

    try {
        const fd = new FormData();
        fd.append('nome', nome);
        fd.append('telefone', telefoneCompleto);
        fd.append('estabelecimento_id', CURRENT_ESTABELECIMENTO_ID);

        const res = await fetch('API/login_cliente.php', { method: 'POST', body: fd });
        const dados = await res.json();
        if (dados.success) finalizarLogin(dados.nome, telefoneCompleto, "Bem-vindo de volta!");
        else alert("❌ " + dados.message);
    } catch (err) { alert("⚠️ Erro ao conectar."); }
}

/** --- 4. FUNÇÕES DE SUPORTE (GoTo, Sessão, Logout) --- **/

function goTo(viewId) {
    document.querySelectorAll('.view').forEach(v => v.classList.add('hidden'));
    const target = document.getElementById(viewId);
    if (target) {
        target.classList.remove('hidden');
        if (['login', 'register', 'home'].includes(viewId)) {
            sessionStorage.setItem('ultima_view', viewId);
        }
    }
}

function finalizarLogin(nome, telefone, msg) {
    localStorage.setItem('cliente_nome', nome);
    localStorage.setItem('cliente_telefone', telefone);
    window.nomeCliente = nome;
    window.telefoneCliente = telefone;
    atualizarInterfaceUsuario(nome);
    if (typeof showSuccessPopup === 'function') showSuccessPopup(msg);
    setTimeout(() => { goTo('view-dashboard'); }, 2000);
}

function atualizarInterfaceUsuario(nome) {
    const displayNome = document.getElementById('user-name-display');
    if (displayNome) displayNome.innerText = nome.split(' ')[0];
}

function realizarLogout() {
    if (confirm("Deseja realmente sair?")) {
        localStorage.clear();
        sessionStorage.clear();
        window.location.reload();
    }
}