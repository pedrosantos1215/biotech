<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli('localhost', 'root', '', 'biotech');
    $conn->set_charset('utf8mb4');

    $uid = (int) $_SESSION['usuario_id'];

    $stmt = $conn->prepare("SELECT idFazenda FROM fazenda WHERE idUsuario = ? LIMIT 1");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $fazenda = $stmt->get_result()->fetch_assoc();

    if (!$fazenda) {
        die("Nenhuma fazenda cadastrada para este usuário.");
    }

    $idFazenda = (int) $fazenda['idFazenda'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $tipo = $_POST['tipo'];
        $categoria = trim($_POST['categoria']);
        $descricao = trim($_POST['descricao']);
        $valor_total = (float) str_replace(',', '.', $_POST['valortotal']);
        $data = $_POST['dataMovimento'];
        $forma = $_POST['formapag'];
        $status = $_POST['statuspag'];

        $stmt = $conn->prepare("
            INSERT INTO financeiro
            (idFazenda, valortotal, tipo, categoria, descricao, dataMovimento, formapag, statuspag)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "idssssss",
            $idFazenda,
            $valor_total,
            $tipo,
            $categoria,
            $descricao,
            $data,
            $forma,
            $status
        );

        $stmt->execute();

        header("Location: financeiro.php");
        exit;
    }

    $stmt = $conn->prepare("
        SELECT *
        FROM financeiro
        WHERE idFazenda = ?
        ORDER BY dataMovimento DESC, idFinanceiro DESC
    ");
    $stmt->bind_param("i", $idFazenda);
    $stmt->execute();
    $res = $stmt->get_result();

    $lancamentos = [];
    $receitas = 0;
    $despesas = 0;
    $pendentes = 0;
    $mesAtualReceitas = 0;
    $mesAtualDespesas = 0;

    $mesAtual = date('m');
    $anoAtual = date('Y');

    while ($row = $res->fetch_assoc()) {
        $lancamentos[] = $row;

        $valor = (float) $row['valortotal'];

        if ($row['tipo'] === 'receita') {
            $receitas += $valor;
        } else {
            $despesas += $valor;
        }

        if ($row['statuspag'] === 'pendente') {
            $pendentes += $valor;
        }

        $dataMov = strtotime($row['dataMovimento']);

        if (date('m', $dataMov) == $mesAtual && date('Y', $dataMov) == $anoAtual) {
            if ($row['tipo'] === 'receita') {
                $mesAtualReceitas += $valor;
            } else {
                $mesAtualDespesas += $valor;
            }
        }
    }

    $saldo = $receitas - $despesas;
    $resultadoMes = $mesAtualReceitas - $mesAtualDespesas;

} catch (Exception $e) {
    die("Erro no financeiro: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Financeiro | Biotech</title>
<link rel="stylesheet" href="fazenda.css">

<style>
.finance-top {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:20px;
    flex-wrap:wrap;
}

.finance-grid {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:16px;
    margin:25px 0;
}

.finance-card {
    background:#102516;
    border:1px solid rgba(120,255,120,.18);
    border-radius:18px;
    padding:22px;
}

.finance-label {
    color:#7f9f83;
    font-size:14px;
}

.finance-value {
    font-size:28px;
    font-weight:800;
    color:#eef7ec;
    margin-top:6px;
}

.finance-table {
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}

.finance-table th,
.finance-table td {
    padding:14px;
    border-bottom:1px solid rgba(255,255,255,.08);
    text-align:left;
    color:#dcebdd;
}

.finance-table th {
    color:#7fd35b;
    font-size:13px;
    text-transform:uppercase;
}

.badge {
    padding:6px 12px;
    border-radius:20px;
    font-size:13px;
    font-weight:700;
}

.receita {
    background:rgba(91,210,91,.15);
    color:#7df27d;
}

.despesa {
    background:rgba(255,90,90,.15);
    color:#ff7777;
}

.pendente {
    background:rgba(255,200,80,.15);
    color:#ffd36b;
}

.pago {
    background:rgba(91,210,91,.15);
    color:#7df27d;
}

.atrasado {
    background:rgba(255,90,90,.15);
    color:#ff7777;
}

.modal-financeiro {
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.75);
    justify-content:center;
    align-items:center;
    z-index:999;
}

.modal-box-financeiro {
    width:430px;
    background:#102516;
    border:1px solid rgba(120,255,120,.25);
    border-radius:22px;
    padding:28px;
}

.modal-box-financeiro input,
.modal-box-financeiro select,
.modal-box-financeiro textarea {
    width:100%;
    padding:13px;
    margin-bottom:12px;
    border-radius:10px;
    border:0;
    outline:none;
}

.modal-actions {
    display:flex;
    gap:10px;
}

.btn-cancelar {
    background:#26352a;
    color:white;
    border:0;
    padding:12px 18px;
    border-radius:10px;
    cursor:pointer;
}

.btn-salvar {
    background:#7bd34f;
    color:#061107;
    border:0;
    padding:12px 18px;
    border-radius:10px;
    cursor:pointer;
    font-weight:800;
}
</style>
</head>

<body>

<aside class="sidebar">
  <nav>
    <a href="dashboard.php" class="nav-item">🏠 Dashboard</a>
    <a href="cultura.php" class="nav-item">🌾 Culturas</a>
    <a href="financeiro.php" class="nav-item active">💰 Financeiro</a>
    <a href="clima.php" class="nav-item">🌦️ Clima</a>
    <a href="plantio.php" class="nav-item">🗺️ Plantio</a>
    <a href="producao.php" class="nav-item">📊 Relatórios</a>
    <a href="#" class="nav-item">⚙️ Configurações</a>
  </nav>
   <div class="sidebar-footer">
        <div class="user-chip">
            <div class="avatar"><?= htmlspecialchars($iniciais) ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($nomeUsuario) ?></div>
                <div class="user-role">Proprietário</div>
            </div>
        </div>
    </div>
</aside>

<main class="main">

    <div class="finance-top">
        <div>
            <div class="greeting">GESTÃO</div>
            <div class="page-title">Controle <span>Financeiro</span></div>
        </div>

        <button class="btn btn-primary" onclick="abrirModal()">+ Novo Lançamento</button>
    </div>

    <div class="finance-grid">
        <div class="finance-card">
            <div class="finance-label">Receitas Totais</div>
            <div class="finance-value">R$ <?= number_format($receitas, 2, ',', '.') ?></div>
        </div>

        <div class="finance-card">
            <div class="finance-label">Despesas Totais</div>
            <div class="finance-value">R$ <?= number_format($despesas, 2, ',', '.') ?></div>
        </div>

        <div class="finance-card">
            <div class="finance-label">Saldo Geral</div>
            <div class="finance-value">R$ <?= number_format($saldo, 2, ',', '.') ?></div>
        </div>

        <div class="finance-card">
            <div class="finance-label">Resultado do Mês</div>
            <div class="finance-value">R$ <?= number_format($resultadoMes, 2, ',', '.') ?></div>
        </div>

        <div class="finance-card">
            <div class="finance-label">Valores Pendentes</div>
            <div class="finance-value">R$ <?= number_format($pendentes, 2, ',', '.') ?></div>
        </div>

        <div class="finance-card">
            <div class="finance-label">Previsão Próximo Mês</div>
            <div class="finance-value">R$ <?= number_format($resultadoMes + $saldo, 2, ',', '.') ?></div>
        </div>
    </div>

    <div class="card">
        <div class="card-title">📋 Movimentações Financeiras</div>

        <table class="finance-table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Tipo</th>
                    <th>Categoria</th>
                    <th>Descrição</th>
                    <th>Forma</th>
                    <th>Status</th>
                    <th>Valor</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($lancamentos) === 0): ?>
                    <tr>
                        <td colspan="7">Nenhuma movimentação cadastrada ainda.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($lancamentos as $l): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($l['dataMovimento'])) ?></td>

                        <td>
                            <span class="badge <?= $l['tipo'] ?>">
                                <?= ucfirst($l['tipo']) ?>
                            </span>
                        </td>

                        <td><?= htmlspecialchars($l['categoria']) ?></td>

                        <td><?= htmlspecialchars($l['descricao']) ?></td>

                        <td><?= htmlspecialchars($l['forma_pagamento']) ?></td>

                        <td>
                            <span class="badge <?= $l['status_pagamento'] ?>">
                                <?= ucfirst($l['status_pagamento']) ?>
                            </span>
                        </td>

                        <td>
                            R$ <?= number_format($l['valor_total'], 2, ',', '.') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</main>

<div class="modal-financeiro" id="modalFinanceiro">
    <div class="modal-box-financeiro">
        <h2 style="color:white;margin-bottom:20px;">Novo Lançamento</h2>

        <form method="POST">
            <label>Tipo</label>
            <select name="tipo" required>
                <option value="receita">Receita</option>
                <option value="despesa">Despesa</option>
            </select>

            <label>Categoria</label>
            <select name="categoria" required>
                <option value="Venda de produção">Venda de produção</option>
                <option value="Compra de insumos">Compra de insumos</option>
                <option value="Sementes">Sementes</option>
                <option value="Adubo">Adubo</option>
                <option value="Defensivos">Defensivos</option>
                <option value="Mão de obra">Mão de obra</option>
                <option value="Máquinas">Máquinas</option>
                <option value="Transporte">Transporte</option>
                <option value="Irrigação">Irrigação</option>
                <option value="Outros">Outros</option>
            </select>

            <label>Valor</label>
            <input type="number" step="0.01" name="valortotal" placeholder="Ex: 1500.00" required>

            <label>Descrição</label>
            <textarea name="descricao" placeholder="Ex: Venda de 20 sacas de milho"></textarea>

            <label>Data</label>
            <input type="date" name="dataMovimento" required value="<?= date('Y-m-d') ?>">

            <label>Forma de pagamento</label>
            <select name="formapag">
                <option value="Pix">Pix</option>
                <option value="Dinheiro">Dinheiro</option>
                <option value="Cartão">Cartão</option>
                <option value="Boleto">Boleto</option>
                <option value="Transferência">Transferência</option>
            </select>

            <label>Status</label>
            <select name="statuspag">
                <option value="pago">Pago</option>
                <option value="pendente">Pendente</option>
                <option value="atrasado">Atrasado</option>
            </select>

            <div class="modal-actions">
                <button type="submit" class="btn-salvar">Salvar</button>
                <button type="button" class="btn-cancelar" onclick="fecharModal()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal() {
    document.getElementById('modalFinanceiro').style.display = 'flex';
}

function fecharModal() {
    document.getElementById('modalFinanceiro').style.display = 'none';
}
</script>

</body>
</html><?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli('localhost', 'root', '', 'biotech');
    $conn->set_charset('utf8mb4');

    $uid = (int) $_SESSION['usuario_id'];

    $stmt = $conn->prepare("SELECT idFazenda FROM fazenda WHERE idUsuario = ? LIMIT 1");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $fazenda = $stmt->get_result()->fetch_assoc();

    if (!$fazenda) {
        die("Nenhuma fazenda cadastrada para este usuário.");
    }

    $idFazenda = (int) $fazenda['idFazenda'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $tipo = $_POST['tipo'];
        $categoria = trim($_POST['categoria']);
        $descricao = trim($_POST['descricao']);
        $valortotal = (float) str_replace(',', '.', $_POST['valortotal']);
        $data = $_POST['dataMovimento'];
        $forma = $_POST['formapag'];
        $status = $_POST['statuspag'];

        $stmt = $conn->prepare("
            INSERT INTO financeiro
            (idFazenda, valortotal, tipo, categoria, descricao, dataMovimento, formapag, statuspag)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "idssssss",
            $idFazenda,
            $valortotal,
            $tipo,
            $categoria,
            $descricao,
            $data,
            $forma,
            $status
        );

        $stmt->execute();

        header("Location: financeiro.php");
        exit;
    }

    $stmt = $conn->prepare("
        SELECT *
        FROM financeiro
        WHERE idFazenda = ?
        ORDER BY dataMovimento DESC, idFinanceiro DESC
    ");
    $stmt->bind_param("i", $idFazenda);
    $stmt->execute();
    $res = $stmt->get_result();

    $lancamentos = [];
    $receitas = 0;
    $despesas = 0;
    $pendentes = 0;
    $mesAtualReceitas = 0;
    $mesAtualDespesas = 0;

    $mesAtual = date('m');
    $anoAtual = date('Y');

    while ($row = $res->fetch_assoc()) {
        $lancamentos[] = $row;

        $valor = (float) $row['valortotal'];

        if ($row['tipo'] === 'receita') {
            $receitas += $valor;
        } else {
            $despesas += $valor;
        }

        if ($row['statuspag'] === 'pendente') {
            $pendentes += $valor;
        }

        $dataMov = strtotime($row['dataMovimento']);

        if (date('m', $dataMov) == $mesAtual && date('Y', $dataMov) == $anoAtual) {
            if ($row['tipo'] === 'receita') {
                $mesAtualReceitas += $valor;
            } else {
                $mesAtualDespesas += $valor;
            }
        }
    }

    $saldo = $receitas - $despesas;
    $resultadoMes = $mesAtualReceitas - $mesAtualDespesas;

} catch (Exception $e) {
    die("Erro no financeiro: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Financeiro | Biotech</title>
<link rel="stylesheet" href="fazenda.css">
</head>
<body>

<aside class="sidebar">
  <nav>
    <a href="dashboard.php" class="nav-item">🏠 Dashboard</a>
    <a href="cultura.php" class="nav-item">🌾 Culturas</a>
    <a href="financeiro.php" class="nav-item active">💰 Financeiro</a>
    <a href="clima.php" class="nav-item">🌦️ Clima</a>
    <a href="plantio.php" class="nav-item">🗺️ Plantio</a>
    <a href="producao.php" class="nav-item">📊 Relatórios</a>
    <a href="#" class="nav-item">⚙️ Configurações</a>
  </nav>
  <div class="sidebar-footer">
        <div class="user-chip">
            <div class="avatar"><?= htmlspecialchars($iniciais) ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($nomeUsuario) ?></div>
                <div class="user-role">Proprietário</div>
            </div>
        </div>
    </div>
</aside>

<main class="main">

    <div class="finance-top">
        <div>
            <div class="greeting">GESTÃO</div>
            <div class="page-title">Controle <span>Financeiro</span></div>
        </div>

        <button class="btn btn-primary" onclick="abrirModal()">+ Novo Lançamento</button>
    </div>

    <div class="finance-grid">
        <div class="finance-card">
            <div class="finance-label">Receitas Totais</div>
            <div class="finance-value">R$ <?= number_format($receitas, 2, ',', '.') ?></div>
        </div>

        <div class="finance-card">
            <div class="finance-label">Despesas Totais</div>
            <div class="finance-value">R$ <?= number_format($despesas, 2, ',', '.') ?></div>
        </div>

        <div class="finance-card">
            <div class="finance-label">Saldo Geral</div>
            <div class="finance-value">R$ <?= number_format($saldo, 2, ',', '.') ?></div>
        </div>

        <div class="finance-card">
            <div class="finance-label">Resultado do Mês</div>
            <div class="finance-value">R$ <?= number_format($resultadoMes, 2, ',', '.') ?></div>
        </div>

        <div class="finance-card">
            <div class="finance-label">Valores Pendentes</div>
            <div class="finance-value">R$ <?= number_format($pendentes, 2, ',', '.') ?></div>
        </div>

        <div class="finance-card">
            <div class="finance-label">Previsão Próximo Mês</div>
            <div class="finance-value">R$ <?= number_format($resultadoMes + $saldo, 2, ',', '.') ?></div>
        </div>
    </div>

    <div class="card">
        <div class="card-title">📋 Movimentações Financeiras</div>

        <table class="finance-table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Tipo</th>
                    <th>Categoria</th>
                    <th>Descrição</th>
                    <th>Forma</th>
                    <th>Status</th>
                    <th>Valor</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($lancamentos) === 0): ?>
                    <tr>
                        <td colspan="7">Nenhuma movimentação cadastrada ainda.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($lancamentos as $l): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($l['dataMovimento'])) ?></td>

                        <td>
                            <span class="badge <?= $l['tipo'] ?>">
                                <?= ucfirst($l['tipo']) ?>
                            </span>
                        </td>

                        <td><?= htmlspecialchars($l['categoria']) ?></td>

                        <td><?= htmlspecialchars($l['descricao']) ?></td>

                        <td><?= htmlspecialchars($l['forma_pagamento']) ?></td>

                        <td>
                            <span class="badge <?= $l['status_pagamento'] ?>">
                                <?= ucfirst($l['status_pagamento']) ?>
                            </span>
                        </td>

                        <td>
                            R$ <?= number_format($l['valor_total'], 2, ',', '.') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</main>

<div class="modal-financeiro" id="modalFinanceiro">
    <div class="modal-box-financeiro">
        <h2 style="color:white;margin-bottom:20px;">Novo Lançamento</h2>

        <form method="POST">
            <label>Tipo</label>
            <select name="tipo" required>
                <option value="receita">Receita</option>
                <option value="despesa">Despesa</option>
            </select>

            <label>Categoria</label>
            <select name="categoria" required>
                <option value="Venda de produção">Venda de produção</option>
                <option value="Compra de insumos">Compra de insumos</option>
                <option value="Sementes">Sementes</option>
                <option value="Adubo">Adubo</option>
                <option value="Defensivos">Defensivos</option>
                <option value="Mão de obra">Mão de obra</option>
                <option value="Máquinas">Máquinas</option>
                <option value="Transporte">Transporte</option>
                <option value="Irrigação">Irrigação</option>
                <option value="Outros">Outros</option>
            </select>

            <label>Valor</label>
            <input type="number" step="0.01" name="valor_total" placeholder="Ex: 1500.00" required>

            <label>Descrição</label>
            <textarea name="descricao" placeholder="Ex: Venda de 20 sacas de milho"></textarea>

            <label>Data</label>
            <input type="date" name="dataMovimento" required value="<?= date('Y-m-d') ?>">

            <label>Forma de pagamento</label>
            <select name="forma_pagamento">
                <option value="Pix">Pix</option>
                <option value="Dinheiro">Dinheiro</option>
                <option value="Cartão">Cartão</option>
                <option value="Boleto">Boleto</option>
                <option value="Transferência">Transferência</option>
            </select>

            <label>Status</label>
            <select name="status_pagamento">
                <option value="pago">Pago</option>
                <option value="pendente">Pendente</option>
                <option value="atrasado">Atrasado</option>
            </select>

            <div class="modal-actions">
                <button type="submit" class="btn-salvar">Salvar</button>
                <button type="button" class="btn-cancelar" onclick="fecharModal()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal() {
    document.getElementById('modalFinanceiro').style.display = 'flex';
}

function fecharModal() {
    document.getElementById('modalFinanceiro').style.display = 'none';
}
</script>

</body>
</html>