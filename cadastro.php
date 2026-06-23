<?php
session_start();

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host  = 'localhost';
    $banco = 'biotech';
    $usr   = 'root';
    $pwd   = '';

    $conn = new mysqli($host, $usr, $pwd, $banco);
    $conn->set_charset('utf8mb4');

    $nome         = trim($_POST['nome']      ?? '');
    $sobrenome    = trim($_POST['sobrenome'] ?? '');
    $email        = trim($_POST['email']     ?? '');
    $senha        = $_POST['senha']          ?? '';
    $confirma     = $_POST['confirma']       ?? '';
    $cpf          = trim($_POST['cpf']       ?? '');
    $telefone     = trim($_POST['telefone']  ?? '');
    $fazendaNome  = trim($_POST['empresa']   ?? '');
    $estado       = trim($_POST['estado']    ?? '');
    $hectares     = trim($_POST['hectares']  ?? '0');
    $culturaNome  = trim($_POST['cultura']   ?? '');
    $nomeCompleto = trim("$nome $sobrenome");

    if ($senha !== $confirma) {
        $erro = 'As senhas não coincidem.';
    } elseif (strlen($senha) < 8) {
        $erro = 'A senha deve ter no mínimo 8 caracteres.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $erro = 'E-mail já cadastrado.';
        }
        $stmt->close();
    }

    if (empty($erro)) {
        $conn->begin_transaction();
        try {
            // Inserir usuário
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO usuarios (nome, email, senha, cpf, telefone) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('sssss', $nomeCompleto, $email, $senhaHash, $cpf, $telefone);
            $stmt->execute();
            $idUsuario = $conn->insert_id;
            $stmt->close();

            // Inserir fazenda (FK idUsuario)
            $areaHectares = floatval($hectares) > 0 ? floatval($hectares) : null;
            $stmt = $conn->prepare('INSERT INTO fazenda (nome, idUsuario, area_hectares, estado) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('sids', $fazendaNome, $idUsuario, $areaHectares, $estado);
            $stmt->execute();
            $idFazenda = $conn->insert_id;
            $stmt->close();

            // Inserir cultura e plantio, se informado
            if (!empty($culturaNome)) {
                $stmt = $conn->prepare('SELECT idCultura FROM cultura WHERE nome = ? LIMIT 1');
                $stmt->bind_param('s', $culturaNome);
                $stmt->execute();
                $culturaExistente = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($culturaExistente) {
                    $idCultura = $culturaExistente['idCultura'];
                } else {
                    $stmt = $conn->prepare('INSERT INTO cultura (nome) VALUES (?)');
                    $stmt->bind_param('s', $culturaNome);
                    $stmt->execute();
                    $idCultura = $conn->insert_id;
                    $stmt->close();
                }

                $hoje = date('Y-m-d');
                $areaPlantada = intval($areaHectares);
                $stmt = $conn->prepare('INSERT INTO plantio (dataPlantio, areaPlantada, idCultura, idFazenda) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('siii', $hoje, $areaPlantada, $idCultura, $idFazenda);
                $stmt->execute();
                $stmt->close();
            }

            $conn->commit();
            $conn->close();
            header('Location: login.php?cadastro=1');
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $erro = 'Erro ao cadastrar. Tente novamente.';
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro | Biotech — Gestão Inteligente de Agronegócios</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="cadastro.css">
</head>
<body>

<header>
    <a href="layout.html" class="logo" aria-label="Biotech — Ir para o início">
        <img src="logo2 (1).png" alt="Logotipo Biotech">
    </a>
</header>

<main>
    <aside class="panel-left" aria-hidden="true">
        <p class="panel-tag">Plataforma ERP — BioTech</p>
        <h1 class="panel-title">Comece a<br><em>Crescer</em><br>com Dados</h1>
        <ul class="benefits" role="list">
            <li><span class="benefit-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg></span>Acesso imediato ao painel de gestão completo</li>
            <li><span class="benefit-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg></span>Demonstração gratuita por 14 dias, sem cartão</li>
            <li><span class="benefit-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg></span>Suporte especializado 24/7 em português</li>
            <li><span class="benefit-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg></span>Integração com seus sistemas atuais sem custo</li>
        </ul>
    </aside>

    <section class="panel-right" aria-labelledby="formTitle">
        <div class="form-card">

            <?php if ($erro): ?>
                <div class="alert-error" role="alert"><?= htmlspecialchars($erro) ?></div>
            <?php endif; ?>

            <h2 class="form-card-title" id="formTitle">Criar sua conta</h2>
            <p class="form-card-sub">Já tem conta? <a href="login.php">Fazer login</a></p>

            <div class="step-indicator" role="group" aria-label="Etapas do cadastro">
                <div class="step active" id="step1Ind" aria-current="step"><div class="step-num">1</div><span>Dados pessoais</span></div>
                <div class="step-connector"></div>
                <div class="step" id="step2Ind"><div class="step-num">2</div><span>Propriedade</span></div>
                <div class="step-connector"></div>
                <div class="step" id="step3Ind"><div class="step-num">3</div><span>Segurança</span></div>
            </div>

            <form id="signupForm" action="cadastro.php" method="POST" novalidate autocomplete="on">

                <fieldset id="step1" class="form-step">
                    <div class="form-row">
                        <div class="field" id="field-nome">
                            <label for="nome">Nome <span class="req">*</span></label>
                            <input type="text" id="nome" name="nome" placeholder="João" required autocomplete="given-name">
                            <span class="field-error">Por favor, insira seu nome.</span>
                        </div>
                        <div class="field" id="field-sobrenome">
                            <label for="sobrenome">Sobrenome <span class="req">*</span></label>
                            <input type="text" id="sobrenome" name="sobrenome" placeholder="Ferreira" required autocomplete="family-name">
                            <span class="field-error">Por favor, insira seu sobrenome.</span>
                        </div>
                    </div>
                    <div class="field" id="field-email">
                        <label for="email">E-mail <span class="req">*</span></label>
                        <input type="email" id="email" name="email" placeholder="joao@fazenda.com.br" required class="has-icon" autocomplete="email">
                        <span class="field-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="4" width="20" height="16" rx="2"/><polyline points="2,4 12,13 22,4"/></svg></span>
                        <span class="field-error">Por favor, insira um e-mail válido.</span>
                    </div>
                    <div class="field" id="field-cpf">
                        <label for="cpf">CPF <span class="req">*</span></label>
                        <input type="text" id="cpf" name="cpf" placeholder="000.000.000-00" required>
                        <span class="field-error">Digite um CPF válido.</span>
                    </div>
                    <div class="field" id="field-celular">
                        <label for="celular">Celular / WhatsApp <span class="req">*</span></label>
                        <input type="tel" id="celular" name="telefone" placeholder="(21) 99999-9999" required class="has-icon" autocomplete="tel">
                        <span class="field-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.92v3a2 2 0 0 1-2.18 2A19.79 19.79 0 0 1 2.09 4.18 2 2 0 0 1 4.07 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg></span>
                        <span class="field-error">Por favor, insira um celular válido.</span>
                    </div>
                    <button type="button" class="btn-submit" id="nextBtn1">
                        Próximo
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </button>
                </fieldset>

                <fieldset id="step2" class="form-step" hidden>
                    <div class="field" id="field-propriedade">
                        <label for="propriedade">Nome da Propriedade <span class="req">*</span></label>
                        <input type="text" id="propriedade" name="empresa" placeholder="Fazenda Santa Cruz" required autocomplete="organization">
                        <span class="field-error">Por favor, insira o nome da propriedade.</span>
                    </div>
                    <div class="field" id="field-estado">
                        <label for="estado">Estado <span class="req">*</span></label>
                        <select id="estado" name="estado" required>
                            <option value="" disabled selected>Selecione seu estado</option>
                            <option>Acre</option><option>Alagoas</option><option>Amapá</option>
                            <option>Amazonas</option><option>Bahia</option><option>Ceará</option>
                            <option>Distrito Federal</option><option>Espírito Santo</option>
                            <option>Goiás</option><option>Maranhão</option><option>Mato Grosso</option>
                            <option>Mato Grosso do Sul</option><option>Minas Gerais</option>
                            <option>Pará</option><option>Paraíba</option><option>Paraná</option>
                            <option>Pernambuco</option><option>Piauí</option>
                            <option>Rio de Janeiro</option><option>Rio Grande do Norte</option>
                            <option>Rio Grande do Sul</option><option>Rondônia</option>
                            <option>Roraima</option><option>Santa Catarina</option>
                            <option>São Paulo</option><option>Sergipe</option><option>Tocantins</option>
                        </select>
                        <span class="field-error">Por favor, selecione seu estado.</span>
                    </div>
                    <div class="field" id="field-hectares">
                        <label for="hectares">Área Total (hectares)</label>
                        <input type="number" id="hectares" name="hectares" placeholder="Ex: 250" min="1" autocomplete="off">
                    </div>
                    <div class="field" id="field-cultura">
                        <label for="cultura">Principal Cultura <span class="req">*</span></label>
                        <select id="cultura" name="cultura" required>
                            <option value="" disabled selected>Selecione a cultura</option>
                            <option>Soja</option><option>Milho</option><option>Cana-de-Açúcar</option>
                            <option>Café</option><option>Algodão</option><option>Arroz</option>
                            <option>Trigo</option><option>Feijão</option><option>Pecuária</option>
                            <option>Horticultura</option><option>Fruticultura</option><option>Outras</option>
                        </select>
                        <span class="field-error">Por favor, selecione a cultura principal.</span>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" id="backBtn2">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                            Voltar
                        </button>
                        <button type="button" class="btn-submit" id="nextBtn2">
                            Próximo
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                </fieldset>

                <fieldset id="step3" class="form-step" hidden>
                    <div class="field" id="field-senha">
                        <label for="senha">Senha <span class="req">*</span></label>
                        <input type="password" id="senha" name="senha" placeholder="Mínimo 8 caracteres" required class="has-icon" autocomplete="new-password">
                        <span class="field-icon field-icon--button" id="toggleSenha" role="button" aria-label="Mostrar senha" tabindex="0">
                            <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </span>
                        <div class="strength-bar" id="strengthBar" aria-hidden="true">
                            <span id="sb1"></span><span id="sb2"></span><span id="sb3"></span><span id="sb4"></span>
                        </div>
                        <span class="strength-label" id="strengthLabel"></span>
                        <span class="field-error">A senha deve ter no mínimo 8 caracteres.</span>
                    </div>
                    <div class="field" id="field-confirmar">
                        <label for="confirmar">Confirmar Senha <span class="req">*</span></label>
                        <input type="password" id="confirmar" name="confirma" placeholder="Repita sua senha" required class="has-icon" autocomplete="new-password">
                        <span class="field-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
                        <span class="field-error">As senhas não coincidem.</span>
                    </div>
                    <div class="field-check">
                        <input type="checkbox" id="termos" name="lgpd" required value="1">
                        <label for="termos">Li e aceito os <a href="#">Termos de Uso</a> e a <a href="#">Política de Privacidade</a> da Biotech.</label>
                    </div>
                    <div class="field-check">
                        <input type="checkbox" id="newsletter" name="newsletter" value="1">
                        <label for="newsletter">Quero receber novidades, dicas agrícolas e relatórios de mercado por e-mail.</label>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" id="backBtn3">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                            Voltar
                        </button>
                        <button type="submit" class="btn-submit" id="submitBtn">
                            <span class="btn-text">Criar Conta</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        </button>
                    </div>
                </fieldset>
            </form>
        </div>
    </section>
</main>

<script>
    const STEP_FIELDS = {
        1: [['field-nome', 'nome'], ['field-sobrenome', 'sobrenome'], ['field-email', 'email'], ['field-celular', 'celular']],
        2: [['field-propriedade', 'propriedade'], ['field-estado', 'estado'], ['field-cultura', 'cultura']],
    };

    function showStep(n) {
        for (let i = 1; i <= 3; i++) {
            document.getElementById('step' + i).hidden = i !== n;
            const ind = document.getElementById('step' + i + 'Ind');
            ind.classList.toggle('active', i === n);
            ind.classList.toggle('done', i < n);
        }
    }

    function validateField(fieldEl, inputEl) {
        const ok = inputEl.checkValidity() && inputEl.value.trim() !== '';
        fieldEl.classList.toggle('invalid', !ok);
        fieldEl.classList.toggle('valid', ok);
        return ok;
    }

    function validateStep(n) {
        return (STEP_FIELDS[n] || []).every(([fieldId, inputId]) =>
            validateField(document.getElementById(fieldId), document.getElementById(inputId))
        );
    }

    document.getElementById('nextBtn1').addEventListener('click', () => { if (validateStep(1)) showStep(2); });
    document.getElementById('nextBtn2').addEventListener('click', () => { if (validateStep(2)) showStep(3); });
    document.getElementById('backBtn2').addEventListener('click', () => showStep(1));
    document.getElementById('backBtn3').addEventListener('click', () => showStep(2));

    // Máscara de telefone
    document.getElementById('celular').addEventListener('input', function () {
        let v = this.value.replace(/\D/g, '').slice(0, 11);
        if (v.length > 6) v = `(${v.slice(0, 2)}) ${v.slice(2, 7)}-${v.slice(7)}`;
        else if (v.length > 2) v = `(${v.slice(0, 2)}) ${v.slice(2)}`;
        else if (v.length > 0) v = `(${v}`;
        this.value = v;
    });

    // Força da senha
    const STRENGTH_COLORS = ['#e74c3c', '#e67e22', '#f39c12', '#2ecc71'];
    const STRENGTH_LABELS = ['Muito fraca', 'Fraca', 'Boa', 'Forte'];
    const strengthBars = [1, 2, 3, 4].map(i => document.getElementById('sb' + i));
    const strengthLabel = document.getElementById('strengthLabel');

    document.getElementById('senha').addEventListener('input', function () {
        const v = this.value;
        let score = 0;
        if (v.length >= 8) score++;
        if (/[A-Z]/.test(v)) score++;
        if (/[0-9]/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v)) score++;

        strengthBars.forEach((bar, i) => {
            bar.style.background = i < score ? STRENGTH_COLORS[score - 1] : 'rgba(255,255,255,.08)';
        });
        strengthLabel.textContent = v.length ? STRENGTH_LABELS[score - 1] || STRENGTH_LABELS[0] : '';
        strengthLabel.style.color = v.length ? STRENGTH_COLORS[score - 1] : '';
    });

    // Mostrar/ocultar senha
    const EYE_OPEN = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
    const EYE_CLOSED = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>';

    function togglePasswordVisibility() {
        const input = document.getElementById('senha');
        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        document.getElementById('eyeIcon').innerHTML = showing ? EYE_OPEN : EYE_CLOSED;
        document.getElementById('toggleSenha').setAttribute('aria-label', showing ? 'Mostrar senha' : 'Ocultar senha');
    }

    const toggleSenhaEl = document.getElementById('toggleSenha');
    toggleSenhaEl.addEventListener('click', togglePasswordVisibility);
    toggleSenhaEl.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            togglePasswordVisibility();
        }
    });

    // Validação ao perder o foco
    ['nome', 'sobrenome', 'email', 'celular', 'propriedade', 'estado', 'cultura'].forEach(id => {
        const input = document.getElementById(id);
        if (!input) return;
        const field = input.closest('.field');
        input.addEventListener('blur', () => { if (input.value) validateField(field, input); });
    });

    // Envio final
    document.getElementById('signupForm').addEventListener('submit', function (e) {
        const senha = document.getElementById('senha');
        const confirmar = document.getElementById('confirmar');
        const termos = document.getElementById('termos');
        let ok = true;

        const senhaValida = senha.value.length >= 8;
        document.getElementById('field-senha').classList.toggle('invalid', !senhaValida);
        document.getElementById('field-senha').classList.toggle('valid', senhaValida);
        if (!senhaValida) ok = false;

        const senhasIguais = senha.value === confirmar.value;
        if (senhaValida) {
            document.getElementById('field-confirmar').classList.toggle('invalid', !senhasIguais);
            document.getElementById('field-confirmar').classList.toggle('valid', senhasIguais);
        }
        if (!senhasIguais) ok = false;

        if (!termos.checked) {
            alert('Por favor, aceite os Termos de Uso para continuar.');
            ok = false;
        }

        if (!ok) {
            e.preventDefault();
            return;
        }

        document.getElementById('submitBtn').disabled = true;
    });
</script>
</body>
</html>