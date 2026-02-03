<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Admin | Gestão de Agendamentos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="cadastro.css">
</head>
<body>

    <main class="auth-wrapper">
        
        <section id="section-login" class="auth-card active">
            <div class="text-center mb-5">
                <h1 class="highlight-text">BEM-VINDO</h1>
                <p class="text-muted">Acesse a gestão do seu estabelecimento</p>
            </div>

            <form id="formLogin">
                <div class="input-group">
                    <label>E-mail de Acesso</label>
                    <input type="email" name="email" placeholder="seu@email.com" required>
                </div>
                <div class="input-group">
                    <label>Senha</label>
                    <input type="password" name="senha" placeholder="••••••••" required>
                </div>
              <button type="button" onclick="fazerLogin()" class="btn-save">
              ENTRAR NO PAINEL <i class="fa-solid fa-arrow-right-to-bracket"></i>
            </button>
            </form>

            <div class="text-center mt-10">
                <small>Novo por aqui? <a href="javascript:void(0)" onclick="switchAuth('section-cadastro')" class="link-emerald">Cadastrar meu negócio</a></small>
            </div>
        </section>

        <section id="section-cadastro" class="auth-card">
            <div class="text-center mb-5">
                <h1 class="highlight-text">CRIAR CONTA</h1>
                <p class="text-muted">Digitalize seus agendamentos agora</p>
            </div>

            <form id="formCadastro">
                <div class="input-group">
                    <label>Nome do Estabelecimento</label>
                    <input type="text" name="nome" placeholder="Ex: Clínica Saúde ou Studio Design" required>
                </div>
                <div class="input-group">
                    <label>E-mail Corporativo</label>
                    <input type="email" name="email" placeholder="contato@empresa.com" required>
                </div>
                <div class="input-group">
                    <label>Senha Administrativa</label>
                    <input type="password" name="senha" placeholder="••••••••" required>
                </div>
                <button type="button" onclick="switchAuth('section-planos')" class="btn-save">
                    CONTINUAR <i class="fa-solid fa-chevron-right"></i>
                </button>
            </form>

            <div class="text-center mt-10">
                <small>Já possui conta? <a href="javascript:void(0)" onclick="switchAuth('section-login')" class="link-emerald">Fazer Login</a></small>
            </div>
        </section>

        <section id="section-planos" class="auth-card plan-selection">
            <div class="text-center mb-10">
                <h1 class="highlight-text">PLANOS DE CRESCIMENTO</h1>
                <p class="text-muted">Selecione o modelo ideal para sua operação</p>
            </div>

            <div class="pricing-grid">
                <div class="pricing-item">
                    <h3>Degustação</h3>
                    <div class="price-display">R$ 0</div>
                    <p>7 dias para explorar todas as ferramentas de agendamento.</p>
                    <button class="btn-save btn-outline" onclick="finalizar('trial')">INICIAR TESTE</button>
                </div>

                <div class="pricing-item featured">
                    <h3>Profissional</h3>
                    <div class="price-display">R$ 35<span>/mês</span></div>
                    <p>Gestão ilimitada e suporte para o seu negócio escalar.</p>
                    <button class="btn-save btn-emerald" onclick="finalizar('mensal')">ASSINAR AGORA</button>
                </div>
            </div>
        </section>

    </main>

    <script src="js/cadastro.js"></script>
</body>
</html>