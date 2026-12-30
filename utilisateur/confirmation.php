<?php
require_once '../includes/auth_check.php';
requireConnexion();
require_once '../config/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/utilisateur/espace.php');
    exit;
}

// Charger la demande
$stmt = $pdo->prepare("SELECT i.*, e.nom AS equipement, c.nom AS categorie
                       FROM interventions i
                       LEFT JOIN equipements e ON i.equipement_id = e.id
                       LEFT JOIN categories  c ON i.categorie_id  = c.id
                       WHERE i.id = ? AND i.utilisateur_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$intervention = $stmt->fetch();

if (!$intervention) {
    header('Location: ' . BASE_URL . '/utilisateur/espace.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demande envoyée — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
    <style>
        body { background: #F0F0F0; margin: 0; }

        .page-navbar {
            background: #D3D3D3;
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 1000;
        }
        .page-navbar .brand {
            color: #333;
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }
        .page-navbar .btn-deconnexion {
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
        .page-navbar .btn-deconnexion:hover {
            background: #575756;
            color: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.15);
        }

        .page-wrap {
            margin-top: 90px;
            min-height: calc(100vh - 90px);
            background: #F0F0F0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 24px;
        }

        .confirm-card {
            background: #fff;
            border-radius: 16px;
            padding: 48px 40px;
            max-width: 520px;
            width: 100%;
            text-align: center;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        }

        .check-icon {
            width: 72px;
            height: 72px;
            background: linear-gradient(135deg, #34d058, #28a745);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            font-size: 36px;
        }

        .confirm-card h2 {
            font-size: 22px;
            font-weight: 700;
            color: #111;
            margin-bottom: 12px;
        }

        .confirm-card .subtitle {
            font-size: 13px;
            color: #777;
            line-height: 1.7;
            margin-bottom: 28px;
        }

        .info-box {
            background: #F8F8F8;
            border-radius: 10px;
            padding: 20px 24px;
            text-align: left;
            margin-bottom: 28px;
        }

        .info-box .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            font-size: 14px;
            border-bottom: 1px solid #EFEFEF;
        }
        .info-box .info-row:last-child { border-bottom: none; }
        .info-box .info-row .key { color: #888; }
        .info-box .info-row .val { color: #222; font-weight: 500; }
        .info-box .info-row .val.green { color: #28a745; font-weight: 600; }

        .btn-accueil {
            display: block;
            width: 100%;
            padding: 13px;
            background: var(--rouge);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            margin-bottom: 12px;
            cursor: pointer;
        }
        .btn-accueil:hover { background: var(--rouge-dark); }

        .btn-autre {
            display: block;
            width: 100%;
            padding: 12px;
            background: #fff;
            color: var(--rouge);
            border: 1px solid var(--rouge);
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-autre:hover { background: #FFF5F5; }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="page-navbar">
    <a href="<?= BASE_URL ?>/utilisateur/espace.php" style="display:flex;align-items:center;text-decoration:none">
        <img src="<?= BASE_URL ?>/assets/img/FR_logo_T.png" alt="Tunisair Handling"
             style="height:130px;display:block;">
    </a>
    <a href="<?= BASE_URL ?>/auth/logout.php" class="btn-deconnexion">Déconnexion</a>
</nav>

<div class="page-wrap">
    <div class="confirm-card">

        <!-- Icône check -->
        <div class="check-icon">✅</div>

        <h2>Demande envoyée avec succès !</h2>
        <p class="subtitle">
            Votre demande d'intervention a bien été reçue. Un<br>
            technicien prendra en charge votre problème dans les plus<br>
            brefs délais.
        </p>

        <!-- Récapitulatif -->
        <div class="info-box">
            <div class="info-row">
                <span class="key">Équipement</span>
                <span class="val"><?= htmlspecialchars($intervention['equipement'] ?? '—') ?></span>
            </div>
            <div class="info-row">
                <span class="key">Catégorie</span>
                <span class="val"><?= htmlspecialchars($intervention['categorie'] ?? '—') ?></span>
            </div>
            <div class="info-row">
                <span class="key">Date soumission</span>
                <span class="val"><?= date('d/m/Y \à H\hi', strtotime($intervention['created_at'])) ?></span>
            </div>
            <div class="info-row">
                <span class="key">Statut</span>
                <span class="val green">En attente de traitement</span>
            </div>
        </div>

        <!-- Boutons -->
        <a href="<?= BASE_URL ?>/utilisateur/espace.php" class="btn-accueil">🏠 Retour à l'accueil</a>
        <a href="<?= BASE_URL ?>/utilisateur/nouvelle_demande.php" class="btn-autre">📝 Soumettre une autre demande</a>

    </div>
</div>

</body>
</html>
