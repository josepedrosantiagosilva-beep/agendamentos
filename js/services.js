// ==========================================
// SERVICES.JS - Gestão de CRUD de Serviços
// ==========================================

/**
 * Renderiza a lista de serviços no painel admin
 */
function renderAdminServices() {
    const list = document.getElementById('admin-services-list');
    if (!list) return;

    // Garante que o caminho comece da raiz do servidor (http://localhost:8000/)
    const baseUrl = window.location.origin + '/';
    const DEFAULT_IMAGE = baseUrl + 'uploads/servicos/default-service.png';
    
    const slug = window.CURRENT_SLUG || new URLSearchParams(window.location.search).get('b');
    if (!slug) return;

    fetch(`API/get_servicos.php?b=${slug}&t=${Date.now()}`)
        .then(res => res.json())
        .then(servicos => {
            if (!Array.isArray(servicos)) return;

            const totalEl = document.getElementById('total-servicos');
            if (totalEl) totalEl.innerText = servicos.length;

            if (servicos.length === 0) {
                list.innerHTML = "<li class='empty-list'>Nenhum serviço encontrado.</li>";
                return;
            }

            list.innerHTML = servicos.map(s => {
                // Monta a URL da foto. O PHP manda 'uploads/servicos/foto.jpg'
                // Nós limpamos qualquer barra inicial e somamos à baseUrl
                const caminhoLimpo = s.imagem.replace(/^\//, '');
                const fotoUrl = baseUrl + caminhoLimpo;

                const servicoJson = JSON.stringify(s).replace(/"/g, '&quot;');

                return `
                <li class="admin-service-item" style="display: flex; align-items: center; justify-content: space-between; background: #ffffff; padding: 15px; margin-bottom: 12px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
                    
                    <div class="service-content-wrapper" style="display: flex; align-items: center; gap: 15px; flex: 1;">
                        <img src="${fotoUrl}" 
                             alt="${s.nome}" 
                             onerror="this.onerror=null;this.src='${DEFAULT_IMAGE}'"
                             style="width: 55px; height: 55px; border-radius: 10px; object-fit: cover; border: 1px solid #f1f5f9;">
                        
                        <div class="service-info">
                            <strong style="display: block; font-size: 16px; color: #1e293b; margin-bottom: 4px;">${s.nome}</strong>
                            <div style="display: flex; gap: 10px; align-items: center; font-size: 14px; color: #64748b;">
                                <span><i class="fa-solid fa-tag" style="color: #10b981;"></i> R$ ${Number(s.preco).toFixed(2)}</span>
                                <span style="color: #cbd5e1;">|</span>
                                <span><i class="fa-solid fa-clock"></i> ${s.duracao} min</span>
                            </div>
                        </div>
                    </div>

                    <div class="service-actions" style="display: flex; gap: 8px; padding-right: 5px;">
                        <button class="btn-edit" onclick="abrirModalEdicao(${servicoJson})" 
                                style="background: #f1f5f9; color: #475569; border: none; padding: 10px; border-radius: 8px; cursor: pointer; transition: 0.2s;">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </button>
                        <button class="btn-delete-icon" onclick="excluirServico(${s.id})" 
                                style="background: #fff1f2; color: #e11d48; border: none; padding: 10px; border-radius: 8px; cursor: pointer; transition: 0.2s;">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </div>
                </li>
            `;
            }).join('');
        })
        .catch(err => console.error("Erro ao renderizar:", err));
}

function renderClientServices() {
    const list = document.getElementById('services-list');
    if (!list) return;

    // 1. Limpa a lista IMEDIATAMENTE para parar o loop de requisições
    list.innerHTML = '';

    const baseUrl = window.location.origin + '/';
    const params = new URLSearchParams(window.location.search);
    const slug = params.get('b');

    if (!slug) return;

    // O timestamp (t=) evita que o navegador se perca em caches antigos
    fetch(`API/get_servicos.php?b=${slug}&t=${Date.now()}`)
        .then(res => res.json())
        .then(servicos => {
            if (!Array.isArray(servicos) || servicos.length === 0) {
                list.innerHTML = "<p class='section-subtitle'>Nenhum serviço disponível.</p>";
                return;
            }

            // 2. Construção do HTML com reforço visual inline
            const html = servicos.map(s => {
                // Garante que o caminho não tenha barras duplas
                const caminhoImagem = s.imagem.replace(/^\//, '');
                const fotoUrl = baseUrl + caminhoImagem;
                const defaultUrl = baseUrl + 'uploads/servicos/default-service.png';

                return `
                <div class="service-item" id="service-${s.id}" onclick="selecionarServico(this, ${s.id})">
                    <div class="service-img-wrapper" style="width: 65px; height: 65px; flex-shrink: 0;">
                        <img src="${fotoUrl}" 
                             alt="${s.nome}" 
                             onerror="this.onerror=null;this.src='${defaultUrl}'"
                             class="service-img"
                             style="display: block !important; width: 100%; height: 100%; object-fit: cover; opacity: 1 !important; visibility: visible !important;">
                    </div>
                    
                    <div class="service-main-info">
                        <h4>${s.nome}</h4>
                        <span><i class="fa-solid fa-clock"></i> ${s.duracao} min</span>
                    </div>

                    <div class="service-price-info">
                        R$ ${Number(s.preco).toFixed(2).replace('.', ',')}
                    </div>
                </div>
                `;
            }).join('');

            list.innerHTML = html;
        })
        .catch(err => {
            console.error("Erro ao carregar:", err);
        });
}
/**
 * Gerencia a seleção visual do serviço
 */
function selecionarServico(elemento, id) {
    // Remove a classe 'selected' de todos os irmãos
    document.querySelectorAll('.service-item').forEach(item => {
        item.classList.remove('selected');
    });

    // Adiciona a classe ao item clicado
    elemento.classList.add('selected');

    // Armazena globalmente o ID selecionado para o próximo passo (horários)
    window.servicoSelecionado = id;
    
    console.log(`🎯 Serviço ${id} selecionado.`);
    
    // Opcional: Rolar suavemente para o botão de "Próximo"
    document.getElementById('btn-ir-para-horarios')?.scrollIntoView({ behavior: 'smooth' });
}
async function handleSalvarServico(event) {
    event.preventDefault(); // Impede a página de recarregar

    const form = event.target;
    const formData = new FormData(form);
    
    // 1. Captura o slug da URL (ex: painel.html?b=ze)
    const params = new URLSearchParams(window.location.search);
    const slug = params.get('b');

    if (!slug) {
        alert("Erro: Não foi possível identificar a unidade (slug ausente).");
        return;
    }

    // 2. Adiciona o slug aos dados que serão enviados
    formData.append('slug', slug);

    try {
        const response = await fetch('API/salvar_servico.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            alert("✅ Serviço salvo com sucesso!");
            form.reset(); // Limpa o formulário
            if (typeof fecharModal === 'function') fecharModal(); // Fecha o modal se a função existir
            renderAdminServices(); // Recarrega a lista para mostrar o novo serviço
        } else {
            alert("❌ Erro ao salvar: " + result.message);
        }
    } catch (error) {
        console.error("Erro na requisição:", error);
        alert("Erro de conexão com o servidor.");
    }
}

/**
 * Abre o modal de edição e preenche os campos com os dados do serviço
 */
function abrirModalEdicao(servico) {
    const modal = document.getElementById('modal-editar-servico');
    const inputId = document.getElementById('edit-service-id');
    const inputNome = document.getElementById('edit-service-name');
    const inputPreco = document.getElementById('edit-service-price');
    const inputDuracao = document.getElementById('edit-service-duration');
    const previewImg = document.getElementById('preview-edit-servico');
    const inputFile = document.getElementById('edit-service-img');

    if (!modal) return console.error("❌ Modal não encontrado!");

    // Preenche os textos
    inputId.value = servico.id;
    inputNome.value = servico.nome;
    inputPreco.value = servico.preco;
    inputDuracao.value = servico.duracao;

    // Reseta o input de arquivo (limpa seleção anterior)
    if (inputFile) inputFile.value = '';

    // Carrega a foto atual no preview
    if (previewImg) {
        previewImg.src = (servico.imagem && servico.imagem.trim() !== "") 
            ? servico.imagem 
            : 'https://cdn-icons-png.flaticon.com/512/100/100465.png';
    }

    modal.style.display = 'flex';
}
/**
 * Função simples para fechar o modal
 */
function fecharModal() {
    const modal = document.getElementById('modal-editar-servico');
    if (modal) {
        modal.classList.remove('active');
        modal.style.display = 'none';
    }
}
/**
 * Envia um novo serviço para o banco de dados
 */
async function adicionarNovoServico() {
    const nomeInput = document.getElementById('new-service-name');
    const precoInput = document.getElementById('new-service-price');
    const duracaoInput = document.getElementById('new-service-duration');
    const fotoInput = document.getElementById('new-service-img');

    const nome = nomeInput.value.trim();
    const preco = precoInput.value.trim();
    const duracao = duracaoInput.value.trim();

    if (!nome || !preco || !duracao) {
        alert("⚠️ Preencha todos os campos!");
        return;
    }

    const formData = new FormData();
    formData.append('nome', nome);
    formData.append('preco', preco);
    formData.append('duracao', duracao);

    if (fotoInput && fotoInput.files.length > 0) {
        formData.append('foto', fotoInput.files[0]);
    }

    // --- LOGICA DE ENVIO ATUALIZADA ---
    try {
        const response = await fetch('API/add_servico.php', {
            method: 'POST',
            body: formData,
            // ESSENCIAL para SaaS: Envia os cookies de sessão para o PHP
            credentials: 'include' 
        });

        // Se o servidor retornar 401, a sessão caiu ou não existe
        if (response.status === 401) {
            alert("❌ Sessão expirada ou não autorizada. Por favor, faça login novamente.");
            window.location.href = 'login.php'; // Altere para sua página de login
            return;
        }

        const data = await response.json();

        if (data.success) {
            alert("✅ Serviço adicionado!");
            
            // Reset de Campos
            nomeInput.value = '';
            precoInput.value = '';
            duracaoInput.value = '';
            if (fotoInput) fotoInput.value = ''; 
            
            const previewImg = document.getElementById('preview-novo-servico');
            if (previewImg) {
                previewImg.src = 'https://cdn-icons-png.flaticon.com/512/100/100465.png';
            }

            // Atualiza a lista na tela
            renderAdminServices();
        } else {
            alert("❌ Erro do Servidor: " + data.message);
        }

    } catch (err) {
        console.error("Erro crítico na requisição:", err);
        alert("Erro de conexão. Verifique se o servidor está rodando.");
    }
}

/**
 * Salva as alterações de um serviço existente
 */
function salvarEdicao() {
    const id = document.getElementById('edit-service-id').value;
    const nome = document.getElementById('edit-service-name').value;
    const preco = document.getElementById('edit-service-price').value;
    const duracao = document.getElementById('edit-service-duration').value;
    const fotoInput = document.getElementById('edit-service-img');

    if (!id || !nome) {
        alert("⚠️ Nome e ID são obrigatórios.");
        return;
    }

    const formData = new FormData();
    formData.append('id', id);
    formData.append('nome', nome);
    formData.append('preco', preco);
    formData.append('duracao', duracao);

    // Se o usuário escolheu uma NOVA foto no modal, anexa ela
    if (fotoInput && fotoInput.files.length > 0) {
        formData.append('foto', fotoInput.files[0]);
    }

    fetch('API/update_servico.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert("✅ Serviço atualizado com sucesso!");
            fecharModal();
            renderAdminServices(); // Recarrega a lista
        } else {
            alert("❌ Erro ao atualizar: " + data.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert("Erro de conexão com o servidor.");
    });
}

/**
 * Exclui um serviço do sistema
 */
function excluirServico(id) {
    if (!confirm("Deseja realmente remover este serviço?")) return;

    const formData = new FormData();
    formData.append('id', id);

    // AJUSTADO: Caminho para a pasta API
    fetch('API/remove_servico.php', {
        method: 'POST',
        body: formData
    })
        .then(res => {
            if (!res.ok) throw new Error('Erro na rede ou arquivo não encontrado');
            return res.json();
        })
        .then(data => {
            if (data.success) {
                renderAdminServices();
            } else {
                alert("Erro ao excluir: " + (data.message || "Erro desconhecido"));
            }
        })
        .catch(err => {
            console.error("Erro na requisição:", err);
            alert("Não foi possível conectar ao servidor.");
        });
}

function previewImage(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById(previewId).src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}document.addEventListener('DOMContentLoaded', () => {
    const adminList = document.getElementById('admin-services-list');
    const clientList = document.getElementById('services-list');

    // Se estiver no Painel Admin
    if (adminList) {
        console.log("🛠️ Carregando serviços para o Admin...");
        renderAdminServices();
    } 
    
    // Se estiver na Página de Agendamento do Cliente
    else if (clientList) {
        console.log("📱 Carregando serviços para o Cliente...");
        renderClientServices();
    }
});