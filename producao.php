<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$conn = new mysqli('localhost', 'root', '', 'biotech');
$conn->set_charset('utf8mb4');

$uid = (int) $_SESSION['usuario_id'];

$stmt = $conn->prepare("SELECT idFazenda FROM fazenda WHERE idUsuario = ? LIMIT 1");
$stmt->bind_param("i", $uid);
$stmt->execute();
$fazenda = $stmt->get_result()->fetch_assoc();
$stmt->close();

$idFazenda = $fazenda['idFazenda'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idCultura = (int) $_POST['idCultura'];
    $produtividade = (float) $_POST['produtividade_hectare'];
    $unidade = trim($_POST['unidade']);

    $stmt = $conn->prepare("
        INSERT INTO produtividadecultura 
        (idCultura, produtividade_hectare, unidade)
        VALUES (?, ?, ?)
    ");
    $stmt->bind_param("ids", $idCultura, $produtividade, $unidade);
    $stmt->execute();
    $stmt->close();

    header("Location: producao.php");
    exit;
}

$culturas = [];
$r = $conn->query("SELECT idCultura, nome, tipo FROM cultura ORDER BY nome");
while ($row = $r->fetch_assoc()) {
    $culturas[] = $row;
}

$producoes = [];

if ($idFazenda) {
    $stmt = $conn->prepare("
        SELECT 
            c.nome AS cultura,
            c.tipo,
            p.areaPlantada,
            pc.produtividade_hectare,
            pc.unidade,
            (p.areaPlantada * pc.produtividade_hectare) AS producao_estimada
        FROM plantio p
        JOIN cultura c ON c.idCultura = p.idCultura
        LEFT JOIN produtividadecultura pc ON pc.idCultura = c.idCultura
        WHERE p.idFazenda = ?
        ORDER BY c.nome
    ");
    $stmt->bind_param("i", $idFazenda);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $producoes[] = $row;
    }

    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Produção | Biotech</title>
<link rel="stylesheet" href="./fazenda.css?v=4">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>

<body>

<aside class="sidebar">
  <div class="logo">
    <a href="layout.html">
      <img src="logo2 (1).png" alt="Biotech">
    </a>
  </div>
 <nav>
    <a href="dashboard.php" class="nav-item active"><span class="nav-icon">🏠</span> Dashboard</a>
    <a href="cultura.php" class="nav-item"><span class="nav-icon">🌾</span> Culturas</a>
    <a href="financeiro.php" class="nav-item"><span class="nav-icon">💰</span> Financeiro</a>
   <a href="clima.php" class="nav-item"><span class="nav-icon">🌦️</span> Clima</a>
    <a href="plantio.php" class="nav-item"><span class="nav-icon">🗺️</span> Plantio</a>
    <a href="producao.php" class="nav-item"><span class="nav-icon">📊</span> Produção</a>
    <a href="#" class="nav-item"><span class="nav-icon">⚙️</span> Configurações</a>
  </nav>
</aside>

<main class="main">

  <div class="page-header">
    <div>
      <div class="greeting">ANÁLISE AGRÍCOLA</div>
      <div class="page-title">Estimativa de <span>Produção</span></div>
    </div>

    <div class="header-actions">
      <button class="btn btn-primary" onclick="abrirModal()">+ Produtividade</button>
      <a href="dashboard.php" class="btn btn-outline">Voltar</a>
    </div>
  </div>

  <div class="card">
    <div class="card-title">📌 Fórmula usada</div>

    <p style="color:var(--muted);line-height:1.7;">
      <strong style="color:var(--accent);">Produção estimada</strong>
      =
      Área plantada em hectares × Produtividade média por hectare.
    </p>

    <p style="color:var(--muted);margin-top:10px;">
      Exemplo: 40 ha × 8.000 kg/ha = 320.000 kg.
    </p>
  </div>

  <br>

  <div class="card">
    <div class="card-title">🌾 Produção Estimada por Cultura</div>

    <?php if ($producoes): ?>
      <?php foreach ($producoes as $p): ?>

        <?php
          $area = (float) $p['areaPlantada'];
          $produtividade = (float) ($p['produtividade_hectare'] ?? 0);
          $producao = (float) ($p['producao_estimada'] ?? 0);
          $unidade = $p['unidade'] ?? '';

          $producaoToneladas =
            strtolower($unidade) === 'kg'
            ? $producao / 1000
            : null;
        ?>

        <div class="producao-card">

          <div class="producao-info">
            <h3><?= htmlspecialchars($p['cultura']) ?></h3>

            <p>
              Tipo:
              <strong><?= htmlspecialchars($p['tipo'] ?? 'Não informado') ?></strong>
            </p>

            <p>
              Área plantada:
              <strong><?= number_format($area, 2, ',', '.') ?> ha</strong>
            </p>

            <?php if ($produtividade > 0): ?>
              <p>
                Produtividade média:
                <strong>
                  <?= number_format($produtividade, 2, ',', '.') ?>
                  <?= htmlspecialchars($unidade) ?>/ha
                </strong>
              </p>

              <div class="formula-box">
                <?= number_format($area, 2, ',', '.') ?> ha ×
                <?= number_format($produtividade, 2, ',', '.') ?>
                <?= htmlspecialchars($unidade) ?>/ha
                =
                <?= number_format($producao, 2, ',', '.') ?>
                <?= htmlspecialchars($unidade) ?>
              </div>
            <?php else: ?>
              <div class="formula-box">
                Cadastre a produtividade dessa cultura para calcular.
              </div>
            <?php endif; ?>
          </div>

          <div class="producao-resultado">
            <span>Produção estimada</span>

            <?php if ($produtividade > 0): ?>
              <strong>
                <?= number_format($producao, 2, ',', '.') ?>
                <?= htmlspecialchars($unidade) ?>
              </strong>

              <?php if ($producaoToneladas !== null): ?>
                <small>
                  Aproximadamente
                  <?= number_format($producaoToneladas, 2, ',', '.') ?>
                  toneladas
                </small>
              <?php endif; ?>
            <?php else: ?>
              <strong>Sem cálculo</strong>
            <?php endif; ?>
          </div>

        </div>

      <?php endforeach; ?>
    <?php else: ?>
      <p style="color:var(--muted);">
        Nenhum plantio encontrado para calcular produção.
      </p>
    <?php endif; ?>
  </div>

  <br>

  <div class="card">
    <div class="card-title">⚠️ Observações importantes</div>

    <p style="color:var(--muted);line-height:1.7;">
      Esse cálculo é uma estimativa. O resultado pode mudar por causa de clima,
      pragas, qualidade do solo, irrigação, fertilizantes, tecnologia usada,
      época de plantio e perdas na colheita.
    </p>
  </div>

</main>

<div class="modal-cultura" id="modalProducao">
  <div class="modal-box">
    <h2>Cadastrar Produtividade</h2>

    <form method="POST">
      <label>Cultura</label>
      <select name="idCultura" required style="width:100%;height:45px;margin-bottom:15px;border-radius:10px;padding:10px;">
        <option value="">Selecione</option>

        <?php foreach ($culturas as $c): ?>
          <option value="<?= $c['idCultura'] ?>">
            <?= htmlspecialchars($c['nome']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label>Produtividade por hectare</label>
      <input type="number" step="0.01" name="produtividade_hectare" placeholder="Ex: 8000" required>

      <label>Unidade</label>
      <input type="text" name="unidade" placeholder="Ex: kg, sacas, toneladas" required>

      <div class="acoes">
        <button type="submit">Salvar</button>
        <button type="button" onclick="fecharModal()">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<script>
function abrirModal(){
  document.getElementById('modalProducao').style.display = 'flex';
}

function fecharModal(){
  document.getElementById('modalProducao').style.display = 'none';
}
</script>

</body>
</html>