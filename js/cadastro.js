/**
 * LÓGICA DE CADASTRO SaaS - UNIFICADA
 */

// Objeto para persistir os dados entre as trocas de tela
let payloadSaaS = {
    nome: '',
    email: '',
    senha: '',
    plano: ''
};

/**
 * Gerencia a navegação entre as seções (Login -> Cadastro -> Planos)
 */
function switchAuth(sectionId) {
    // Se estiver avançando do cadastro para os planos, valida e salva os dados
    if (sectionId === 'section-planos') {
        const form = document.getElementById('formCadastro');
        
        if (!form.nome.value || !form.email.value || !form.senha.value) {
            alert("⚠️ Por favor, preencha todos os campos do estabelecimento.");
            return;
        }

        // Salva no objeto global para não perder ao trocar de tela
        payloadSaaS.nome = form.nome.value;
        payloadSaaS.email = form.email.value;
        payloadSaaS.senha = form.senha.value;
    }

    // Troca a visibilidade das seções
    document.querySelectorAll('.auth-card').forEach(card => {
        card.classList.remove('active');
    });
    
    const targetSection = document.getElementById(sectionId);
    if (targetSection) {
        targetSection.classList.add('active');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

/**
 * Função final que envia tudo para o PHP
 */
async function finalizar(planoEscolhido) {
    payloadSaaS.plano = planoEscolhido;

    // Criar o FormData para o PHP
    const formData = new FormData();
    formData.append('nome', payloadSaaS.nome);
    formData.append('email', payloadSaaS.email);
    formData.append('senha', payloadSaaS.senha);
    formData.append('plano', payloadSaaS.plano);

    try {
        const response = await fetch('API/processar_cadastro.php', {
            method: 'POST',
            body: formData
        });

        // Verifica se a resposta é um JSON válido
        const result = await response.json();

        if (result.success) {
            alert("✅ Conta criada com sucesso! Bem-vindo.");
            // Redireciona para o admin.php ou a URL que o PHP mandar
            window.location.href = result.redirect || 'admin.php';
        } else {
            alert("❌ Erro: " + result.message);
        }
    } catch (error) {
        console.error("Erro na requisição:", error);
        alert("⚠️ Erro de conexão com o servidor. Verifique se o PHP está ativo.");
    }
}

async function fazerLogin() {
    const form = document.getElementById('formLogin');
    const formData = new FormData(form);

    try {
        const response = await fetch('API/login_admin.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            // Se o login der certo, vai direto para o painel
            window.location.href = 'admin.php';
        } else {
            alert("Erro: " + result.message);
        }
    } catch (error) {
        alert("Erro na conexão com o servidor.");
    }
}