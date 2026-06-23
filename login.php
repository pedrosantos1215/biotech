<?php
session_start();

if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

$erro   = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host  = 'localhost';
    $banco = 'biotech';
    $usr   = 'root';
    $pwd   = '';

    $conn = new mysqli($host, $usr, $pwd, $banco);
    $conn->set_charset('utf8mb4');

    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha']      ?? '';

    if (empty($email) || empty($senha)) {
        $erro = 'Preencha todos os campos.';
    } else {
        $stmt = $conn->prepare('SELECT id, nome, senha FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $usuario = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$usuario || !password_verify($senha, $usuario['senha'])) {
            $erro = 'E-mail ou senha incorretos.';
        } else {
            session_regenerate_id(true);
            $_SESSION['usuario_id']   = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            header('Location: dashboard.php');
            exit;
        }
    }
    $conn->close();
}

if (isset($_GET['saiu']) && $_GET['saiu'] === '1') {
    $sucesso = 'Você saiu da sua conta com sucesso.';
}
if (isset($_GET['cadastro']) && $_GET['cadastro'] === '1') {
    $sucesso = 'Conta criada com sucesso! Faça login para continuar.';
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Biotech — Gestão Inteligente de Agronegócios</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="login.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

    <style>
        .modal-overlay {
            position: fixed; inset: 0; z-index: 1000;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
            display: flex; align-items: center; justify-content: center;
            padding: 20px;
            opacity: 0; pointer-events: none;
            transition: opacity .25s ease;
        }
        .modal-overlay.open { opacity: 1; pointer-events: all; }
        .modal-box {
            background: #132117; border: 1px solid #2a4030; border-radius: 20px;
            padding: 40px 44px; width: 100%; max-width: 420px; position: relative;
            transform: translateY(20px) scale(.97); transition: transform .25s ease;
        }
        .modal-overlay.open .modal-box { transform: translateY(0) scale(1); }
        .modal-close {
            position: absolute; top: 16px; right: 18px;
            background: none; border: none; color: #6b8a70;
            font-size: 22px; cursor: pointer; transition: color .2s;
        }
        .modal-close:hover { color: #e8f0e4; }
        .modal-icon { font-size: 28px; margin-bottom: 14px; }
        .modal-title { font-family:'Outfit',sans-serif; font-size:22px; font-weight:700; color:#e8f0e4; margin-bottom:6px; }
        .modal-sub { font-size:13.5px; color:#6b8a70; margin-bottom:24px; line-height:1.5; }
        .modal-step { display: none; }
        .modal-step.active { display: block; }
        .modal-field { margin-bottom: 16px; }
        .modal-field label { display:block; font-size:12px; color:#6b8a70; margin-bottom:6px; }
        .modal-field input {
            width:100%; padding:11px 14px; background:#0d1a0f;
            border:1px solid #2a4030; border-radius:9px; color:#e8f0e4;
            font-family:'DM Sans',sans-serif; font-size:14px; outline:none; transition:border-color .2s;
        }
        .modal-field input:focus { border-color:#7ec850; }
        .modal-field-error { font-size:11.5px; color:#e05c5c; margin-top:4px; display:block; }
        .strength-bar { height:3px; background:#2a4030; border-radius:2px; margin-top:7px; overflow:hidden; }
        .strength-fill { height:100%; border-radius:2px; width:0%; transition:width .3s,background .3s; }
        .strength-lbl { font-size:11px; margin-top:3px; color:#6b8a70; }
        .modal-alert { padding:11px 14px; border-radius:9px; font-size:13px; margin-bottom:16px; display:none; }
        .modal-alert.erro { background:#e05c5c15; border:1px solid #e05c5c30; color:#e05c5c; }
        .modal-btn {
            width:100%; padding:12px; background:#7ec850; color:#0d1a0f;
            font-family:'Outfit',sans-serif; font-size:15px; font-weight:700;
            border:none; border-radius:9px; cursor:pointer; transition:filter .2s; margin-top:4px;
        }
        .modal-btn:hover { filter:brightness(1.1); }
        .modal-btn:disabled { opacity:.6; cursor:not-allowed; }
        .modal-back {
            display:block; text-align:center; margin-top:14px;
            font-size:13px; color:#6b8a70; cursor:pointer;
            background:none; border:none; font-family:'DM Sans',sans-serif; transition:color .2s;
        }
        .modal-back:hover { color:#7ec850; }
        .modal-success { text-align:center; padding:8px 0; }
        .modal-success-icon { font-size:48px; margin-bottom:16px; }
        .modal-success h3 { font-family:'Outfit',sans-serif; font-size:20px; font-weight:700; color:#e8f0e4; margin-bottom:8px; }
        .modal-success p { font-size:13.5px; color:#6b8a70; margin-bottom:22px; }
    </style>
</head>
<body>

<div class="login-wrapper">
    <div class="login-left" aria-hidden="true">
        <div class="left-brand">
            <div class="left-logo">BIOTECH</div>
            <div class="left-tagline">Gestão Inteligente de Agronegócios</div>
        </div>
        <div class="left-copy">
            <span class="left-label">Plataforma ERP — BioTech</span>
            <h2 class="left-headline">O Futuro da<br><em>Gestão Agrícola</em><br>é Digital</h2>
            <p class="left-desc">Da semente ao relatório financeiro — otimize sua produção com dados precisos e gestão estratégica de ponta a ponta.</p>
        </div>
        <div class="left-stats">
            <div class="stat-item"><span class="stat-num">34%</span><span class="stat-lbl">Produtividade</span></div>
            <div class="stat-item"><span class="stat-num">24/7</span><span class="stat-lbl">Suporte</span></div>
        </div>
    </div>

    <main class="login-right">
        <p class="form-tag">Plataforma BioTech</p>
        <h1 class="form-title">Bem-vindo de volta</h1>
        <p class="form-sub">Acesse sua conta para continuar</p>

        <?php if ($erro): ?>
            <div class="alert-error" role="alert"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>
        <?php if ($sucesso): ?>
            <div class="alert-success" role="status"><?= htmlspecialchars($sucesso) ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST" novalidate id="loginForm">
            <div class="field">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" placeholder="seu@email.com.br" required autocomplete="username" autofocus>
                <span class="field-error" id="emailError"></span>
            </div>
            <div class="field">
                <div class="field-row">
                    <label for="senha">Senha</label>
                    <a href="#" class="forgot" id="btnEsqueceuSenha">Esqueceu a senha?</a>
                </div>
                <input type="password" id="senha" name="senha" placeholder="••••••••" required autocomplete="current-password">
                <span class="field-error" id="senhaError"></span>
            </div>
            <div class="check-row">
                <input type="checkbox" id="remember" name="remember" value="1">
                <label for="remember">Manter conectado</label>
            </div>
            <button type="submit" class="btn-login" id="submitBtn">
                <span class="btn-text">Entrar</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                <span class="btn-spinner" aria-hidden="true"></span>
            </button>
        </form>

        <div class="divider" aria-hidden="true">
            <div class="divider-line"></div><span>ou</span><div class="divider-line"></div>
        </div>
        <a href="cadastro.php" class="btn-demo">Criar conta gratuitamente</a>
        <p class="signup-row">Ainda não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
    </main>
</div>

<!-- MODAL REDEFINIR SENHA -->
<div class="modal-overlay" id="modalOverlay" role="dialog" aria-modal="true" aria-label="Redefinir senha">
    <div class="modal-box">
        <button class="modal-close" id="modalClose" aria-label="Fechar">×</button>

        <div class="modal-step active" id="mStep1">
            <div class="modal-icon">🔑</div>
            <div class="modal-title">Redefinir senha</div>
            <div class="modal-sub">Informe o e-mail cadastrado na sua conta.</div>
            <div class="modal-alert erro" id="mErro1"></div>
            <div class="modal-field">
                <label for="mEmail">E-mail</label>
                <input type="email" id="mEmail" placeholder="seu@email.com.br"/>
                <span class="modal-field-error" id="mEmailErr"></span>
            </div>
            <button class="modal-btn" id="mBtn1" onclick="mVerificarEmail()">Continuar →</button>
        </div>

        <div class="modal-step" id="mStep2">
            <div class="modal-icon">🔒</div>
            <div class="modal-title">Nova senha</div>
            <div class="modal-sub">Escolha uma senha segura para sua conta.</div>
            <div class="modal-alert erro" id="mErro2"></div>
            <div class="modal-field">
                <label for="mNovaSenha">Nova senha</label>
                <input type="password" id="mNovaSenha" placeholder="••••••••" oninput="mMedirForca(this.value)"/>
                <div class="strength-bar"><div class="strength-fill" id="mStrFill"></div></div>
                <div class="strength-lbl" id="mStrLbl"></div>
                <span class="modal-field-error" id="mSenhaErr"></span>
            </div>
            <div class="modal-field">
                <label for="mConfirmar">Confirmar senha</label>
                <input type="password" id="mConfirmar" placeholder="••••••••"/>
                <span class="modal-field-error" id="mConfirmErr"></span>
            </div>
            <button class="modal-btn" id="mBtn2" onclick="mRedefinir()">Salvar nova senha</button>
            <button class="modal-back" onclick="mIrStep(1)">← Usar outro e-mail</button>
        </div>

        <div class="modal-step" id="mStep3">
            <div class="modal-success">
                <div class="modal-success-icon">✅</div>
                <h3>Senha redefinida!</h3>
                <p>Sua senha foi atualizada com sucesso.</p>
                <button class="modal-btn" onclick="fecharModal()">Fazer login</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('loginForm').addEventListener('submit', function(e) {
        let valido = true;
        const email = document.getElementById('email');
        const senha = document.getElementById('senha');
        const emailErr = document.getElementById('emailError');
        const senhaErr = document.getElementById('senhaError');
        emailErr.textContent = ''; senhaErr.textContent = '';
        email.classList.remove('is-invalid'); senha.classList.remove('is-invalid');
        if (!email.value || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
            emailErr.textContent = 'Informe um e-mail válido.';
            email.classList.add('is-invalid'); valido = false;
        }
        if (senha.value.length < 6) {
            senhaErr.textContent = 'Informe sua senha.';
            senha.classList.add('is-invalid'); valido = false;
        }
        if (!valido) { e.preventDefault(); return; }
        const btn = document.getElementById('submitBtn');
        btn.disabled = true; btn.classList.add('loading');
    });

    let mEmailConfirmado = '';
    const overlay = document.getElementById('modalOverlay');

    function abrirModal() { mIrStep(1); overlay.classList.add('open'); document.getElementById('mEmail').focus(); }
    function fecharModal() { overlay.classList.remove('open'); }

    document.getElementById('btnEsqueceuSenha').addEventListener('click', e => { e.preventDefault(); abrirModal(); });
    document.getElementById('modalClose').addEventListener('click', fecharModal);
    overlay.addEventListener('click', e => { if (e.target === overlay) fecharModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') fecharModal(); });

    function mIrStep(n) {
        document.querySelectorAll('.modal-step').forEach(s => s.classList.remove('active'));
        document.getElementById('mStep' + n).classList.add('active');
    }
    function mMostrarErro(id, msg) { const el = document.getElementById(id); el.textContent = msg; el.style.display = 'block'; }
    function mLimparErro(id) { const el = document.getElementById(id); el.textContent = ''; el.style.display = 'none'; }

    function mMedirForca(senha) {
        let score = 0;
        if (senha.length >= 6) score++;
        if (senha.length >= 10) score++;
        if (/[A-Z]/.test(senha)) score++;
        if (/[0-9]/.test(senha)) score++;
        if (/[^A-Za-z0-9]/.test(senha)) score++;
        const niveis = [
            {pct:'0%',cor:'',txt:''},
            {pct:'25%',cor:'#e05c5c',txt:'Muito fraca'},
            {pct:'50%',cor:'#c8a84b',txt:'Fraca'},
            {pct:'70%',cor:'#c8a84b',txt:'Média'},
            {pct:'88%',cor:'#7ec850',txt:'Forte'},
            {pct:'100%',cor:'#7ec850',txt:'Muito forte'},
        ];
        const n = niveis[score];
        const fill = document.getElementById('mStrFill');
        const lbl = document.getElementById('mStrLbl');
        fill.style.width = n.pct; fill.style.background = n.cor;
        lbl.textContent = n.txt; lbl.style.color = n.cor;
    }

    function mVerificarEmail() {
        mLimparErro('mErro1'); mLimparErro('mEmailErr');
        const email = document.getElementById('mEmail').value.trim();
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            document.getElementById('mEmail').classList.add('is-invalid');
            document.getElementById('mEmailErr').textContent = 'Informe um e-mail válido.';
            return;
        }
        document.getElementById('mEmail').classList.remove('is-invalid');
        const btn = document.getElementById('mBtn1');
        btn.disabled = true; btn.textContent = 'Verificando…';
        fetch('verificar_email.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'email=' + encodeURIComponent(email)
        })
        .then(r => r.json())
        .then(d => {
            btn.disabled = false; btn.textContent = 'Continuar →';
            if (d.ok) { mEmailConfirmado = email; mIrStep(2); document.getElementById('mNovaSenha').focus(); }
            else mMostrarErro('mErro1', d.erro || 'E-mail não encontrado.');
        })
        .catch(() => { btn.disabled = false; btn.textContent = 'Continuar →'; mMostrarErro('mErro1', 'Erro de conexão.'); });
    }

    function mRedefinir() {
        mLimparErro('mErro2'); mLimparErro('mSenhaErr'); mLimparErro('mConfirmErr');
        const nova = document.getElementById('mNovaSenha').value;
        const confirmar = document.getElementById('mConfirmar').value;
        let valido = true;
        if (nova.length < 6) { document.getElementById('mNovaSenha').classList.add('is-invalid'); document.getElementById('mSenhaErr').textContent = 'Mínimo 6 caracteres.'; valido = false; }
        else document.getElementById('mNovaSenha').classList.remove('is-invalid');
        if (nova !== confirmar) { document.getElementById('mConfirmar').classList.add('is-invalid'); document.getElementById('mConfirmErr').textContent = 'As senhas não coincidem.'; valido = false; }
        else document.getElementById('mConfirmar').classList.remove('is-invalid');
        if (!valido) return;
        const btn = document.getElementById('mBtn2');
        btn.disabled = true; btn.textContent = 'Salvando…';
        fetch('redefinir_senha.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'email=' + encodeURIComponent(mEmailConfirmado) + '&senha=' + encodeURIComponent(nova)
        })
        .then(r => r.json())
        .then(d => {
            btn.disabled = false; btn.textContent = 'Salvar nova senha';
            if (d.ok) mIrStep(3);
            else mMostrarErro('mErro2', d.erro || 'Erro ao salvar.');
        })
        .catch(() => { btn.disabled = false; btn.textContent = 'Salvar nova senha'; mMostrarErro('mErro2', 'Erro de conexão.'); });
    }
</script>
</body>
</html>