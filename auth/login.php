<?php
require_once '../includes/auth_check.php';
require_once '../config/db.php';

if (isConnecte()) {
    if (isAdmin())          { header('Location: ' . BASE_URL . '/admin/dashboard.php');      exit; }
    elseif (isTechnicien()) { header('Location: ' . BASE_URL . '/technicien/dashboard.php'); exit; }
    else                    { header('Location: ' . BASE_URL . '/utilisateur/espace.php');   exit; }
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matricule    = trim($_POST['matricule']    ?? '');
    $mot_de_passe = trim($_POST['mot_de_passe'] ?? '');

    // Validation matricule : numérique, 1-6 chiffres
    if (!preg_match('/^\d{1,6}$/', $matricule)) {
        $erreur = 'Le matricule doit contenir uniquement des chiffres (max 6).';
    } elseif (empty($mot_de_passe)) {
        $erreur = 'Veuillez saisir votre mot de passe.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE matricule = ? AND actif = 1");
        $stmt->execute([$matricule]);
        $user = $stmt->fetch();

        if ($user && password_verify($mot_de_passe, $user['mot_de_passe'])) {
            // Stocker l'ID temporairement en session pour l'étape OTP
            require_once '../includes/otp.php';
            $smtp_config = require '../config/smtp.php';
            $smtp_error = null;
            $otp_code_generated = null;
            $sent = genererEtEnvoyerOTP($pdo, $user['id'], $user['email'], $user['prenom'], $smtp_error, $otp_code_generated);

            $_SESSION['otp_user_id']    = $user['id'];
            $_SESSION['otp_user_email'] = $user['email'];
            $_SESSION['otp_user_nom']   = $user['prenom'] . ' ' . $user['nom'];
            $_SESSION['otp_mail_sent']  = $sent;

            $is_local_req = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
            if ($sent) {
                unset($_SESSION['otp_mail_error'], $_SESSION['otp_dev_code']);
            } else {
                $_SESSION['otp_mail_error'] = $smtp_error ?: 'Échec de connexion au serveur SMTP.';
                if ($is_local_req && !empty($smtp_config['local_fallback_on_error']) && $otp_code_generated) {
                    $_SESSION['otp_dev_code'] = $otp_code_generated;
                } else {
                    unset($_SESSION['otp_dev_code']);
                }
            }

            header('Location: ' . BASE_URL . '/auth/verify_otp.php');
            exit;
        } else {
            $erreur = 'Matricule ou mot de passe incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
    <style>
        body { margin:0; padding:0; background:#F0F0F0; }
        .top-bar {
            background: #D3D3D3; height: 90px;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 32px; position: fixed; top:0; left:0; right:0; z-index: 1000;
        }
        .top-bar .btn-retour {
            background: transparent; border: 1px solid #575756;
            color: #575756; padding: 6px 14px; border-radius: 6px; font-size: 13px; font-weight: 600; text-decoration: none;
            transition: all 0.2s ease-in-out;
        }
        .top-bar .btn-retour:hover {
            background: #575756; color: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.15);
        }
        .page-wrap { margin-top: 90px; min-height: calc(100vh - 90px); display: flex; }
        .left-panel {
            flex: 1; background: linear-gradient(150deg, #C73D38 0%, #8B1A17 100%);
            display: flex; flex-direction: column; justify-content: center;
            padding: 60px 72px; color: #fff;
        }
        .left-panel .bar { width:56px; height:4px; background:rgba(255,255,255,0.45); border-radius:2px; margin-bottom:28px; }
        .left-panel h1 { font-size:34px; font-weight:700; line-height:1.3; margin-bottom:18px; }
        .left-panel p  { font-size:14px; line-height:1.8; color:rgba(255,255,255,0.85); margin-bottom:32px; }
        .left-panel .feat { display:flex; align-items:center; gap:12px; font-size:14px; color:rgba(255,255,255,0.9); margin-bottom:12px; }
        .left-panel .feat::before { content:'●'; color:rgba(255,255,255,0.6); font-size:18px; }
        .right-panel { flex:1; display:flex; align-items:center; justify-content:center; padding:40px 24px; background:#F5F5F5; }
        .login-box {
            background:#fff; border-radius:14px; padding:40px 36px;
            width:100%; max-width:420px; box-shadow:0 4px 20px rgba(0,0,0,0.08);
        }
        .login-box .icon-wrap {
            width:62px; height:62px; background:#FDECEA; border-radius:50%;
            display:flex; align-items:center; justify-content:center;
            margin:0 auto 20px; font-size:28px;
        }
        .login-box h2   { text-align:center; font-size:22px; font-weight:700; color:#111; margin-bottom:6px; }
        .login-box .sub { text-align:center; font-size:13px; color:#888; margin-bottom:28px; }
        .login-box .form-group { margin-bottom:16px; }
        .login-box .form-group label { display:block; font-size:13px; font-weight:600; color:#444; margin-bottom:7px; }
        .login-box .form-group input {
            width:100%; height:44px; background:#F8F8F8; border:1px solid #E0E0E0;
            border-radius:8px; padding:0 14px; font-size:14px; color:#333;
            box-sizing:border-box; transition:border-color 0.2s;
        }
        .login-box .form-group input:focus { outline:none; border-color:var(--rouge); background:#fff; }
        .login-box .form-group .hint { font-size:11px; color:#aaa; margin-top:4px; }
        .login-box .btn-submit {
            width:100%; height:48px; background:var(--rouge); color:#fff; border:none;
            border-radius:8px; font-size:15px; font-weight:600; cursor:pointer; margin-top:6px;
        }
        .login-box .btn-submit:hover { background:var(--rouge-dark); }
        .divider { text-align:center; color:#ccc; font-size:12px; margin:18px 0; display:flex; align-items:center; gap:10px; }
        .divider::before,.divider::after { content:''; flex:1; height:1px; background:#E5E5E4; }
        .btn-register {
            display:flex; width:100%; height:44px; background:#fff; border:1px solid var(--rouge);
            color:var(--rouge); border-radius:8px; font-size:14px; font-weight:600;
            text-decoration:none; align-items:center; justify-content:center;
        }
        .btn-register:hover { background:#FFF5F5; }
        .roles-info { margin-top:20px; background:#F9F9F9; border-radius:8px; padding:12px 14px; font-size:12px; color:#888; text-align:center; line-height:1.7; }
        .roles-info span { display:inline-block; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:600; margin:2px; }
        .r-admin { background:#FDECEA; color:#C73D38; }
        .r-tech  { background:#E6F1FB; color:#185FA5; }
        .r-user  { background:#E1F5EE; color:#0F6E56; }
        .alert-error { background:#FDECEA; color:#C73D38; border:1px solid #C73D3830; padding:12px 14px; border-radius:8px; font-size:13px; margin-bottom:16px; }
    </style>
</head>
<body>
<nav class="top-bar">
    <a href="<?= BASE_URL ?>/" style="display:flex;align-items:center;text-decoration:none">
        <img src="<?= BASE_URL ?>/assets/img/FR_logo_T.png" alt="Tunisair Handling"
             style="height:130px;mix-blend-mode:normal;">
    </a>
    <a href="<?= BASE_URL ?>/" class="btn-retour">← Accueil</a>
</nav>
<div class="page-wrap">
    <div class="left-panel">
        <div class="bar"></div>
        <h1>Bon retour<br>parmi nous !</h1>
        <p>Connectez-vous avec votre matricule et recevez un code OTP sur votre email.</p>
        <div class="feat">Authentification à deux facteurs (OTP)</div>
        <div class="feat">Accès sécurisé selon votre rôle</div>
        <div class="feat">Suivi des interventions en temps réel</div>
        <div class="feat">Gestion des escalades et validations</div>
    </div>
    <div class="right-panel">
        <div class="login-box">
            <div class="icon-wrap">🔐</div>
            <h2>Connexion</h2>
            <p class="sub">Étape 1 / 2 — Identifiants</p>
            <?php if ($erreur): ?>
            <div class="alert-error">⚠️ <?= htmlspecialchars($erreur) ?></div>
            <?php endif; ?>
            <form method="POST" onsubmit="this.querySelector('.btn-submit').disabled = true; this.querySelector('.btn-submit').innerText = 'Envoi en cours...'; return true;">
                <div class="form-group">
                    <label>Matricule</label>
                    <input type="text" name="matricule" required autofocus
                           pattern="\d{1,6}" maxlength="6"
                           placeholder="Ex: 100001"
                           value="<?= htmlspecialchars($_POST['matricule'] ?? '') ?>"
                           oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                    <div class="hint">Numérique uniquement · 6 chiffres maximum</div>
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" name="mot_de_passe" required placeholder="••••••••">
                </div>
                <button type="submit" class="btn-submit">Continuer →</button>
            </form>
            <div class="divider">ou</div>
            <a href="<?= BASE_URL ?>/utilisateur/inscription.php" class="btn-register">📝 Créer un nouveau compte</a>
            <div class="roles-info">
                Portail unique pour tous les accès<br>
                <span class="r-admin">Responsable</span>
                <span class="r-tech">Technicien</span>
                <span class="r-user">Utilisateur</span>
            </div>
        </div>
    </div>
</div>
</body>
</html>
