<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $idFazenda) {
    $dataPlantio = $_POST['dataPlantio'];
    $areaPlantada = (int) $_POST['areaPlantada'];
    $idCultura = (int) $_POST['idCultura'];

    $stmt = $conn->prepare("
        INSERT INTO plantio 
        (dataPlantio, areaPlantada, idCultura, idFazenda)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->bind_param("siii", $dataPlantio, $areaPlantada, $idCultura, $idFazenda);
    $stmt->execute();
    $stmt->close();

    header("Location: plantio.php");
    exit;
}

$culturas = [];
$r = $conn->query("SELECT idCultura, nome, tipo FROM cultura ORDER BY nome");
while ($row = $r->fetch_assoc()) {
    $culturas[] = $row;
}

$plantios = [];

if ($idFazenda) {
    $stmt = $conn->prepare("
        SELECT 
            p.idPlantio,
            p.dataPlantio,
            p.areaPlantada,
            c.nome AS cultura,
            c.tipo
        FROM plantio p
        JOIN cultura c ON c.idCultura = p.idCultura
        WHERE p.idFazenda = ?
        ORDER BY p.dataPlantio DESC
    ");

    $stmt->bind_param("i", $idFazenda);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $plantios[] = $row;
    }

    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Plantio | Biotech</title>
<link rel="stylesheet" href="./fazenda.css?v=5">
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
    <a href="dashboard.php" class="nav-item"><span class="nav-icon">🏠</span> Dashboard</a>
    <a href="cultura.php" class="nav-item"><span class="nav-icon">🌾</span> Culturas</a>
    <a href="financeiro.php" class="nav-item"><span class="nav-icon">💰</span> Financeiro</a>
    <a href="#" class="nav-item"><span class="nav-icon">📦</span> Estoque</a>
    <a href="plantio.php" class="nav-item active"><span class="nav-icon">🗺️</span> Plantio</a>
    <a href="producao.php" class="nav-item"><span class="nav-icon">📊</span> Produção</a>
    <a href="#" class="nav-item"><span class="nav-icon">⚙️</span> Configurações</a>
  </nav>
</aside>

<main class="main">

  <div class="page-header">
    <div>
      <div class="greeting">GESTÃO AGRÍCOLA</div>
      <div class="page-title">Cadastro de <span>Plantio</span></div>
    </div>

    <div class="header-actions">
      <button type="button" class="btn btn-primary" onclick="abrirPlantio()">+ Novo Plantio</button>
      <a href="producao.php" class="btn btn-outline">Ver Produção</a>
    </div>
  </div>

  <div class="card">
    <div class="card-title">🗺️ Plantios Cadastrados</div>

    <?php if ($plantios): ?>
      <?php foreach ($plantios as $p): ?>
        <div class="finance-row">
          <div>
            <strong><?= htmlspecialchars($p['cultura']) ?></strong>
            <div style="font-size:12px;color:var(--muted);">
              Tipo: <?= htmlspecialchars($p['tipo'] ?? 'Não informado') ?>
              • Data: <?= date('d/m/Y', strtotime($p['dataPlantio'])) ?>
            </div>
          </div>

          <div class="finance-value green">
            <?= number_format($p['areaPlantada'], 0, ',', '.') ?> ha
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p style="color:var(--muted);">
        Nenhum plantio cadastrado ainda.
      </p>
    <?php endif; ?>
  </div>

</main>

<div class="modal-cultura" id="modalPlantio">
  <div class="modal-box">
    <h2>Novo Plantio</h2>

    <form method="POST">

      <label>Cultura</label>
      <select name="idCultura" required style="width:100%;height:45px;margin-bottom:15px;border-radius:10px;padding:10px;">
        <option value="">Selecione a cultura</option>

        <?php foreach ($culturas as $c): ?>
          <option value="<?= $c['idCultura'] ?>">
            <?= htmlspecialchars($c['nome']) ?> - <?= htmlspecialchars($c['tipo'] ?? '') ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label>Área plantada em hectares</label>
      <input type="number" name="areaPlantada" placeholder="Ex: 40" min="1" required>

      <label>Data do plantio</label>
      <input type="date" name="dataPlantio" required>

      <div class="acoes">
        <button type="submit">Salvar</button>
        <button type="button" onclick="fecharPlantio()">Cancelar</button>
      </div>

    </form>
  </div>
</div>

<script>
function abrirPlantio(){
  document.getElementById('modalPlantio').style.display = 'flex';
}

function fecharPlantio(){
  document.getElementById('modalPlantio').style.display = 'none';
}
</script>

</body>
</html>