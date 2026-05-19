<?php
session_start();
require_once __DIR__ . '/config/db.php';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'] ?? '';
    $db = DB::get();

    if ($action === 'login' || $action === 'admin_login') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = trim($_POST['password'] ?? '');
        if (!$email || !$password) { echo json_encode(['success'=>false,'error'=>'Email et mot de passe requis.']); exit; }

        $stmt = $db->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            echo json_encode(['success'=>false,'error'=>'Email ou mot de passe incorrect.']); exit;
        }
        if ($action === 'admin_login' && $user['role'] !== 'admin') {
            echo json_encode(['success'=>false,'error'=>'Ce compte n\'a pas les droits administrateur.']); exit;
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        session_regenerate_id(true);
        $redirect = ($user['role'] === 'admin' && $action === 'admin_login') ? 'admin.php' : 'index.php';
        echo json_encode(['success'=>true,'redirect'=>$redirect,'user'=>['name'=>$user['name'],'role'=>$user['role']]]); exit;
    }

    if ($action === 'register') {
        $name = htmlspecialchars(trim($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = htmlspecialchars(trim($_POST['phone'] ?? ''), ENT_QUOTES, 'UTF-8');
        $password = trim($_POST['password'] ?? '');

        if (!$name || !$email || !$password) { echo json_encode(['success'=>false,'error'=>'Tous les champs sont requis.']); exit; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { echo json_encode(['success'=>false,'error'=>'Email invalide.']); exit; }
        if (strlen($password) < 6) { echo json_encode(['success'=>false,'error'=>'Mot de passe: minimum 6 caractères.']); exit; }

        $check = $db->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) { echo json_encode(['success'=>false,'error'=>'Cet email est déjà utilisé.']); exit; }

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $ins = $db->prepare('INSERT INTO users (name, email, password, phone, role) VALUES (?,?,?,?,?)');
        $ins->execute([$name, $email, $hash, $phone, 'client']);
        $_SESSION['user_id'] = $db->lastInsertId();
        $_SESSION['role'] = 'client';
        session_regenerate_id(true);
        echo json_encode(['success'=>true,'redirect'=>'index.php','user'=>['name'=>$name,'role'=>'client']]); exit;
    }

    echo json_encode(['success'=>false,'error'=>'Action inconnue.']); exit;
}

// If already logged in, redirect
if (!empty($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') { header('Location: admin.php'); exit; }
    header('Location: index.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="description" content="Connexion à Maroc PC — La tech au goût du Maroc"/>
  <title>Login — MAROC PC</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap" rel="stylesheet"/>
  <style>
    *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
    :root {
      --bg: #03030C; --surface: #0A0A1A; --elevated: #121226; --card: #18183A;
      --crimson: #FF1744; --crimson-d: #CC0030; --cyan: #00E5FF; --gold: #FFB800;
      --text: #F0F0FF; --text-muted: #8888AA; --text-dim: #55557A;
      --border: rgba(255,255,255,0.07); --border-h: rgba(255,255,255,0.14);
      --grad: linear-gradient(135deg, #FF1744 0%, #FF6B35 100%);
      --ease: cubic-bezier(0.16, 1, 0.3, 1);
    }
    html { scroll-behavior: smooth; font-size: 16px; }
    body {
      font-family: 'DM Sans', system-ui, sans-serif; background: var(--bg); color: var(--text);
      min-height: 100vh; display: flex; overflow-x: hidden;
      -webkit-font-smoothing: antialiased;
    }
    ::selection { background: rgba(255,23,68,0.3); }

    /* ── Ambient */
    .ambient { position: fixed; inset: 0; z-index: 0; pointer-events: none; overflow: hidden; }
    .orb { position: absolute; border-radius: 50%; filter: blur(120px); animation: orbFloat 20s ease-in-out infinite; }
    .orb-1 { width: 500px; height: 500px; background: rgba(255,23,68,0.1); top: -10%; left: -10%; }
    .orb-2 { width: 400px; height: 400px; background: rgba(0,229,255,0.06); bottom: -10%; right: -10%; animation-delay: -10s; }
    .orb-3 { width: 300px; height: 300px; background: rgba(255,184,0,0.05); top: 50%; left: 50%; animation-delay: -5s; }
    @keyframes orbFloat { 0%,100%{transform:translate(0,0)} 25%{transform:translate(30px,-40px)} 50%{transform:translate(-20px,30px)} 75%{transform:translate(25px,20px)} }

    /* ── Layout */
    .login-page { display: flex; width: 100%; min-height: 100vh; position: relative; z-index: 1; }

    /* ── Left Panel (Brand) */
    .brand-panel {
      flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center;
      padding: 3rem; position: relative; overflow: hidden;
      background: linear-gradient(135deg, #0A0A1A 0%, #121226 100%);
    }
    .brand-panel::before {
      content: ''; position: absolute; inset: 0;
      background: radial-gradient(circle at 30% 50%, rgba(255,23,68,0.08), transparent 50%),
                  radial-gradient(circle at 70% 70%, rgba(0,229,255,0.05), transparent 50%);
    }
    .brand-content { position: relative; z-index: 1; text-align: center; max-width: 420px; }
    .brand-logo { font-family: 'Syne', sans-serif; font-size: 3rem; font-weight: 800; letter-spacing: 0.08em; margin-bottom: 1.5rem; }
    .brand-logo span { background: var(--grad); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
    .brand-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: var(--crimson); box-shadow: 0 0 12px var(--crimson); margin-left: 4px; animation: pulse 2s infinite; vertical-align: super; }
    @keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:0.5;transform:scale(0.8)} }
    .brand-tagline { font-size: 1.2rem; color: var(--text-muted); line-height: 1.7; margin-bottom: 2rem; }
    .brand-features { display: flex; flex-direction: column; gap: 1rem; text-align: left; }
    .brand-feature { display: flex; align-items: center; gap: 1rem; padding: 0.875rem 1.25rem; background: rgba(255,255,255,0.02); border: 1px solid var(--border); border-radius: 16px; transition: all 0.3s; }
    .brand-feature:hover { border-color: var(--border-h); background: rgba(255,255,255,0.04); transform: translateX(4px); }
    .brand-feature-icon { width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
    .bf-1 .brand-feature-icon { background: rgba(255,23,68,0.1); }
    .bf-2 .brand-feature-icon { background: rgba(0,229,255,0.1); }
    .bf-3 .brand-feature-icon { background: rgba(255,184,0,0.1); }
    .brand-feature-text { font-size: 0.875rem; color: var(--text-muted); }
    .brand-feature-text strong { color: var(--text); display: block; margin-bottom: 2px; }

    /* ── Right Panel (Forms) */
    .form-panel {
      width: 520px; flex-shrink: 0; display: flex; flex-direction: column; justify-content: center;
      padding: 3rem; position: relative; background: var(--surface);
      border-left: 1px solid var(--border);
    }
    .form-container { max-width: 400px; width: 100%; margin: 0 auto; }

    /* ── Tab Navigation */
    .auth-tabs { display: flex; gap: 4px; background: var(--elevated); border-radius: 14px; padding: 4px; margin-bottom: 2rem; }
    .auth-tab {
      flex: 1; padding: 0.75rem 0.5rem; text-align: center; border-radius: 11px; border: none;
      font-family: 'DM Sans', sans-serif; font-size: 0.8125rem; font-weight: 600; cursor: pointer;
      color: var(--text-dim); background: transparent; transition: all 0.35s var(--ease);
    }
    .auth-tab:hover { color: var(--text-muted); }
    .auth-tab.active { background: var(--grad); color: white; box-shadow: 0 4px 16px rgba(255,23,68,0.3); }
    .auth-tab.admin-tab.active { background: linear-gradient(135deg, #00E5FF, #007CF0); box-shadow: 0 4px 16px rgba(0,229,255,0.3); }

    /* ── Forms */
    .auth-form { display: none; animation: formIn 0.4s var(--ease); }
    .auth-form.active { display: block; }
    @keyframes formIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }

    .form-title { font-family: 'Syne', sans-serif; font-size: 1.6rem; font-weight: 800; margin-bottom: 0.375rem; line-height: 1.2; }
    .form-title .accent { background: var(--grad); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
    .form-subtitle { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.75rem; }
    .form-subtitle.admin-sub { color: var(--cyan); }

    .input-group { margin-bottom: 1.125rem; }
    .input-group label { display: block; font-size: 0.78rem; font-weight: 600; color: var(--text-muted); margin-bottom: 6px; letter-spacing: 0.04em; text-transform: uppercase; }
    .input-wrap {
      display: flex; align-items: center; gap: 0.75rem; padding: 0 1rem;
      background: var(--elevated); border: 1.5px solid var(--border); border-radius: 14px;
      transition: border-color 0.3s, box-shadow 0.3s;
    }
    .input-wrap:focus-within { border-color: var(--crimson); box-shadow: 0 0 0 3px rgba(255,23,68,0.1); }
    .input-wrap.admin-focus:focus-within { border-color: var(--cyan); box-shadow: 0 0 0 3px rgba(0,229,255,0.1); }
    .input-icon { font-size: 1.1rem; flex-shrink: 0; opacity: 0.5; }
    .input-wrap input {
      flex: 1; padding: 0.875rem 0; background: none; border: none; outline: none;
      color: var(--text); font-family: inherit; font-size: 0.9375rem;
    }
    .input-wrap input::placeholder { color: var(--text-dim); }

    .submit-btn {
      width: 100%; padding: 0.9rem; border: none; border-radius: 14px;
      font-family: 'Syne', sans-serif; font-size: 1rem; font-weight: 700;
      color: white; background: var(--grad); cursor: pointer;
      box-shadow: 0 4px 20px rgba(255,23,68,0.3);
      transition: all 0.3s var(--ease); position: relative; overflow: hidden;
      margin-top: 0.5rem;
    }
    .submit-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(255,23,68,0.45); }
    .submit-btn:active { transform: translateY(0); }
    .submit-btn.admin-btn { background: linear-gradient(135deg, #00E5FF, #007CF0); box-shadow: 0 4px 20px rgba(0,229,255,0.3); }
    .submit-btn.admin-btn:hover { box-shadow: 0 8px 30px rgba(0,229,255,0.45); }
    .submit-btn:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }

    .admin-badge {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 0.35rem 0.875rem; background: rgba(0,229,255,0.08); border: 1px solid rgba(0,229,255,0.2);
      border-radius: 999px; font-size: 0.72rem; font-weight: 700; color: var(--cyan);
      text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 1rem;
    }

    /* ── Toast */
    .login-toast {
      position: fixed; top: 2rem; right: 2rem; z-index: 9999;
      display: flex; align-items: center; gap: 0.75rem; padding: 1rem 1.5rem;
      background: var(--elevated); border: 1px solid var(--border); border-radius: 14px;
      box-shadow: 0 8px 40px rgba(0,0,0,0.5); transform: translateX(120%);
      transition: transform 0.5s var(--ease); max-width: 380px;
    }
    .login-toast.show { transform: translateX(0); }
    .login-toast.error { border-color: rgba(255,23,68,0.3); }
    .login-toast.success { border-color: rgba(34,197,94,0.3); }
    .toast-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
    .toast-dot.error { background: var(--crimson); box-shadow: 0 0 8px var(--crimson); }
    .toast-dot.success { background: #22c55e; box-shadow: 0 0 8px #22c55e; }
    .toast-msg { font-size: 0.875rem; font-weight: 500; }

    /* ── Back Link */
    .back-link {
      display: inline-flex; align-items: center; gap: 6px;
      position: absolute; top: 2rem; left: 2rem;
      color: var(--text-muted); font-size: 0.875rem; font-weight: 500;
      text-decoration: none; transition: color 0.2s; z-index: 10;
    }
    .back-link:hover { color: var(--text); }

    .form-divider { display: flex; align-items: center; gap: 1rem; margin: 1.25rem 0; color: var(--text-dim); font-size: 0.8rem; }
    .form-divider::before, .form-divider::after { content: ''; flex: 1; height: 1px; background: var(--border); }

    /* ── Loading */
    .spinner-dots { display: inline-flex; gap: 4px; }
    .spinner-dots span { width: 6px; height: 6px; border-radius: 50%; background: white; animation: dotBounce 1.4s infinite ease-in-out; }
    .spinner-dots span:nth-child(1) { animation-delay: 0s; }
    .spinner-dots span:nth-child(2) { animation-delay: 0.2s; }
    .spinner-dots span:nth-child(3) { animation-delay: 0.4s; }
    @keyframes dotBounce { 0%,80%,100%{transform:scale(0)} 40%{transform:scale(1)} }

    /* ── Responsive */
    @media (max-width: 960px) {
      .login-page { flex-direction: column; }
      .brand-panel { min-height: 40vh; padding: 2rem; }
      .form-panel { width: 100%; border-left: none; border-top: 1px solid var(--border); }
    }
    @media (max-width: 480px) {
      .form-panel { padding: 2rem 1.5rem; }
      .brand-features { display: none; }
      .auth-tabs { font-size: 0.75rem; }
    }

    /* ── DENIED OVERLAY ─────────────────────────────── */
    .denied-overlay {
      position: fixed; inset: 0; z-index: 99999;
      background: rgba(0,0,0,0.97);
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      opacity: 0; pointer-events: none;
      transition: opacity 0.15s;
    }
    .denied-overlay.active { opacity: 1; pointer-events: all; }
    .denied-overlay.active .denied-icon { animation: deniedPulse 0.6s var(--ease); }
    .denied-overlay.active .denied-text { animation: glitchIn 0.5s var(--ease) 0.2s both; }
    .denied-overlay.active .denied-sub { animation: fadeUp 0.4s var(--ease) 0.5s both; }
    .denied-icon {
      width: 90px; height: 90px; border-radius: 50%;
      border: 3px solid var(--crimson); display: flex; align-items: center; justify-content: center;
      font-size: 2.5rem; margin-bottom: 1.5rem;
      box-shadow: 0 0 40px rgba(255,23,68,0.4), 0 0 80px rgba(255,23,68,0.15), inset 0 0 30px rgba(255,23,68,0.1);
    }
    .denied-text {
      font-family: 'Syne', sans-serif; font-size: clamp(1.8rem, 5vw, 3.5rem); font-weight: 800;
      color: var(--crimson); text-transform: uppercase; letter-spacing: 0.15em;
      text-shadow: 0 0 20px rgba(255,23,68,0.5), 0 0 60px rgba(255,23,68,0.2);
      position: relative;
    }
    .denied-text::before, .denied-text::after {
      content: 'ACCÈS NON AUTORISÉ'; position: absolute; left: 0; top: 0; width: 100%; height: 100%;
      opacity: 0.6;
    }
    .denied-text::before { color: #00E5FF; clip-path: inset(0 0 60% 0); transform: translate(-2px, -1px); }
    .denied-text::after { color: #FFB800; clip-path: inset(60% 0 0 0); transform: translate(2px, 1px); }
    .denied-sub {
      color: var(--text-dim); font-size: 0.9rem; margin-top: 1rem;
      letter-spacing: 0.1em; text-transform: uppercase;
    }
    .denied-scanline {
      position: absolute; inset: 0; pointer-events: none;
      background: repeating-linear-gradient(0deg, transparent, transparent 2px, rgba(255,23,68,0.03) 2px, rgba(255,23,68,0.03) 4px);
      animation: scanMove 4s linear infinite;
    }
    .denied-overlay.shake { animation: screenShake 0.5s var(--ease); }
    @keyframes deniedPulse { 0%{transform:scale(0.3);opacity:0} 50%{transform:scale(1.15)} 100%{transform:scale(1);opacity:1} }
    @keyframes glitchIn { 0%{opacity:0;transform:translateX(-20px) skewX(10deg)} 30%{transform:translateX(10px) skewX(-5deg)} 60%{transform:translateX(-5px) skewX(2deg)} 100%{opacity:1;transform:translateX(0) skewX(0)} }
    @keyframes fadeUp { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:translateY(0)} }
    @keyframes scanMove { from{background-position-y:0} to{background-position-y:100px} }
    @keyframes screenShake { 0%,100%{transform:translate(0)} 10%{transform:translate(-8px,4px)} 20%{transform:translate(6px,-6px)} 30%{transform:translate(-4px,2px)} 40%{transform:translate(4px,-2px)} 50%{transform:translate(-2px,4px)} }
  </style>
</head>
<body>

<div class="ambient">
  <div class="orb orb-1"></div>
  <div class="orb orb-2"></div>
  <div class="orb orb-3"></div>
</div>

<div class="login-page">
  <!-- LEFT: Brand Panel -->
  <div class="brand-panel">
    <a href="index.php" class="back-link">← Retour au site</a>
    <div class="brand-content">
      <div class="brand-logo">MAROC<span>PC</span><span class="brand-dot"></span></div>
      <p class="brand-tagline">La tech au goût du Maroc.<br>Connecte-toi pour accéder à ton univers.</p>
      <div class="brand-features">
        <div class="brand-feature bf-1">
          <div class="brand-feature-icon">🛒</div>
          <div class="brand-feature-text"><strong>Catalogue Premium</strong>PC, Laptops, GPU, Smartphones & plus</div>
        </div>
        <div class="brand-feature bf-2">
          <div class="brand-feature-icon">🔧</div>
          <div class="brand-feature-text"><strong>Réparation Express</strong>Suivi en temps réel de vos réparations</div>
        </div>
        <div class="brand-feature bf-3">
          <div class="brand-feature-icon">⚡</div>
          <div class="brand-feature-text"><strong>Dashboard Admin</strong>Gérez vos ventes, clients & stock</div>
        </div>
      </div>
    </div>
  </div>

  <!-- RIGHT: Form Panel -->
  <div class="form-panel">
    <div class="form-container">
      <!-- Tab Navigation -->
      <div class="auth-tabs">
        <button class="auth-tab active" data-tab="login">Connexion</button>
        <button class="auth-tab" data-tab="register">Inscription</button>
        <button class="auth-tab admin-tab" data-tab="admin">Admin</button>
      </div>

      <!-- LOGIN FORM -->
      <div class="auth-form active" id="form-login">
        <h2 class="form-title">Bon retour <span class="accent">chez toi</span></h2>
        <p class="form-subtitle">Accède à ton compte Maroc PC</p>
        <div class="input-group">
          <label>Email</label>
          <div class="input-wrap"><span class="input-icon">📧</span><input type="email" id="login-email" placeholder="ton@email.com" autocomplete="email"/></div>
        </div>
        <div class="input-group">
          <label>Mot de passe</label>
          <div class="input-wrap"><span class="input-icon">🔒</span><input type="password" id="login-pwd" placeholder="••••••••" autocomplete="current-password"/></div>
        </div>
        <button class="submit-btn" id="login-btn">Se connecter →</button>
      </div>

      <!-- REGISTER FORM -->
      <div class="auth-form" id="form-register">
        <h2 class="form-title">Rejoins la <span class="accent">communauté</span></h2>
        <p class="form-subtitle">Crée ton compte en quelques secondes</p>
        <div class="input-group">
          <label>Nom complet</label>
          <div class="input-wrap"><span class="input-icon">👤</span><input type="text" id="reg-name" placeholder="Ahmed Benali" autocomplete="name"/></div>
        </div>
        <div class="input-group">
          <label>Email</label>
          <div class="input-wrap"><span class="input-icon">📧</span><input type="email" id="reg-email" placeholder="ton@email.com" autocomplete="email"/></div>
        </div>
        <div class="input-group">
          <label>Téléphone</label>
          <div class="input-wrap"><span class="input-icon">📱</span><input type="tel" id="reg-phone" placeholder="+212 6XX XXX XXX" autocomplete="tel"/></div>
        </div>
        <div class="input-group">
          <label>Mot de passe</label>
          <div class="input-wrap"><span class="input-icon">🔒</span><input type="password" id="reg-pwd" placeholder="Min. 6 caractères" autocomplete="new-password"/></div>
        </div>
        <button class="submit-btn" id="register-btn">Créer mon compte →</button>
      </div>

      <!-- ADMIN LOGIN FORM -->
      <div class="auth-form" id="form-admin">
        <div class="admin-badge">🛡️ Accès sécurisé</div>
        <h2 class="form-title">Panneau <span class="accent" style="background:linear-gradient(135deg,#00E5FF,#007CF0);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent">Admin</span></h2>
        <p class="form-subtitle admin-sub">Connectez-vous avec vos identifiants administrateur</p>
        <div class="input-group">
          <label>Email administrateur</label>
          <div class="input-wrap admin-focus"><span class="input-icon">🛡️</span><input type="email" id="admin-email" placeholder="admin@marocpc.ma" autocomplete="email"/></div>
        </div>
        <div class="input-group">
          <label>Mot de passe</label>
          <div class="input-wrap admin-focus"><span class="input-icon">🔐</span><input type="password" id="admin-pwd" placeholder="••••••••" autocomplete="current-password"/></div>
        </div>
        <button class="submit-btn admin-btn" id="admin-btn">Accéder au Dashboard →</button>
      </div>
    </div>
  </div>
</div>

<!-- Denied Overlay -->
<div class="denied-overlay" id="denied-overlay">
  <div class="denied-scanline"></div>
  <div class="denied-icon">🚫</div>
  <div class="denied-text">ACCÈS NON AUTORISÉ</div>
  <div class="denied-sub">Identifiants invalides — Tentative enregistrée</div>
</div>

<!-- Toast -->
<div class="login-toast" id="toast"><div class="toast-dot" id="toast-dot"></div><span class="toast-msg" id="toast-msg"></span></div>

<script>
'use strict';

// Tab switching
document.querySelectorAll('.auth-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
    tab.classList.add('active');
    document.getElementById('form-' + tab.dataset.tab).classList.add('active');
  });
});

// Toast
function showToast(msg, type = 'error') {
  const el = document.getElementById('toast');
  const dot = document.getElementById('toast-dot');
  const msgEl = document.getElementById('toast-msg');
  el.className = 'login-toast ' + type;
  dot.className = 'toast-dot ' + type;
  msgEl.textContent = msg;
  el.classList.add('show');
  setTimeout(() => el.classList.remove('show'), 4000);
}

// Show denied overlay for admin
function showDenied() {
  const el = document.getElementById('denied-overlay');
  el.classList.add('active', 'shake');
  setTimeout(() => el.classList.remove('shake'), 600);
  setTimeout(() => el.classList.remove('active'), 3200);
}

// Submit helper
async function submitForm(action, data, btn) {
  const originalText = btn.textContent;
  btn.innerHTML = '<span class="spinner-dots"><span></span><span></span><span></span></span>';
  btn.disabled = true;

  try {
    const form = new FormData();
    form.append('action', action);
    Object.entries(data).forEach(([k, v]) => form.append(k, v));

    const res = await fetch('login.php', { method: 'POST', body: form });
    const json = await res.json();

    if (json.success) {
      showToast(`Bienvenue, ${json.user.name}! Redirection...`, 'success');
      setTimeout(() => window.location.href = json.redirect, 800);
    } else {
      if (action === 'admin_login') {
        showDenied();
      } else {
        showToast(json.error || 'Erreur inconnue.');
      }
      btn.textContent = originalText;
      btn.disabled = false;
    }
  } catch (e) {
    showToast('Erreur réseau. Vérifiez votre connexion.');
    btn.textContent = originalText;
    btn.disabled = false;
  }
}

// Login
document.getElementById('login-btn').addEventListener('click', () => {
  submitForm('login', {
    email: document.getElementById('login-email').value,
    password: document.getElementById('login-pwd').value
  }, document.getElementById('login-btn'));
});

// Register
document.getElementById('register-btn').addEventListener('click', () => {
  submitForm('register', {
    name: document.getElementById('reg-name').value,
    email: document.getElementById('reg-email').value,
    phone: document.getElementById('reg-phone').value,
    password: document.getElementById('reg-pwd').value
  }, document.getElementById('register-btn'));
});

// Admin login
document.getElementById('admin-btn').addEventListener('click', () => {
  submitForm('admin_login', {
    email: document.getElementById('admin-email').value,
    password: document.getElementById('admin-pwd').value
  }, document.getElementById('admin-btn'));
});

// Enter key support
document.querySelectorAll('input').forEach(input => {
  input.addEventListener('keydown', e => {
    if (e.key === 'Enter') {
      const form = input.closest('.auth-form');
      form.querySelector('.submit-btn')?.click();
    }
  });
});
</script>
</body>
</html>
