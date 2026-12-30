<?php
require_once '../includes/auth_check.php';
require_once '../config/db.php';

if (isConnecte()) { header('Location: ' . BASE_URL . '/'); exit; }

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matricule = trim($_POST['matricule'] ?? '');
    $nom       = trim($_POST['nom']       ?? '');
    $prenom    = trim($_POST['prenom']    ?? '');
    $email     = trim($_POST['email']     ?? '');
    $password  = $_POST['password']       ?? '';
    $confirm   = $_POST['confirm']        ?? '';
    $telephone = trim($_POST['telephone'] ?? '');
    $service   = trim($_POST['service']   ?? '');

    // Validation matricule
    if (!preg_match('/^\d{1,6}$/', $matricule)) {
        $error = 'Le matricule doit contenir uniquement des chiffres (max 6).';
    } elseif (!$nom || !$prenom || !$email || !$password) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } elseif ($password !== $confirm) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif (strlen($password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } else {
        // Vérifier unicité matricule
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE matricule = ?");
        $stmt->execute([$matricule]);
        if ($stmt->fetch()) {
            $error = 'Ce matricule est déjà utilisé.';
        } else {
            // Vérifier unicité email
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Cet email est déjà utilisé.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO utilisateurs (matricule, nom, prenom, email, mot_de_passe, role, telephone, service)
                               VALUES (?, ?, ?, ?, ?, 'utilisateur', ?, ?)")
                    ->execute([$matricule, $nom, $prenom, $email, $hash, $telephone, $service]);
                $success = 'Compte créé avec succès. Vous pouvez maintenant vous connecter.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
    <style>
        .top-bar {
            background: #D3D3D3;
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 1000;
        }
        .top-bar .btn-retour {
            background: transparent;
            border: 1px solid #575756;
            color: #575756;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease-in-out;
        }
        .top-bar .btn-retour:hover {
            background: #575756;
            color: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.15);
        }
        .login-page { padding-top: 90px; }
    </style>
</head>
<body>

<nav class="top-bar">
    <a href="<?= BASE_URL ?>/" style="display:flex;align-items:center;text-decoration:none">
        <img src="<?= BASE_URL ?>/assets/img/FR_logo_T.png" alt="Tunisair Handling"
             style="height:130px;display:block;">
    </a>
    <a href="<?= BASE_URL ?>/auth/login.php" class="btn-retour">← Connexion</a>
</nav>
<div class="login-page">
    <div class="login-card" style="width:440px">
        <div class="logo-bar"></div>
        <div class="title">Créer un compte</div>
        <div class="subtitle">Tunisair Handling — Portail Interventions</div>

        <?php if ($error): ?>
        <div class="alert alert-error" style="width:100%"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success" style="width:100%">
            <?= htmlspecialchars($success) ?>
            <br><a href="<?= BASE_URL ?>/auth/login.php" style="color:inherit;font-weight:600">Se connecter →</a>
        </div>
        <?php else: ?>

        <form method="POST" style="width:100%;display:flex;flex-direction:column;gap:12px">

            <!-- MATRICULE -->
            <div class="form-group">
                <label>Matricule <span class="req">*</span></label>
                <input type="text" name="matricule" class="form-control" required
                       maxlength="6" pattern="\d{1,6}" placeholder="Ex: 100006"
                       value="<?= htmlspecialchars($_POST['matricule'] ?? '') ?>"
                       oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                <small style="color:#aaa;font-size:11px">Numérique uniquement · max 6 chiffres · identifiant de connexion</small>
            </div>

            <div class="form-row" style="margin:0;gap:12px">
                <div class="form-group">
                    <label>Prénom <span class="req">*</span></label>
                    <input type="text" name="prenom" class="form-control" required value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Nom <span class="req">*</span></label>
                    <input type="text" name="nom" class="form-control" required value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Email <span class="req">*</span> <small style="color:#aaa;font-weight:400">(reçoit le code OTP)</small></label>
                <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-row" style="margin:0;gap:12px">
                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="text" name="telephone" class="form-control" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Service</label>
                    <input type="text" name="service" class="form-control" value="<?= htmlspecialchars($_POST['service'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Mot de passe <span class="req">*</span></label>
                <input type="password" name="password" class="form-control" required minlength="6">
            </div>
            <div class="form-group">
                <label>Confirmer le mot de passe <span class="req">*</span></label>
                <input type="password" name="confirm" class="form-control" required>
            </div>

            <button type="submit" class="btn-primary" style="width:100%;justify-content:center;height:42px">Créer mon compte</button>
        </form>

        <?php endif; ?>
        <a href="<?= BASE_URL ?>/auth/login.php" class="login-link">Déjà un compte ? Se connecter</a>
    </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
