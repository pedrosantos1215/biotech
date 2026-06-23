<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php?erro=Sessão+expirada.+Faça+login+novamente.');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = new mysqli('localhost', 'root', '', 'biotech');
$conn->set_charset('utf8mb4');

$uid = (int) $_SESSION['usuario_id'];

function tabelaExiste($conn, $tabela) {
    $tabela = $conn->real_escape_string($tabela);
    $r = $conn->query("SHOW TABLES LIKE '$tabela'");
    return $r && $r->num_rows > 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_cultura'])) {
    $nome = trim($_POST['nome_cultura'] ?? '');
    $tipo = trim($_POST['tipo_cultura'] ?? '');

    if ($nome !== '') {
        $stmt = $conn->prepare("INSERT INTO cultura (nome, tipo) VALUES (?, ?)");
        $stmt->bind_param("ss", $nome, $tipo);
        $stmt->execute();

        header("Location: dashboard.php");
        exit;
    }
}

$stmt = $conn->prepare("SELECT nome, email, telefone FROM usuarios WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $uid);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();

$nomeUsuario = $usuario['nome'] ?? 'Usuário';

$stmt = $conn->prepare("SELECT * FROM fazenda WHERE idUsuario = ? LIMIT 1");
$stmt->bind_param("i", $uid);
$stmt->execute();
$fazenda = $stmt->get_result()->fetch_assoc();

$idFazenda = $fazenda['idFazenda'] ?? 0;

$culturas = [];
$r = $conn->query("SELECT idCultura, nome, tipo FROM cultura ORDER BY nome");
while ($row = $r->fetch_assoc()) {
    $culturas[] = $row;
}

$areaPlantada = 0;
$qtdPlantios = 0;

if ($idFazenda && tabelaExiste($conn, 'plantio')) {
    $stmt = $conn->prepare("SELECT SUM(areaPlantada) total, COUNT(*) qtd FROM plantio WHERE idFazenda = ?");
    $stmt->bind_param("i", $idFazenda);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    $areaPlantada = $res['total'] ?? 0;
    $qtdPlantios = $res['qtd'] ?? 0;
}

$totalReceitas = 0;
$totalDespesas = 0;
$saldoFinanceiro = 0;
$pendentes = 0;
$receitaMes = 0;
$despesaMes = 0;

if ($idFazenda && tabelaExiste($conn, 'financeiro')) {
    $stmt = $conn->prepare("SELECT * FROM financeiro WHERE idFazenda = ?");
    $stmt->bind_param("i", $idFazenda);
    $stmt->execute();
    $fin = $stmt->get_result();

    while ($f = $fin->fetch_assoc()) {
        $valor = (float)($f['valortotal'] ?? 0);

        if (($f['tipo'] ?? '') === 'receita') {
            $totalReceitas += $valor;
        } else {
            $totalDespesas += $valor;
        }

        if (($f['statuspag'] ?? '') === 'pendente') {
            $pendentes += $valor;
        }

        if (!empty($f['dataMovimento']) && date('m/Y', strtotime($f['dataMovimento'])) === date('m/Y')) {
            if (($f['tipo'] ?? '') === 'receita') {
                $receitaMes += $valor;
            } else {
                $despesaMes += $valor;
            }
        }
    }
}

$saldoFinanceiro = $totalReceitas - $totalDespesas;
$resultadoMes = $receitaMes - $despesaMes;

$estoque = [];
$totalEstoque = 0;
$valorEstoque = 0;
$baixoEstoque = 0;
$vencendo = 0;
$categoriasEstoque = [];

if ($idFazenda && tabelaExiste($conn, 'estoque_agricola')) {
    $stmt = $conn->prepare("SELECT * FROM estoque_agricola WHERE idFazenda = ? ORDER BY nome_item");
    $stmt->bind_param("i", $idFazenda);
    $stmt->execute();
    $r = $stmt->get_result();

    while ($e = $r->fetch_assoc()) {
        $estoque[] = $e;

        $qtd = (float)$e['quantidade_atual'];
        $custo = (float)$e['custo_unitario'];
        $valor = $qtd * $custo;

        $totalEstoque += $qtd;
        $valorEstoque += $valor;

        if ($qtd <= (float)$e['estoque_minimo']) {
            $baixoEstoque++;
        }

        if (!empty($e['validade'])) {
            $dias = (strtotime($e['validade']) - time()) / 86400;
            if ($dias >= 0 && $dias <= 30) {
                $vencendo++;
            }
        }

        $cat = $e['categoria'] ?: 'Outros';
        $categoriasEstoque[$cat] = ($categoriasEstoque[$cat] ?? 0) + $valor;
    }
} elseif (tabelaExiste($conn, 'estoque')) {
    $sql = "
    SELECT 
        e.quantidade AS quantidade_atual,
        e.validade,
        p.nome AS nome_item,
        p.preco AS custo_unitario,
        'Produtos' AS categoria,
        'un' AS unidade,
        0 AS estoque_minimo
    FROM estoque e
    JOIN produto p ON p.idProduto = e.idProduto
    ORDER BY e.validade ASC
    ";

    $r = $conn->query($sql);

    while ($e = $r->fetch_assoc()) {
        $estoque[] = $e;

        $qtd = (float)$e['quantidade_atual'];
        $custo = (float)$e['custo_unitario'];
        $valor = $qtd * $custo;

        $totalEstoque += $qtd;
        $valorEstoque += $valor;

        $categoriasEstoque['Produtos'] = ($categoriasEstoque['Produtos'] ?? 0) + $valor;
    }
}

$aproveitamentoArea = 0;
$areaTotal = (float)($fazenda['area_hectares'] ?? 0);

if ($areaTotal > 0) {
    $aproveitamentoArea = ($areaPlantada / $areaTotal) * 100;
}

$previsaoProximoMes = $saldoFinanceiro + $resultadoMes;

$partesNome = explode(' ', trim($nomeUsuario));
$iniciais = '';
foreach (array_slice($partesNome, 0, 2) as $parte) {
    if ($parte !== '') {
        $iniciais .= strtoupper($parte[0]);
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Dashboard | Biotech</title>
 <link rel="stylesheet" href="fazenda.css">
 <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700;800&family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>

<body>

<div id="modalCultura" class="modal-cultura">
    <div class="modal-box">
        <h2>Nova Cultura</h2>

        <form method="POST">
            <input type="hidden" name="salvar_cultura">

            <label>Nome da Cultura</label>
            <input type="text" name="nome_cultura" placeholder="Ex: Soja" required>

            <label>Tipo</label>
            <input type="text" name="tipo_cultura" placeholder="Ex: Grão, Hortaliça, Fruta">

            <div class="acoes">
                <button type="submit">Salvar</button>
                <button type="button" onclick="fecharCultura()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<aside class="sidebar">
    <div class="logo">
        <a href="dashboard.php">
            <img src="logo2 (1).png" alt="Biotech">
        </a>
    </div>

    <nav>
        <a href="dashboard.php" class="nav-item active">🏠 Dashboard</a>
        <a href="cultura.php" class="nav-item">🌾 Culturas</a>
        <a href="financeiro.php" class="nav-item">💰 Financeiro</a>
        <a href="estoque.php" class="nav-item">📦 Estoque</a>
        <a href="clima.php" class="nav-item">🌦️ Clima</a>
        <a href="plantio.php" class="nav-item">🗺️ Plantio</a>
        <a href="producao.php" class="nav-item">📊 Produção</a>
        <a href="#" class="nav-item">⚙️ Configurações</a>
    </nav>

  <div class="sidebar-footer">
    <div class="user-chip">
        <div class="avatar">
            <?= htmlspecialchars($iniciais) ?>
        </div>

        <div>
            <div class="user-name">
                <?= htmlspecialchars($nomeUsuario) ?>
            </div>

            <div class="user-role">
                Proprietário
            </div>
        </div>
    </div>
</div>

    
</aside>

<main class="main">

    <div class="page-header">
        <div>
            <div class="greeting" id="greetingText">Olá</div>
            <div class="page-title">Painel Geral da <span>Fazenda</span></div>
        </div>

        <div class="header-actions">
            <a href="producao.php" class="btn btn-outline">📋 Relatórios</a>
            <button class="btn btn-primary" onclick="abrirCultura()">+ Nova Cultura</button>
            <a href="logout.php" class="btn btn-logout">Sair</a>
        </div>
    </div>

    <div class="farm-banner">
        <div class="farm-icon">🚜</div>
        <div>
            <h2><?= htmlspecialchars($fazenda['nome'] ?? 'Fazenda não cadastrada') ?> <span class="badge-status">● Ativa</span></h2>

            <div class="farm-meta">
                <div>📍 <?= htmlspecialchars(($fazenda['cidade'] ?? '') . ', ' . ($fazenda['estado'] ?? '')) ?></div>
                <div>📐 Área total: <?= number_format($areaTotal, 2, ',', '.') ?> ha</div>
                <div>👤 Proprietário: <?= htmlspecialchars($nomeUsuario) ?></div>
            </div>
        </div>
    </div>

    <div class="section-label">Visão Geral Profissional</div>

   

        <div class="stat-card">
            <div class="stat-header"><div class="stat-label">Receitas Totais</div><div class="stat-icon">📈</div></div>
            <div class="stat-value">R$ <?= number_format($totalReceitas, 2, ',', '.') ?></div>
            <div class="stat-change">Entradas registradas</div>
        </div>

        <div class="stat-card">
            <div class="stat-header"><div class="stat-label">Despesas Totais</div><div class="stat-icon">📉</div></div>
            <div class="stat-value">R$ <?= number_format($totalDespesas, 2, ',', '.') ?></div>
            <div class="stat-change">Saídas registradas</div>
        </div>

        <div class="stat-card">
            <div class="stat-header"><div class="stat-label">Estoque Real</div><div class="stat-icon">📦</div></div>
            <div class="stat-value"><?= number_format($totalEstoque, 2, ',', '.') ?></div>
            <div class="stat-change">Quantidade total cadastrada</div>
        </div>

        

        <div class="stat-card">
            <div class="stat-header"><div class="stat-label">Culturas</div><div class="stat-icon">🌾</div></div>
            <div class="stat-value"><?= count($culturas) ?></div>
            <div class="stat-change">Culturas cadastradas</div>
        </div>

        <div class="stat-card">
            <div class="stat-header"><div class="stat-label">Área Plantada</div><div class="stat-icon">🌱</div></div>
            <div class="stat-value"><?= number_format($areaPlantada, 2, ',', '.') ?> ha</div>
            <div class="stat-change">Em produção</div>
        </div>

        <div class="stat-card">
            <div class="stat-header"><div class="stat-label">Aproveitamento</div><div class="stat-icon">📊</div></div>
            <div class="stat-value"><?= number_format($aproveitamentoArea, 1, ',', '.') ?>%</div>
            <div class="stat-change">Área plantada / área total</div>
        </div>

        <div class="stat-card">
            <div class="stat-header"><div class="stat-label">Plantios</div><div class="stat-icon">🗺️</div></div>
            <div class="stat-value"><?= $qtdPlantios ?></div>
            <div class="stat-change">Registros de plantio</div>
        </div>

        <div class="stat-card">
            <div class="stat-header"><div class="stat-label">Baixo Estoque</div><div class="stat-icon">⚠️</div></div>
            <div class="stat-value"><?= $baixoEstoque ?></div>
            <div class="stat-change">Itens precisam de reposição</div>
        </div>

        

    <div class="dashboard-grid">
        
           

            <?php if ($estoque): ?>
                <?php foreach (array_slice($estoque, 0, 7) as $e): ?>
                    <?php
                    $qtd = (float)$e['quantidade_atual'];
                    $min = (float)($e['estoque_minimo'] ?? 0);

                    $classe = 'status-ok';
                    $txt = 'Normal';

                    if ($min > 0 && $qtd <= $min) {
                        $classe = 'status-danger';
                        $txt = 'Repor';
                    } elseif ($min > 0 && $qtd <= $min * 1.5) {
                        $classe = 'status-alert';
                        $txt = 'Atenção';
                    }
                    ?>
                    <div class="row">
                        <div>
                            <strong>📦 <?= htmlspecialchars($e['nome_item']) ?></strong><br>
                            <small><?= htmlspecialchars($e['categoria']) ?> • <?= htmlspecialchars($e['unidade'] ?? 'un') ?></small>
                        </div>

                        <div style="text-align:right">
                            <strong><?= number_format($qtd, 2, ',', '.') ?></strong><br>
                            <small class="<?= $classe ?>"><?= $txt ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
               
            <?php endif; ?>
    </div>

    <div class="dashboard-grid">
        <div class="card">
            <div class="card-title">🌱 Culturas Cadastradas</div>

            <?php if ($culturas): ?>
                <?php foreach ($culturas as $c): ?>
                    <div class="row">
                        <div>
                            <strong>🌾 <?= htmlspecialchars($c['nome']) ?></strong><br>
                            <small><?= htmlspecialchars($c['tipo'] ?: 'Sem tipo') ?></small>
                        </div>
                        <span class="status-ok">Ativa</span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color:var(--muted)">Nenhuma cultura cadastrada.</p>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-title">🧠 Análise Geral da Fazenda</div>

            <p style="color:var(--muted);line-height:1.8">
                <?php if ($saldoFinanceiro >= 0): ?>
                    ✅ A fazenda está com saldo financeiro positivo.
                <?php else: ?>
                    ⚠️ A fazenda está com saldo financeiro negativo.
                <?php endif; ?>

                <br>

                <?php if ($baixoEstoque > 0): ?>
                    ⚠️ Existem itens abaixo do estoque mínimo. Reposição recomendada.
                <?php else: ?>
                    ✅ O estoque está equilibrado.
                <?php endif; ?>

                <br>

                <?php if ($aproveitamentoArea < 50): ?>
                    📌 A área plantada ainda pode ser melhor aproveitada.
                <?php else: ?>
                    🌱 A fazenda possui bom aproveitamento de área produtiva.
                <?php endif; ?>
            </p>

            <div class="progress">
                <div style="width:<?= min($aproveitamentoArea, 100) ?>%"></div>
            </div>
        </div>
    </div>

</main>

<script>
const h = new Date().getHours();

document.getElementById('greetingText').textContent =
h < 12 ? 'Bom dia' : h < 18 ? 'Boa tarde' : 'Boa noite';

function abrirCultura(){
    document.getElementById('modalCultura').style.display = 'flex';
}

function fecharCultura(){
    document.getElementById('modalCultura').style.display = 'none';
}

new Chart(document.getElementById('graficoEstoque'), {
    type: 'pie',
    data: {
        labels: <?= json_encode(array_keys($categoriasEstoque), JSON_UNESCAPED_UNICODE) ?>,
        datasets: [{
            data: <?= json_encode(array_values($categoriasEstoque)) ?>
        }]
    },
    options: {
        plugins: {
            legend: {
                labels: {
                    color: '#eef7ec'
                }
            }
        }
    }
});
</script>

</body>
</html>