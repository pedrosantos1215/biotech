<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Clima | Biotech</title>

<link rel="stylesheet" href="./fazenda.css?v=10">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css">

<style>
.clima-input{
    padding:12px;
    border-radius:8px;
    border:0;
    margin:0 8px;
}

.clima-actions{
    display:flex;
    gap:10px;
    align-items:center;
    flex-wrap:wrap;
}

#mapaClima{
    width:100%;
    height:430px;
    border-radius:18px;
    margin-top:15px;
    border:1px solid rgba(118,255,103,.25);
}

.previsao-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
    gap:15px;
    margin-top:20px;
}

.dia-card{
    background:rgba(255,255,255,.03);
    border:1px solid rgba(118,255,103,.18);
    border-radius:16px;
    padding:15px;
}

.dia-card strong{
    color:#7fd35b;
}

.loading{
    opacity:.7;
    pointer-events:none;
}
</style>
</head>

<body>

<aside class="sidebar">
  <div class="logo">
    <a href="layout.html">
      <img src="logo2 (1).png" alt="Biotech">
    </a>
  </div>

  <nav>
    <a href="dashboard.php" class="nav-item">🏠 Dashboard</a>
    <a href="cultura.php" class="nav-item">🌾 Culturas</a>
    <a href="financeiro.php" class="nav-item">💰 Financeiro</a>
    <a href="plantio.php" class="nav-item">🗺️ Plantio</a>
    <a href="producao.php" class="nav-item">📊 Produção</a>
    <a href="clima.php" class="nav-item active">🌦️ Clima</a>

    <div class="sidebar-footer">
        <div class="user-chip">
            <div class="avatar"><?= htmlspecialchars($iniciais) ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($nomeUsuario) ?></div>
                <div class="user-role">Proprietário</div>
            </div>
        </div>
    </div>
  </nav>
</aside>

<main class="main">

  <div class="page-header">
    <div>
      <div class="greeting">MONITORAMENTO AGRÍCOLA</div>
      <div class="page-title">Clima e <span>Previsão</span></div>
    </div>
  </div>

  <div class="card">
    <div class="card-title">🌦️ Consultar clima</div>

    <div class="clima-actions">
        <label>Cidade</label>
        <input id="cidade" placeholder="Ex: Rio de Janeiro" class="clima-input">

        <button id="btnBuscar" class="btn btn-primary" onclick="buscarCidade()">Buscar Clima</button>
        <button class="btn btn-primary" onclick="usarMinhaLocalizacao()">📍 Usar minha localização</button>
    </div>

    <p id="localCompleto" style="color:var(--muted);margin-top:15px;">
      Nenhum local pesquisado ainda.
    </p>
  </div>

  <br>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-label">Temperatura</div>
      <div class="stat-value" id="temperatura">--°C</div>
    </div>

    <div class="stat-card">
      <div class="stat-label">Umidade</div>
      <div class="stat-value" id="umidade">--%</div>
    </div>

    <div class="stat-card">
      <div class="stat-label">Vento</div>
      <div class="stat-value" id="vento">-- km/h</div>
    </div>

    <div class="stat-card">
      <div class="stat-label">Chuva</div>
      <div class="stat-value" id="chuva">-- mm</div>
    </div>
  </div>

  <div class="card">
    <div class="card-title">🌱 Análise Agrícola</div>
    <p id="analiseClima" style="color:var(--muted);line-height:1.7;">
      Busque uma cidade para visualizar a análise climática.
    </p>
  </div>

  <div class="card">
    <div class="card-title">📅 Previsão dos próximos 7 dias</div>
    <div id="previsao7dias" class="previsao-grid">
      <p style="color:var(--muted);">A previsão aparecerá aqui.</p>
    </div>
  </div>

  <div class="card">
    <div class="card-title">🗺️ Mapa Climático</div>
    <div id="mapaClima"></div>
  </div>

</main>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script>
let mapa = L.map('mapaClima').setView([-22.9068, -43.1729], 8);
let marcador = L.marker([-22.9068, -43.1729]).addTo(mapa);
let circuloChuva = null;

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
}).addTo(mapa);

marcador.bindPopup('Rio de Janeiro').openPopup();

window.onload = function(){
    let ultimaCidade = localStorage.getItem('ultimaCidadeBiotech');

    if(ultimaCidade){
        document.getElementById('cidade').value = ultimaCidade;
        buscarCidade();
    }
}

async function buscarCidade(){
    let cidade = document.getElementById('cidade').value.trim();

    if(cidade === ''){
        alert('Digite uma cidade.');
        return;
    }

    localStorage.setItem('ultimaCidadeBiotech', cidade);

    let geoUrl = `https://geocoding-api.open-meteo.com/v1/search?name=${encodeURIComponent(cidade)}&count=1&language=pt&format=json`;

    let geoResp = await fetch(geoUrl);
    let geoData = await geoResp.json();

    if(!geoData.results){
        alert('Cidade não encontrada.');
        return;
    }

    let local = geoData.results[0];

    carregarClima(local.latitude, local.longitude, local);
}

function usarMinhaLocalizacao(){
    if(!navigator.geolocation){
        alert('Seu navegador não suporta localização.');
        return;
    }

    navigator.geolocation.getCurrentPosition(async function(pos){
        let lat = pos.coords.latitude;
        let lon = pos.coords.longitude;

        let local = {
            name: 'Minha localização',
            admin1: '',
            country: 'Brasil',
            latitude: lat,
            longitude: lon
        };

        carregarClima(lat, lon, local);

    }, function(){
        alert('Não foi possível pegar sua localização.');
    });
}

async function carregarClima(latitude, longitude, local){
    let btn = document.getElementById('btnBuscar');
    btn.innerText = 'Buscando...';
    btn.classList.add('loading');

    try{
        let climaUrl =
        `https://api.open-meteo.com/v1/forecast?latitude=${latitude}&longitude=${longitude}&current=temperature_2m,relative_humidity_2m,wind_speed_10m,precipitation&daily=temperature_2m_max,temperature_2m_min,precipitation_sum&timezone=auto`;

        let climaResp = await fetch(climaUrl);
        let climaData = await climaResp.json();

        let atual = climaData.current;
        let diario = climaData.daily;

        document.getElementById('temperatura').innerText = atual.temperature_2m + '°C';
        document.getElementById('umidade').innerText = atual.relative_humidity_2m + '%';
        document.getElementById('vento').innerText = atual.wind_speed_10m + ' km/h';
        document.getElementById('chuva').innerText = atual.precipitation + ' mm';

        let nomeCompleto = `${local.name} ${local.admin1 ? '- ' + local.admin1 : ''} ${local.country ? '- ' + local.country : ''}`;

        document.getElementById('localCompleto').innerText = 'Local pesquisado: ' + nomeCompleto;

        let analise = gerarAnaliseAgricola(atual, diario);

        document.getElementById('analiseClima').innerText = analise;

        montarPrevisao7Dias(diario);

        atualizarMapa(latitude, longitude, local, atual, diario);

    }catch(erro){
        console.log(erro);
        alert('Erro ao buscar os dados do clima.');
    }

    btn.innerText = 'Buscar Clima';
    btn.classList.remove('loading');
}

function gerarAnaliseAgricola(atual, diario){
    let chuvaHoje = diario.precipitation_sum[0];
    let tempMax = diario.temperature_2m_max[0];
    let tempMin = diario.temperature_2m_min[0];

    let texto = '';

    if(chuvaHoje > 10){
        texto += 'Chuva forte prevista. Evite pulverização, aplicação de defensivos e máquinas pesadas no solo. ';
    }else if(chuvaHoje > 3){
        texto += 'Há possibilidade de chuva moderada. Atenção ao planejamento do plantio e da colheita. ';
    }else{
        texto += 'Baixa chance de chuva intensa. Condição favorável para manejo e acompanhamento da lavoura. ';
    }

    if(tempMax > 32){
        texto += 'Temperatura alta: pode causar estresse hídrico nas culturas. Reforce o controle de irrigação. ';
    }

    if(atual.relative_humidity_2m < 40){
        texto += 'Umidade baixa: aumenta a evaporação da água no solo. ';
    }

    if(atual.wind_speed_10m > 25){
        texto += 'Vento elevado: não é recomendado aplicar defensivos agora. ';
    }

    if(chuvaHoje <= 3 && tempMax <= 32 && atual.wind_speed_10m <= 25){
        texto += 'No geral, o clima está favorável para atividades agrícolas.';
    }

    return texto;
}

function montarPrevisao7Dias(diario){
    let container = document.getElementById('previsao7dias');
    container.innerHTML = '';

    for(let i = 0; i < diario.time.length; i++){
        let data = new Date(diario.time[i] + 'T00:00:00');
        let dia = data.toLocaleDateString('pt-BR', {
            weekday:'short',
            day:'2-digit',
            month:'2-digit'
        });

        container.innerHTML += `
            <div class="dia-card">
                <strong>${dia}</strong><br><br>
                🌡️ Máx: ${diario.temperature_2m_max[i]}°C<br>
                ❄️ Mín: ${diario.temperature_2m_min[i]}°C<br>
                🌧️ Chuva: ${diario.precipitation_sum[i]} mm
            </div>
        `;
    }
}

function atualizarMapa(latitude, longitude, local, atual, diario){
    mapa.setView([latitude, longitude], 10);

    marcador.setLatLng([latitude, longitude])
    .bindPopup(`
        <b>${local.name}</b><br>
        Temperatura: ${atual.temperature_2m}°C<br>
        Umidade: ${atual.relative_humidity_2m}%<br>
        Vento: ${atual.wind_speed_10m} km/h<br>
        Chuva agora: ${atual.precipitation} mm<br>
        Chuva hoje: ${diario.precipitation_sum[0]} mm
    `)
    .openPopup();

    if(circuloChuva){
        mapa.removeLayer(circuloChuva);
    }

    let chuvaHoje = diario.precipitation_sum[0];
    let raio = 5000;

    if(chuvaHoje > 1) raio = 12000;
    if(chuvaHoje > 5) raio = 25000;
    if(chuvaHoje > 10) raio = 40000;

    circuloChuva = L.circle([latitude, longitude], {
        radius: raio,
        color: chuvaHoje > 5 ? '#ff4d4d' : '#4da6ff',
        fillColor: chuvaHoje > 5 ? '#ff4d4d' : '#4da6ff',
        fillOpacity: 0.25
    }).addTo(mapa);
}
</script>

</body>
</html>