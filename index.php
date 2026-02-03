<?php
require_once "API/db.php";

// 1. Captura o slug da URL
$slug = $_GET['b'] ?? null;

if (!$slug) {
    die("Erro: Link de agendamento inválido.");
}

// 2. Busca os dados da barbearia no banco
$stmt = $conn->prepare("SELECT * FROM estabelecimentos WHERE slug = ? LIMIT 1");
$stmt->bind_param("s", $slug);
$stmt->execute();
$dados = $stmt->get_result()->fetch_assoc();

if (!$dados) {
    die("Erro: Esta barbearia não foi encontrada.");
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link rel="icon" href="data:,">
    <title>Barbearia NK do Corte</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="app-container">
        <header id="dynamic-hero" class="hero-banner"
            style="background-image: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)), url('https://i.pinimg.com/1200x/07/34/78/0734787448e3f9757244bcbf3071068a.jpg');">
        </header>

        <main class="main-content">
            <div class="logo-wrapper">
                <div class="logo-container">
                    <img id="logo-barbearia" src="" alt="Logo Barbearia" style="display: none;">
                    <div id="logo-placeholder" class="logo-placeholder">
                        <i class="fa-solid fa-scissors"></i>
                    </div>
                </div>
                <span class="info-text">Você esta agendando com </span>
                <h1 id="nome-barbearia">SEU ESTABELECIMENTO</h1>
            </div>

            <div id="home" class="view">
                <button type="button" id="btn-login" class="btn btn-dark">
                    <i class="fa-regular fa-user"></i> Já sou cliente
                </button>
                <button type="button" id="btn-register" class="btn btn-outline">
                    <i class="fa-solid fa-user-plus"></i> Primeiro Atendimento
                </button>
            </div>

            <div id="login" class="view hidden">
                <button type="button" class="btn-back">← Voltar</button>
                <h3>Acessar minha conta</h3>
                <div class="form-group">
                    <label>Seu Nome</label>
                    <input type="text" id="login-nome" placeholder="Digite seu nome exatamente como cadastrado">
                </div>
                <div class="form-group">
                    <label>Telefone / WhatsApp</label>
                    <div class="phone-container">
                        <select id="login-ddd">
                            <option value="88">88</option>
                            <option value="85">85</option>
                            <option value="11">11</option>
                        </select>
                        <input type="tel" id="login-telefone" inputmode="numeric" placeholder="99999-9999">
                    </div>
                </div>
                <button type="button" id="btn-login-confirm" class="btn btn-dark">Entrar</button>
            </div>

            <div id="register" class="view hidden">
                <button type="button" class="btn-back">← Voltar</button>
                <h3>Criar Cadastro</h3>
                <div class="form-group">
                    <label for="register-nome">Nome e sobrenome</label>
                    <input type="text" id="register-nome" placeholder="Digite seu nome">
                </div>
                <div class="form-group">
                    <label for="register-telefone">Telefone / WhatsApp</label>
                    <div class="phone-container">
                        <select id="register-ddd">
                            <option value="88">88</option>
                            <option value="85">85</option>
                            <option value="11">11</option>
                        </select>
                        <input type="tel" id="register-telefone" inputmode="numeric" placeholder="99999-9999">
                    </div>
                </div>
                <button type="button" id="btn-register-continue" class="btn btn-dark">Continuar</button>
            </div>

            <div id="view-dashboard" class="view hidden">
                <div style="text-align: center; margin-bottom: 30px;">
                    <h2 style="font-size: 1.5rem; margin-bottom: 5px;">Seja bem vindo(a) <span
                            id="user-name-display">...</span></h2>
                    <p style="color: var(--text-muted); font-size: 0.9rem;">O que você deseja fazer?</p>
                </div>
                <button type="button" id="btn-ir-agendar" class="btn btn-dark">
                    <i class="fa-regular fa-calendar-plus"></i> Realizar agendamento
                </button>
                <button type="button" id="btn-ver-meus-agendamentos" class="btn btn-outline">
                    <i class="fa-solid fa-clock-rotate-left"></i> Ver meus agendamentos
                </button>
                <button type="button" class="btn-back" id="btn-logout">← Sair da conta</button>
            </div>

            <div id="calendar" class="view hidden">
                <button type="button" class="btn-back">← Voltar</button>
                <h2 class="page-title">Agende seu atendimento</h2>
                <div class="calendar-card">
                    <div class="month-row">
                        <button type="button" id="prev-week" class="btn-nav"><i
                                class="fa-solid fa-chevron-left"></i></button>
                        <div class="date-info">
                            <span id="day-name-display">Selecione o dia</span>
                            <strong id="month-year">...</strong>
                        </div>
                        <button type="button" id="next-week" class="btn-nav"><i
                                class="fa-solid fa-chevron-right"></i></button>
                    </div>
                    <div class="days-wrapper">
                        <div class="days-list" id="days-list"></div>
                    </div>
                </div>
                <div class="services-section">
                    <h3>Serviços Disponíveis</h3>
                    <p class="section-subtitle">Selecione o que deseja realizar</p>

                    <div id="services-list" class="services-column"></div>
                    <div id="modal-zoom" class="modal-zoom-overlay" onclick="fecharZoom()">
                        <span class="fechar-zoom">&times;</span>
                        <img id="img-ampliada" src="" alt="Imagem Ampliada">
                    </div>
                </div>

                <button type="button" id="btn-ir-para-horarios" class="btn-confirm-agendamento">Ver horários
                    disponíveis</button>
            </div>

            <div id="times-view" class="view hidden">
                <button type="button" id="btn-voltar-passo" class="btn-back"><i class="fa-solid fa-chevron-left"></i>
                    Voltar para serviços</button>
                <div class="times-section">
                    <h3><i class="fa-solid fa-clock"></i> Escolha o Horário</h3>
                    <div class="times-grid" id="times-list"></div>
                </div>
                <button type="button" id="btn-finalizar" class="btn-confirm-agendamento" onclick="enviarAgendamento()">Confirmar Agendamento</button>
            </div>

            <div id="view-meus-agendamentos" class="view hidden">
                <button type="button" class="btn-back">← Voltar</button>
                <div class="meus-agendamentos-header">
                    <h3><i class="fa-solid fa-list-check"></i> Meus Agendamentos</h3>
                </div>
                <div id="lista-meus-agendamentos" class="agendamentos-container">
                    <p class="empty-msg">Carregando seus horários...</p>
                </div>
            </div>

            <div id="success-popup" class="success-popup-container hidden">
                <div class="success-popup-content">
                    <i class="fa-regular fa-circle-check success-icon"></i>
                    <p id="success-message">Ação realizada com sucesso!</p>
                </div>
            </div>
        </main>
    </div>

    <script src="js/cliente-core.js"></script>
    <script src="js/cliente-api.js"></script>
    <script src="js/cliente-agenda.js"></script>
 
</body>

</html>