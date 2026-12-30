<?php
require_once '../includes/auth_check.php';
require_once '../config/db.php';
require_once '../includes/otp.php';

// Doit venir de login.php
if (empty($_SESSION['otp_user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$user_id = (int)$_SESSION['otp_user_id'];
$erreur  = '';
$info    = $_SESSION['otp_info'] ?? '';
unset($_SESSION['otp_info']);

// Renvoi OTP
if (isset($_GET['resend'])) {
    $stmt = $pdo->prepare("SELECT email, prenom FROM utilisateurs WHERE id = ?");
    $stmt->execute([$user_id]);
    $u = $stmt->fetch();
    if ($u) {
        $smtp_config = require '../config/smtp.php';
        $smtp_error = null;
        $otp_code_generated = null;
        $sent = genererEtEnvoyerOTP($pdo, $user_id, $u['email'], $u['prenom'], $smtp_error, $otp_code_generated);
        $_SESSION['otp_mail_sent'] = $sent;
        if ($sent) {
            unset($_SESSION['otp_mail_error'], $_SESSION['otp_dev_code']);
            $_SESSION['otp_info'] = 'Un nouveau code a été envoyé à votre adresse email.';
        } else {
            $_SESSION['otp_mail_error'] = $smtp_error ?: 'Échec de connexion au serveur SMTP.';
            $is_local_req = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
            if ($is_local_req && !empty($smtp_config['local_fallback_on_error']) && $otp_code_generated) {
                $_SESSION['otp_dev_code'] = $otp_code_generated;
            } else {
                unset($_SESSION['otp_dev_code']);
            }
        }
    }
    header('Location: ' . BASE_URL . '/auth/verify_otp.php');
    exit;
}

$mail_sent  = $_SESSION['otp_mail_sent']  ?? true;
$mail_error = $_SESSION['otp_mail_error'] ?? '';
$dev_code   = $_SESSION['otp_dev_code']   ?? '';

// ============================================================
// MODE DEV : bypass OTP automatique (supprimer en production)
// ============================================================
define('DEV_MODE', false);

if (DEV_MODE) {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    $_SESSION['user_id']     = $user['id'];
    $_SESSION['user_nom']    = $user['nom'];
    $_SESSION['user_prenom'] = $user['prenom'];
    $_SESSION['user_role']   = $user['role'];

    unset($_SESSION['otp_user_id'], $_SESSION['otp_user_email'], $_SESSION['otp_user_nom']);

    if ($user['role'] === 'admin')          { header('Location: ' . BASE_URL . '/admin/dashboard.php');      exit; }
    elseif ($user['role'] === 'technicien') { header('Location: ' . BASE_URL . '/technicien/dashboard.php'); exit; }
    else                                    { header('Location: ' . BASE_URL . '/utilisateur/espace.php');   exit; }
}



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['otp_code'] ?? '');

    if (!preg_match('/^\d{6}$/', $code)) {
        $erreur = 'Le code OTP doit contenir exactement 6 chiffres.';
    } else {
        if (verifierOTP($pdo, $user_id, $code)) {
            // OTP valide → créer la session complète
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();

            $_SESSION['user_id']     = $user['id'];
            $_SESSION['user_nom']    = $user['nom'];
            $_SESSION['user_prenom'] = $user['prenom'];
            $_SESSION['user_role']   = $user['role'];

            // Nettoyer les variables OTP
            unset(
                $_SESSION['otp_user_id'],
                $_SESSION['otp_user_email'],
                $_SESSION['otp_user_nom'],
                $_SESSION['otp_mail_sent'],
                $_SESSION['otp_mail_error'],
                $_SESSION['otp_dev_code']
            );

            if ($user['role'] === 'admin')          { header('Location: ' . BASE_URL . '/admin/dashboard.php');      exit; }
            elseif ($user['role'] === 'technicien') { header('Location: ' . BASE_URL . '/technicien/dashboard.php'); exit; }
            else                                    { header('Location: ' . BASE_URL . '/utilisateur/espace.php');   exit; }
        } else {
            $erreur = 'Code incorrect ou expiré. Vérifiez votre email ou demandez un nouveau code.';
        }
    }
}

// Masquer l'email partiellement pour affichage
$email_display = $_SESSION['otp_user_email'] ?? '';
if ($email_display) {
    $parts = explode('@', $email_display);
    $masked = substr($parts[0], 0, 2) . str_repeat('*', max(0, strlen($parts[0]) - 2)) . '@' . $parts[1];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification OTP — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
    <style>
        body { margin:0; background:#F0F0F0; }
        .top-bar {
            background:#D3D3D3; height:90px; display:flex; align-items:center;
            justify-content:space-between; padding:0 32px; position:fixed; top:0; left:0; right:0; z-index:1000;
        }
        .top-bar .btn-back {
            background:transparent; border:1px solid #575756;
            color:#575756; padding:6px 14px; border-radius:6px; font-size:13px; font-weight: 600; text-decoration:none;
            transition: all 0.2s ease-in-out;
        }
        .top-bar .btn-back:hover {
            background: #575756; color: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.15);
        }
        .page-wrap { margin-top: 90px; min-height: calc(100vh - 90px); display:flex; align-items:center; justify-content:center; padding:40px 24px; }
        .otp-box {
            background:#fff; border-radius:16px; padding:48px 40px;
            width:100%; max-width:440px; box-shadow:0 4px 24px rgba(0,0,0,0.1); text-align:center;
        }
        .otp-icon { width:72px; height:72px; background:#E6F1FB; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 24px; font-size:32px; }
        .otp-box h2 { font-size:22px; font-weight:700; color:#111; margin-bottom:8px; }
        .otp-box .sub { font-size:13px; color:#888; line-height:1.6; margin-bottom:28px; }
        .otp-box .sub strong { color:#333; }
        .otp-input-wrap { display:flex; justify-content:center; gap:8px; margin-bottom:20px; }
        .otp-input-wrap input {
            width:44px; height:52px; text-align:center; font-size:22px; font-weight:700;
            border:2px solid #E0E0E0; border-radius:8px; background:#F8F8F8; color:#333;
            transition:border-color 0.2s;
        }
        .otp-input-wrap input:focus { outline:none; border-color:var(--rouge); background:#fff; }
        .hidden-otp { display:none; }
        .btn-verify {
            width:100%; height:48px; background:var(--rouge); color:#fff; border:none;
            border-radius:8px; font-size:15px; font-weight:600; cursor:pointer; margin-bottom:16px;
        }
        .btn-verify:hover { background:var(--rouge-dark); }
        .resend-link { font-size:13px; color:#888; }
        .resend-link a { color:var(--rouge); font-weight:600; text-decoration:none; }
        .resend-link a:hover { text-decoration:underline; }
        .back-link { display:block; margin-top:16px; font-size:13px; color:#aaa; text-decoration:none; }
        .back-link:hover { color:#555; }
        .alert-error   { background:#FDECEA; color:#C73D38; border:1px solid #C73D3830; padding:12px; border-radius:8px; font-size:13px; margin-bottom:16px; }
        .alert-success { background:#E1F5EE; color:#0F6E56; border:1px solid #0F6E5630; padding:12px; border-radius:8px; font-size:13px; margin-bottom:16px; }
        .timer { font-size:12px; color:#aaa; margin-top:8px; }
    </style>
</head>
<body>
<nav class="top-bar">
    <a href="<?= BASE_URL ?>/" style="display:flex;align-items:center;text-decoration:none">
        <img src="<?= BASE_URL ?>/assets/img/FR_logo_T.png" alt="Tunisair Handling"
             style="height:130px;">
    </a>
    <a href="<?= BASE_URL ?>/auth/login.php" class="btn-back">← Retour</a>
</nav>

<div class="page-wrap">
    <div class="otp-box">
        <div class="otp-icon">📧</div>
        <h2>Vérification en deux étapes</h2>
        <p class="sub">
            Étape 2 / 2 — Un code à 6 chiffres a été envoyé à<br>
            <strong><?= htmlspecialchars($masked ?? $email_display) ?></strong><br>
            <span style="font-size:11px">Valable 5 minutes</span>
        </p>

        <?php if ($erreur): ?>
        <div class="alert-error">⚠️ <?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>
        <?php if ($info): ?>
        <div class="alert-success">✅ <?= htmlspecialchars($info) ?></div>
        <?php endif; ?>
        <?php if (!$mail_sent): ?>
        <div class="alert-error" style="text-align:left">
            <strong>⚠️ Envoi email SMTP impossible</strong><br>
            <span style="font-size:12px"><?= htmlspecialchars($mail_error) ?></span>
            <?php if ($dev_code): ?>
            <div style="margin-top:10px;padding:10px;background:#FFF9E6;border:1px solid #FFE0B2;border-radius:6px;color:#8A5A00;text-align:center">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;margin-bottom:4px">Mode secours local (localhost)</div>
                <div style="font-size:24px;font-weight:800;letter-spacing:6px"><?= htmlspecialchars($dev_code) ?></div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>


        <form method="POST" id="otp-form" onsubmit="syncHidden(); return validateOtp();">
            <!-- Champs visuels séparés -->
            <div class="otp-input-wrap">
                <input type="text" maxlength="1" class="otp-digit" data-index="0" inputmode="numeric" pattern="\d" autocomplete="off">
                <input type="text" maxlength="1" class="otp-digit" data-index="1" inputmode="numeric" pattern="\d" autocomplete="off">
                <input type="text" maxlength="1" class="otp-digit" data-index="2" inputmode="numeric" pattern="\d" autocomplete="off">
                <input type="text" maxlength="1" class="otp-digit" data-index="3" inputmode="numeric" pattern="\d" autocomplete="off">
                <input type="text" maxlength="1" class="otp-digit" data-index="4" inputmode="numeric" pattern="\d" autocomplete="off">
                <input type="text" maxlength="1" class="otp-digit" data-index="5" inputmode="numeric" pattern="\d" autocomplete="off">
            </div>
            <!-- Champ caché qui reçoit le code complet -->
            <input type="hidden" name="otp_code" id="otp_code">
            <button type="submit" class="btn-verify">✓ Vérifier le code</button>
        </form>

        <div class="resend-link">
            Pas reçu le code ?
            <a href="?resend=1">Renvoyer un nouveau code</a>
        </div>
        <div class="timer" id="countdown"></div>
        <a href="<?= BASE_URL ?>/auth/login.php" class="back-link">← Revenir à la connexion</a>
    </div>
</div>

<script>
// Auto-focus et navigation entre cases
const digits = document.querySelectorAll('.otp-digit');
digits.forEach((input, i) => {
    input.addEventListener('input', e => {
        // Accepter seulement les chiffres
        input.value = input.value.replace(/[^0-9]/g, '').slice(0,1);
        if (input.value && i < 5) digits[i + 1].focus();
        syncHidden();
    });
    input.addEventListener('keydown', e => {
        if (e.key === 'Backspace' && !input.value && i > 0) {
            digits[i - 1].focus();
        }
    });
    input.addEventListener('paste', e => {
        e.preventDefault();
        const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
        [...pasted].slice(0, 6).forEach((ch, j) => {
            if (digits[j]) digits[j].value = ch;
        });
        syncHidden();
        if (pasted.length >= 6) {
            syncHidden();
            document.getElementById('otp-form').submit();
        }
    });
});

function syncHidden() {
    document.getElementById('otp_code').value = [...digits].map(d => d.value).join('');
}

function validateOtp() {
    syncHidden(); // always sync just before submit
    const code = document.getElementById('otp_code').value;
    if (!/^\d{6}$/.test(code)) {
        alert('Veuillez saisir les 6 chiffres du code.');
        return false;
    }
    const btn = document.querySelector('.btn-verify');
    if (btn) {
        btn.disabled = true;
        btn.innerText = 'Vérification en cours...';
    }
    return true;
}

// Focus premier champ
digits[0].focus();

// Countdown 5 minutes
let secs = 300;
const timer = document.getElementById('countdown');
const iv = setInterval(() => {
    secs--;
    if (secs <= 0) { clearInterval(iv); timer.textContent = 'Code expiré — demandez-en un nouveau.'; return; }
    const m = Math.floor(secs / 60);
    const s = secs % 60;
    timer.textContent = `Expire dans ${m}:${s.toString().padStart(2,'0')}`;
}, 1000);
</script>
</body>
</html>
