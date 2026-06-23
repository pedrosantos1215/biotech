<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$conn = new mysqli('localhost', 'root', '', 'biotech');
$conn->set_charset('utf8mb4');

// AJAX ENDPOINT: Processa o chat LOCALMENTE (Sem chamadas externas / Sem API Key)
if (isset($_GET['ajax_chat'])) {
    header('Content-Type: application/json');
    $inputData = json_decode(file_get_contents('php://input'), true);
    $pergunta = isset($inputData['pergunta']) ? trim(mb_strtolower($inputData['pergunta'], 'UTF-8')) : '';

    if (empty($pergunta)) {
        echo json_encode(['resposta' => 'Por favor, digite uma dúvida válida.']);
        exit;
    }

    // Base de Conhecimento Local: O robô analisa palavras-chave na pergunta do fazendeiro
    $respostaLocal = "";

    if (strpos($pergunta, 'olá') !== false || strpos($pergunta, 'oi') !== false || strpos($pergunta, 'bom dia') !== false || strpos($pergunta, 'boa tarde') !== false) {
        $respostaLocal = "Olá! Sou o assistente virtual da Biotech. Estou aqui para ajudar você no manejo da sua fazenda. Você pode me perguntar sobre previsões de safra, estimativa de lucros ou dicas de manejo agrícola!";
    } 
    elseif (strpos($pergunta, 'lucro') !== false || strpos($pergunta, 'financeiro') !== false || strpos($pergunta, 'faturamento') !== false || strpos($pergunta, 'dinheiro') !== false) {
        $respostaLocal = "Para analisar e projetar seus lucros de forma precisa, acesse o nosso menu **💰 Financeiro** na barra lateral. Lá você consegue lançar seus custos operacionais (sementes, defensivos, combustível) e confrontar com a estimativa de venda da saca para ver sua margem real líquida.";
    } 
    elseif (strpos($pergunta, 'safra') !== false || strpos($pergunta, 'previsão') !== false || strpos($pergunta, 'colheita') !== false || strpos($pergunta, 'render') !== false) {
        $respostaLocal = "A previsão de rendimento estimada para a região sul/sudeste nesta temporada indica boa estabilidade térmica. Para calcular a sua expectativa por hectare, multiplique a quantidade de sementes germinadas por metro linear pelo peso médio de grãos esperado. Certifique-se de manter o monitoramento de pragas em dia!";
    } 
    elseif (strpos($pergunta, 'milho') !== false) {
        $respostaLocal = "O cultivo do milho exige atenção especial ao nitrogênio na fase de desenvolvimento foliar e controle rigoroso da lagarta-do-cartucho. O espaçamento ideal recomendado varia entre 45cm a 50cm entre linhas para otimizar a captação de luz solar e nutrientes.";
    } 
    elseif (strpos($pergunta, 'soja') !== false) {
        $respostaLocal = "Para a soja, o monitoramento de umidade do solo no período de floração e enchimento de grãos é crítico. Fique atento ao manejo da ferrugem asiática utilizando defensivos preventivos caso o clima da sua região apresente chuvas constantes seguidas de calor.";
    } 
    elseif (strpos($pergunta, 'manejo') !== false || strpos($pergunta, 'praga') !== false || strpos($pergunta, 'doença') !== false) {
        $respostaLocal = "O manejo integrado de pragas (MIP) do Biotech recomenda vistorias semanais nos talhões. Se identificar focos iniciais, isole a área para aplicação localizada, reduzindo custos com defensivos e protegendo a microbiota benéfica do solo.";
    } 
    elseif (strpos($pergunta, 'ajuda') !== false || strpos($pergunta, 'o que você faz') !== false || strpos($pergunta, 'recursos') !== false) {
        $respostaLocal = "Como assistente Biotech, posso orientar você sobre tópicos de: \n• 🌾 Dicas de plantio (Milho, Soja, etc.)\n• 💰 Onde gerenciar lucros e custos\n• 📊 Boas práticas de manejo integrado contra pragas.\n\nO que gostaria de avaliar na sua propriedade agora?";
    } 
    else {
        // Resposta padrão caso ele digite algo que não mapeamos
        $respostaLocal = "Compreendo a sua dúvida sobre o gerenciamento agrícola. Para te dar uma resposta exata baseada nos dados reais da sua propriedade, recomendo verificar o preenchimento das suas culturas nesta tela ou lançar as movimentações no menu correspondente. Se preferir, tente reformular a pergunta usando palavras como 'safra', 'lucro', 'milho' ou 'manejo'.";
    }

    echo json_encode(['resposta' => $respostaLocal]);
    exit;
}

$idUsuarioLogado = $_SESSION['usuario_id'];
$nomeUsuario = "Usuário";
$iniciais = "US";

$stmtUser = $conn->prepare("SELECT nome FROM usuarios WHERE id = ?"); 
if ($stmtUser) {
    $stmtUser->bind_param("i", $idUsuarioLogado);
    $stmtUser->execute();
    $resUser = $stmtUser->get_result();
    if ($rowUser = $resUser->fetch_assoc()) {
        $nomeUsuario = $rowUser['nome'];
        
        $nomes = explode(" ", trim($nomeUsuario));
        $iniciais = strtoupper(substr($nomes[0], 0, 1));
        if (count($nomes) > 1) {
            $iniciais .= strtoupper(substr(end($nomes), 0, 1));
        }
    }
    $stmtUser->close();
}

$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'cadastrar') {
        $nome = trim($_POST['nome']);
        $tipo = trim($_POST['tipo']);

        if ($nome !== '') {
            $stmt = $conn->prepare("INSERT INTO cultura (nome, tipo) VALUES (?, ?)");
            $stmt->bind_param("ss", $nome, $tipo);
            $stmt->execute();
            $stmt->close();
        }

        header("Location: cultura.php?msg=adicionada");
        exit;
    }

    if ($acao === 'editar') {
        $id = (int) $_POST['idCultura'];
        $nome = trim($_POST['nome']);
        $tipo = trim($_POST['tipo']);

        $stmt = $conn->prepare("UPDATE cultura SET nome = ?, tipo = ? WHERE idCultura = ?");
        $stmt->bind_param("ssi", $nome, $tipo, $id);
        $stmt->execute();
        $stmt->close();

        header("Location: cultura.php?msg=editada");
        exit;
    }

    if ($acao === 'excluir') {
        $id = (int) $_POST['idCultura'];

        $stmt = $conn->prepare("DELETE FROM cultura WHERE idCultura = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        header("Location: cultura.php?msg=excluida");
        exit;
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'adicionada') $mensagem = '✅ Cultura adicionada com sucesso!';
    if ($_GET['msg'] === 'editada')    $mensagem = '✅ Cultura editada com sucesso!';
    if ($_GET['msg'] === 'excluida')   $mensagem = '🗑️ Excluído com sucesso!';
}

$culturas = [];
$r = $conn->query("SELECT * FROM cultura ORDER BY nome");

while ($row = $r->fetch_assoc()) {
    $culturas[] = $row;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Culturas | Biotech</title>
<link rel="stylesheet" href="fazenda.css">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  .sidebar {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
  }

  .sidebar-footer {
    padding: 24px;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
    margin-top: auto;
  }

  .user-chip {
    display: flex;
    align-items: center;
    gap: 14px;
  }

  .user-chip .avatar {
    width: 44px;
    height: 44px;
    background-color: #5ca93c;
    color: #0b160c;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 15px;
    font-family: 'Outfit', sans-serif;
  }

  .user-info-text {
    display: flex;
    flex-direction: column;
  }

  .user-chip .user-name {
    color: #ffffff;
    font-size: 16px;
    font-weight: 500;
    font-family: 'DM Sans', sans-serif;
    line-height: 1.2;
  }

  .user-chip .user-role {
    color: #566b5c;
    font-size: 13px;
    font-weight: 400;
    font-family: 'DM Sans', sans-serif;
    margin-top: 2px;
  }

  .toast {
    position: fixed;
    top: 24px;
    right: 24px;
    background: #1e3a1e;
    color: #6fcf6f;
    border: 1px solid #4caf50;
    border-radius: 10px;
    padding: 14px 24px;
    font-size: 15px;
    font-weight: 500;
    z-index: 9999;
    box-shadow: 0 4px 20px rgba(0,0,0,0.4);
    animation: fadeInOut 3.5s forwards;
  }

  @keyframes fadeInOut {
    0%   { opacity: 0; transform: translateY(-10px); }
    10%  { opacity: 1; transform: translateY(0); }
    80%  { opacity: 1; }
    100% { opacity: 0; transform: translateY(-10px); }
  }

  .modal-excluir {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(4px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 10000;
  }

  .modal-excluir-box {
    background: #111a14;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
    padding: 32px;
    width: 100%;
    max-width: 400px;
    text-align: center;
    box-shadow: 0 10px 30px rgba(0,0,0,0.5);
  }

  .modal-excluir-box h3 {
    color: #ffffff;
    font-family: 'Outfit', sans-serif;
    font-size: 20px;
    margin-bottom: 12px;
    font-weight: 600;
  }

  .modal-excluir-box p {
    color: #8fa095;
    font-family: 'DM Sans', sans-serif;
    font-size: 15px;
    margin-bottom: 24px;
  }

  .modal-excluir-box .botoes {
    display: flex;
    gap: 12px;
    justify-content: center;
  }

  .modal-excluir-box .btn-confirmar {
    background: #e74c3c;
    color: #fff;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.2s;
  }

  .modal-excluir-box .btn-confirmar:hover {
    background: #c0392b;
  }

  .modal-excluir-box .btn-cancelar {
    background: transparent;
    color: #8fa095;
    border: 1px solid rgba(255, 255, 255, 0.1);
    padding: 10px 20px;
    border-radius: 8px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
  }

  .modal-excluir-box .btn-cancelar:hover {
    background: rgba(255, 255, 255, 0.05);
    color: #fff;
  }

  .chatbot-container {
    position: fixed;
    bottom: 24px;
    right: 24px;
    width: 380px;
    height: 520px;
    background: #111a14;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.5);
    display: none;
    flex-direction: column;
    z-index: 9999;
    overflow: hidden;
  }

  .chatbot-header {
    background: #16241c;
    padding: 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
  }

  .chatbot-header h4 {
    color: #ffffff;
    font-family: 'Outfit', sans-serif;
    margin: 0;
    font-size: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .chatbot-close {
    background: transparent;
    border: none;
    color: #8fa095;
    font-size: 18px;
    cursor: pointer;
  }

  .chatbot-messages {
    flex: 1;
    padding: 16px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  .chat-msg {
    max-width: 85%;
    padding: 12px 16px;
    border-radius: 12px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    line-height: 1.5;
    word-wrap: break-word;
    white-space: pre-line; /* Permite que quebras de linha (\n) apareçam na tela corretamente */
  }

  .chat-msg.bot {
    background: #16241c;
    color: #e2e8f0;
    align-self: flex-start;
    border-bottom-left-radius: 2px;
    border: 1px solid rgba(255, 255, 255, 0.03);
  }

  .chat-msg.user {
    background: #5ca93c;
    color: #0b160c;
    align-self: flex-end;
    border-bottom-right-radius: 2px;
    font-weight: 500;
  }

  .chatbot-input-area {
    padding: 14px;
    background: #16241c;
    display: flex;
    gap: 8px;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
  }

  .chatbot-input-area input {
    flex: 1;
    background: #111a14;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 8px;
    padding: 10px 14px;
    color: #fff;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    outline: none;
  }

  .chatbot-input-area button {
    background: #5ca93c;
    color: #0b160c;
    border: none;
    border-radius: 8px;
    padding: 10px 16px;
    font-weight: bold;
    cursor: pointer;
    transition: background 0.2s;
  }

  .chatbot-input-area button:hover {
    background: #4e9231;
  }

  .typing-indicator {
    display: flex;
    gap: 4px;
    padding: 4px 8px;
    align-items: center;
  }

  .typing-indicator span {
    width: 6px;
    height: 6px;
    background: #8fa095;
    border-radius: 50%;
    animation: bounce 1.4s infinite ease-in-out both;
  }

  .typing-indicator span:nth-child(1) { animation-delay: -0.32s; }
  .typing-indicator span:nth-child(2) { animation-delay: -0.16s; }

  @keyframes bounce {
    0%, 80%, 100% { transform: scale(0); }
    40% { transform: scale(1.0); }
  }
</style>
</head>

<body>

<?php if ($mensagem): ?>
  <div class="toast" id="toast"><?= $mensagem ?></div>
  <script>
    setTimeout(() => {
      const t = document.getElementById('toast');
      if (t) t.remove();
    }, 3500);
  </script>
<?php endif; ?>

<aside class="sidebar">
  <div>
    <div class="logo">
      <a href="layout.html">
        <img src="logo2 (1).png" alt="Biotech">
      </a>
    </div>

    <nav>
      <a href="dashboard.php" class="nav-item"><span class="nav-icon">🏠</span> Dashboard</a>
      <a href="cultura.php" class="nav-item active"><span class="nav-icon">🌾</span> Culturas</a>
      <a href="financeiro.php" class="nav-item"><span class="nav-icon">💰</span> Financeiro</a>
      <a href="#" class="nav-item"><span class="nav-icon">📦</span> Estoque</a>
      <a href="plantio.php" class="nav-item"><span class="nav-icon">🗺️</span> Plantio</a>
      <a href="producao.php" class="nav-item"><span class="nav-icon">📊</span> Produção</a>
  
    </nav>
  </div>

  <div class="sidebar-footer">
    <div class="user-chip">
      <div class="avatar"><?= htmlspecialchars($iniciais) ?></div>
      <div class="user-info-text">
        <div class="user-name"><?= htmlspecialchars($nomeUsuario) ?></div>
        <div class="user-role">Proprietário</div>
      </div>
    </div>
  </div>
</aside>

<main class="main">

  <div class="page-header">
    <div>
      <div class="greeting">GESTÃO AGRÍCOLA</div>
      <div class="page-title">Culturas <span>Cadastradas</span></div>
    </div>

    <div class="header-actions">
      <button class="btn btn-primary" onclick="abrirModal()">+ Nova Cultura</button>
      <a href="dashboard.php" class="btn btn-outline">Voltar</a>
    </div>
  </div>

  <div class="card">
    <div class="card-title">🌱 Lista de Culturas</div>

    <?php if ($culturas): ?>
      <?php foreach ($culturas as $c): ?>
        <div class="culture-row">
          <div>
            <strong><?= htmlspecialchars($c['nome']) ?></strong>
            <p><?= htmlspecialchars($c['tipo'] ?? 'Sem tipo') ?></p>
          </div>

          <div class="culture-actions">
            <button 
              class="btn btn-outline"
              onclick="editarCultura(
                '<?= $c['idCultura'] ?>',
                '<?= htmlspecialchars($c['nome'], ENT_QUOTES) ?>',
                '<?= htmlspecialchars($c['tipo'], ENT_QUOTES) ?>'
              )">
              Editar
            </button>

            <button class="btn btn-logout" type="button" onclick="confirmarExclusao('<?= $c['idCultura'] ?>')">Excluir</button>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p style="color:var(--muted);">Nenhuma cultura cadastrada.</p>
    <?php endif; ?>
  </div>

</main>

<div class="modal-cultura" id="modalCultura">
  <div class="modal-box">
    <h2 id="modalTitulo">Nova Cultura</h2>

    <form method="POST" action="cultura.php">
      <input type="hidden" name="acao" id="acao" value="cadastrar">
      <input type="hidden" name="idCultura" id="idCultura">

      <label>Nome da cultura</label>
      <input type="text" name="nome" id="nome" placeholder="Ex: Milho" required>

      <label>Tipo</label>
      <input type="text" name="tipo" id="tipo" placeholder="Ex: Cereal">

      <div class="acoes">
        <button type="submit">Salvar</button>
        <button type="button" onclick="fecharModal()">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-excluir" id="modalExcluir">
  <div class="modal-box modal-excluir-box">
    <h3>Confirmar Exclusão</h3>
    <p>Deseja realmente excluir esta cultura? Esta ação não poderá ser desfeita.</p>
    
    <form method="POST" action="cultura.php" id="formExcluir">
      <input type="hidden" name="acao" value="excluir">
      <input type="hidden" name="idCultura" id="idExcluirCultura">
      
      <div class="botoes">
        <button type="button" class="btn-cancelar" onclick="fecharModalExcluir()">Cancelar</button>
        <button type="submit" class="btn-confirmar">Excluir</button>
      </div>
    </form>
  </div>
</div>



<script>
function abrirModal() {
    document.getElementById('modalTitulo').textContent = 'Nova Cultura';
    document.getElementById('acao').value = 'cadastrar';
    document.getElementById('idCultura').value = '';
    document.getElementById('nome').value = '';
    document.getElementById('tipo').value = '';
    document.getElementById('modalCultura').style.display = 'flex';
}

function fecharModal() {
    document.getElementById('modalCultura').style.display = 'none';
}

function editarCultura(id, nome, tipo) {
    document.getElementById('modalTitulo').textContent = 'Editar Cultura';
    document.getElementById('acao').value = 'editar';
    document.getElementById('idCultura').value = id;
    document.getElementById('nome').value = nome;
    document.getElementById('tipo').value = tipo;
    document.getElementById('modalCultura').style.display = 'flex';
}

function confirmarExclusao(id) {
    document.getElementById('idExcluirCultura').value = id;
    document.getElementById('modalExcluir').style.display = 'flex';
}

function fecharModalExcluir() {
    document.getElementById('modalExcluir').style.display = 'none';
}



function checarEnter(event) {
    if (event.key === 'Enter') {
        enviarMensagem();
    }
}

async function enviarMensagem() {
    const input = document.getElementById('chatInput');
    const texto = input.value.trim();
    if (!texto) return;

    const chatMsgs = document.getElementById('chatMsgs');
    
    const msgUser = document.createElement('div');
    msgUser.className = 'chat-msg user';
    msgUser.textContent = texto;
    chatMsgs.appendChild(msgUser);
    
    input.value = '';
    chatMsgs.scrollTop = chatMsgs.scrollHeight;

    // Pequeno delay de resposta simulado (500ms) para dar um efeito natural de digitação
    const msgBotLoading = document.createElement('div');
    msgBotLoading.className = 'chat-msg bot';
    msgBotLoading.id = 'loadingBot';
    msgBotLoading.innerHTML = `<div class="typing-indicator"><span></span><span></span><span></span></div>`;
    chatMsgs.appendChild(msgBotLoading);
    chatMsgs.scrollTop = chatMsgs.scrollHeight;

    try {
        const resposta = await fetch('cultura.php?ajax_chat=1', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pergunta: texto })
        });
        
        const json = await resposta.json();
        msgBotLoading.remove();

        const msgBot = document.createElement('div');
        msgBot.className = 'chat-msg bot';
        msgBot.innerHTML = json.resposta; // Permite renderizar as quebras de linha e negritos locais
        chatMsgs.appendChild(msgBot);
    } catch (error) {
        msgBotLoading.remove();
        const msgBotError = document.createElement('div');
        msgBotError.className = 'chat-msg bot';
        msgBotError.textContent = "Erro interno ao processar a resposta.";
        chatMsgs.appendChild(msgBotError);
    }
    chatMsgs.scrollTop = chatMsgs.scrollHeight;
}
</script>

</body>
</html>