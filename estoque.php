
<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = new mysqli('localhost', 'root', '', 'biotech');
$conn->set_charset('utf8mb4');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'novo') {
        $idProduto = (int) $_POST['idProduto'];
        $quantidade = (int) $_POST['quantidade'];
        $validade = $_POST['validade'];

        $stmt = $conn->prepare("
            INSERT INTO estoque (idProduto, quantidade, validade)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iis", $idProduto, $quantidade, $validade);
        $stmt->execute();
    }

    if ($acao === 'editar') {
        $idEstoque = (int) $_POST['idEstoque'];
        $quantidade = (int) $_POST['quantidade'];
        $validade = $_POST['validade'];

        $stmt = $conn->prepare("
            UPDATE estoque
            SET quantidade = ?, validade = ?
            WHERE idEstoque = ?
        ");
        $stmt->bind_param("isi", $quantidade, $validade, $idEstoque);
        $stmt->execute();
    }

    if ($acao === 'excluir') {
        $idEstoque = (int) $_POST['idEstoque'];

        $stmt = $conn->prepare("DELETE FROM estoque WHERE idEstoque = ?");
        $stmt->bind_param("i", $idEstoque);
        $stmt->execute();
    }

    header("Location: estoque.php");
    exit;
}

/* PRODUTOS PARA O SELECT */
$produtos = [];

$r = $conn->query("
    SELECT 
        p.idProduto,
        p.nome AS produto,
        p.preco,
        p.unidade,
        c.nome AS cultura
    FROM produto p
    INNER JOIN cultura c ON c.idCultura = p.idCultura
    ORDER BY p.nome
");

while ($p = $r->fetch_assoc()) {
    $produtos[] = $p;
}

/* ESTOQUE */
$estoque = [];
$totalItens = 0;
$valorTotal = 0;
$vencendo = 0;
$vencidos = 0;
$graficoLabels = [];
$graficoValores = [];

$r = $conn->query("
    SELECT 
        e.idEstoque,
        e.idProduto,
        e.quantidade,
        e.validade,

        p.nome AS produto,
        p.preco,
        p.unidade,

        c.nome AS cultura,
        c.tipo AS tipoCultura

    FROM estoque e
    INNER JOIN produto p ON p.idProduto = e.idProduto
    INNER JOIN cultura c ON c.idCultura = p.idCultura
    ORDER BY e.validade ASC
");

while ($row = $r->fetch_assoc()) {
    $estoque[] = $row;

    $qtd = (int) $row['quantidade'];
    $preco = (float) $row['preco'];

    $totalItens += $qtd;
    $valorTotal += $qtd * $preco;

    if (!empty($row['validade'])) {
        $dias = floor((strtotime($row['validade']) - time()) / 86400);

        if ($dias < 0) {
            $vencidos++;
        } elseif ($dias <= 30) {
            $vencendo++;
        }
    }

    $graficoLabels[] = $row['produto'];
    $graficoValores[] = $qtd;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Estoque | Biotech</title>
<link rel="stylesheet" href="fazenda.css">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

<aside class="sidebar">
    <div class="logo">
        <a href="dashboard.php">
            <img src="logo2 (1).png" alt="Biotech">
        </a>
    </div>

    <nav>
        <a href="dashboard.php" class="nav-item">🏠 Dashboard</a>
        <a href="cultura.php" class="nav-item">🌾 Culturas</a>
        <a href="financeiro.php" class="nav-item">💰 Financeiro</a>
        <a href="estoque.php" class="nav-item active">📦 Estoque</a>
        <a href="clima.php" class="nav-item">🌦️ Clima</a>
        <a href="plantio.php" class="nav-item">🗺️ Plantio</a>
        <a href="producao.php" class="nav-item">📊 Produção</a>
    </nav>
</aside>

<main class="main">

    <div class="page-header">
        <div>
            <div class="greeting">GESTÃO AGRÍCOLA</div>
            <div class="page-title">Controle de <span>Estoque</span></div>
        </div>

        <button class="btn btn-primary" onclick="abrirNovo()">+ Novo Estoque</button>
    </div>

    <div class="cards">
        <div class="card-info">
            <div class="card-label">Produtos em estoque</div>
            <div class="card-value"><?= count($estoque) ?></div>
            <div class="card-desc">Registros cadastrados</div>
        </div>

        <div class="card-info">
            <div class="card-label">Quantidade total</div>
            <div class="card-value"><?= number_format($totalItens, 0, ',', '.') ?></div>
            <div class="card-desc">Unidades armazenadas</div>
        </div>

        <div class="card-info">
            <div class="card-label">Valor estimado</div>
            <div class="card-value">R$ <?= number_format($valorTotal, 2, ',', '.') ?></div>
            <div class="card-desc">Quantidade × preço</div>
        </div>

        <div class="card-info">
            <div class="card-label">Vencendo em 30 dias</div>
            <div class="card-value"><?= $vencendo ?></div>
            <div class="card-desc">Atenção necessária</div>
        </div>

        <div class="card-info">
            <div class="card-label">Produtos vencidos</div>
            <div class="card-value"><?= $vencidos ?></div>
            <div class="card-desc">Verificar imediatamente</div>
        </div>
    </div>

    <div class="grid">

        <div class="card">
            <div class="card-title">📦 Lista de Estoque</div>

            <table class="table">
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Cultura</th>
                        <th>Quantidade</th>
                        <th>Preço</th>
                        <th>Total</th>
                        <th>Validade</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($estoque) === 0): ?>
                    <tr>
                        <td colspan="8">Nenhum produto no estoque ainda.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($estoque as $e): ?>
                    <?php
                    $dias = floor((strtotime($e['validade']) - time()) / 86400);

                    if ($dias < 0) {
                        $classe = 'vencido';
                        $status = 'Vencido';
                    } elseif ($dias <= 30) {
                        $classe = 'alerta';
                        $status = 'Vencendo';
                    } else {
                        $classe = 'ok';
                        $status = 'Normal';
                    }

                    $valorLinha = $e['quantidade'] * $e['preco'];
                    ?>

                    <tr>
                        <td><strong>📦 <?= htmlspecialchars($e['produto']) ?></strong></td>

                        <td>
                            <?= htmlspecialchars($e['cultura']) ?><br>
                            <small><?= htmlspecialchars($e['tipoCultura'] ?: 'Sem tipo') ?></small>
                        </td>

                        <td><?= (int)$e['quantidade'] ?> un</td>

                        <td>R$ <?= number_format($e['preco'], 2, ',', '.') ?></td>

                        <td>R$ <?= number_format($valorLinha, 2, ',', '.') ?></td>

                        <td><?= date('d/m/Y', strtotime($e['validade'])) ?></td>

                        <td>
                            <span class="badge <?= $classe ?>">
                                <?= $status ?>
                            </span>
                        </td>

                        <td>
                            <div class="actions">
                                <button 
                                    class="action-btn"
                                    onclick="abrirEditar(
                                        <?= $e['idEstoque'] ?>,
                                        <?= $e['quantidade'] ?>,
                                        '<?= $e['validade'] ?>'
                                    )">
                                    Editar
                                </button>

                                <form method="POST" onsubmit="return confirm('Deseja excluir este item?')">
                                    <input type="hidden" name="acao" value="excluir">
                                    <input type="hidden" name="idEstoque" value="<?= $e['idEstoque'] ?>">
                                    <button class="action-btn">Excluir</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <div class="card-title">📊 Gráfico de Estoque</div>
            <canvas id="graficoEstoque"></canvas>

            <div class="analysis">
                <?php if ($vencidos > 0): ?>
                    ⚠️ Existem produtos vencidos no estoque.
                <?php elseif ($vencendo > 0): ?>
                    ⚠️ Existem produtos próximos da validade.
                <?php else: ?>
                    ✅ O estoque está em boas condições.
                <?php endif; ?>

                <br><br>

                Valor total:
                <strong style="color:var(--accent)">
                    R$ <?= number_format($valorTotal, 2, ',', '.') ?>
                </strong>
            </div>
        </div>

    </div>

</main>

<div class="modal" id="modalNovo">
    <div class="modal-box">
        <h2>Novo Item no Estoque</h2>

        <form method="POST">
            <input type="hidden" name="acao" value="novo">

            <label>Produto</label>
            <select name="idProduto" required>
                <option value="">Selecione</option>

                <?php foreach ($produtos as $p): ?>
                    <option value="<?= $p['idProduto'] ?>">
                        <?= htmlspecialchars($p['produto']) ?>
                        — Cultura: <?= htmlspecialchars($p['cultura']) ?>
                        — R$ <?= number_format($p['preco'], 2, ',', '.') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Quantidade</label>
            <input type="number" name="quantidade" min="1" required>

            <label>Validade</label>
            <input type="date" name="validade" required>

            <div class="modal-actions">
                <button class="btn btn-primary" type="submit">Salvar</button>
                <button class="btn btn-outline" type="button" onclick="fecharNovo()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="modalEditar">
    <div class="modal-box">
        <h2>Editar Estoque</h2>

        <form method="POST">
            <input type="hidden" name="acao" value="editar">
            <input type="hidden" name="idEstoque" id="editId">

            <label>Quantidade</label>
            <input type="number" name="quantidade" id="editQuantidade" min="0" required>

            <label>Validade</label>
            <input type="date" name="validade" id="editValidade" required>

            <div class="modal-actions">
                <button class="btn btn-primary" type="submit">Salvar</button>
                <button class="btn btn-outline" type="button" onclick="fecharEditar()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirNovo() {
    document.getElementById('modalNovo').style.display = 'flex';
}

function fecharNovo() {
    document.getElementById('modalNovo').style.display = 'none';
}

function abrirEditar(id, quantidade, validade) {
    document.getElementById('editId').value = id;
    document.getElementById('editQuantidade').value = quantidade;
    document.getElementById('editValidade').value = validade;
    document.getElementById('modalEditar').style.display = 'flex';
}

function fecharEditar() {
    document.getElementById('modalEditar').style.display = 'none';
}

new Chart(document.getElementById('graficoEstoque'), {
    type: 'pie',
    data: {
        labels: <?= json_encode($graficoLabels, JSON_UNESCAPED_UNICODE) ?>,
        datasets: [{
            data: <?= json_encode($graficoValores) ?>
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