<?php
require_once '../includes/auth_check.php';
requireConnexion();
require_once '../config/db.php';

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $equipement_id = (int)$_POST['equipement_id'];
    $categorie_id  = (int)$_POST['categorie_id'];
    $source_id     = (int)$_POST['source_id'];
    $bureau        = trim($_POST['bureau'] ?? '');
    $description   = trim($_POST['description'] ?? '');

    if ($equipement_id && $categorie_id && $source_id && $description) {
        // Générer référence
        $year  = date('Y');
        $count = $pdo->query("SELECT COUNT(*) FROM interventions WHERE YEAR(created_at) = $year")->fetchColumn() + 1;
        $reference = 'INT-' . $year . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);

        // Récupérer un type_panne associé à la catégorie
        $stmt = $pdo->prepare("SELECT id FROM types_panne WHERE categorie_id = ? AND actif = 1 LIMIT 1");
        $stmt->execute([$categorie_id]);
        $type_panne_id = $stmt->fetchColumn() ?: null;

        $pdo->prepare("INSERT INTO interventions
                       (reference, utilisateur_id, equipement_id, categorie_id, type_panne_id, source_id,
                        description, priorite, statut, date_debut)
                       VALUES (?, ?, ?, ?, ?, ?, ?, 'normal', 'en_attente', NOW())")
            ->execute([$reference, $user_id, $equipement_id, $categorie_id, $type_panne_id, $source_id, $description]);

        $new_id = $pdo->lastInsertId();

        header('Location: ' . BASE_URL . '/utilisateur/confirmation.php?id=' . $new_id);
        exit;
    } else {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    }
}

// Listes déroulantes
$equipements = $pdo->query("SELECT id, nom, type FROM equipements WHERE actif = 1 ORDER BY nom")->fetchAll();
$categories  = $pdo->query("SELECT id, nom FROM categories ORDER BY nom")->fetchAll();
$sources     = $pdo->query("SELECT id, nom FROM sources ORDER BY nom")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle demande — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
    <style>
        body { background: #F0F0F0; }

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
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            letter-spacing: 0;
        }
        .page-navbar .btn-retour {
            background: transparent;
            border: 1px solid #575756;
            color: #575756;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.2s ease-in-out;
        }
        .page-navbar .btn-retour:hover {
            background: #575756;
            color: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.15);
        }

        .page-wrap {
            margin-top: 90px;
            min-height: calc(100vh - 90px);
            background: #F0F0F0;
            padding: 36px 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .form-title {
            font-size: 22px;
            font-weight: 700;
            color: #111;
            margin-bottom: 24px;
            width: 100%;
            max-width: 780px;
        }

        .form-card {
            background: #fff;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            width: 100%;
            max-width: 780px;
        }

        .form-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #333;
            margin-bottom: 7px;
        }
        .form-group label .req { color: var(--rouge); }

        .form-group select,
        .form-group input,
        .form-group textarea {
            width: 100%;
            background: #F5F5F5;
            border: 1px solid #E0E0E0;
            border-radius: 8px;
            padding: 11px 14px;
            font-size: 14px;
            color: #333;
            transition: border-color 0.2s;
        }
        .form-group select:focus,
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--rouge);
            background: #fff;
        }
        .form-group textarea {
            height: 110px;
            resize: vertical;
        }

        .form-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 28px;
        }
        .form-footer .link-retour {
            color: var(--rouge);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }
        .form-footer .link-retour:hover { text-decoration: underline; }
        .form-footer .btns { display: flex; gap: 12px; }

        .btn-annuler {
            background: #fff;
            border: 1px solid #ccc;
            color: #555;
            padding: 10px 24px;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-envoyer {
            background: var(--rouge);
            color: #fff;
            border: none;
            padding: 10px 28px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-envoyer:hover { background: var(--rouge-dark); }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="page-navbar">
    <a href="<?= BASE_URL ?>/utilisateur/espace.php" style="display:flex;align-items:center;text-decoration:none">
        <img src="<?= BASE_URL ?>/assets/img/FR_logo_T.png" alt="Tunisair Handling"
             style="height:130px;display:block;">
    </a>
    <a href="<?= BASE_URL ?>/utilisateur/espace.php" class="btn-retour">← Retour</a>
</nav>

<div class="page-wrap">
    <div class="form-title">Soumettre une demande d'intervention</div>

    <?php if (!empty($error)): ?>
    <div class="alert alert-error" style="max-width:900px;margin-bottom:16px"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="form-card">

        <!-- Row 1 : Équipement + Catégorie -->
        <div class="form-row-2">
            <div class="form-group">
                <label>Équipement concerné <span class="req">*</span></label>
                <select name="equipement_id" required>
                    <option value="">PC / Imprimante / Téléphone</option>
                    <?php foreach ($equipements as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= (isset($_POST['equipement_id']) && $_POST['equipement_id'] == $e['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($e['nom']) ?> — <?= htmlspecialchars($e['type']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Catégorie <span class="req">*</span></label>
                <select name="categorie_id" required>
                    <option value="">Informatique / Réseau / OS</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (isset($_POST['categorie_id']) && $_POST['categorie_id'] == $c['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Row 2 : Source + Bureau -->
        <div class="form-row-2">
            <div class="form-group">
                <label>Source <span class="req">*</span></label>
                <select name="source_id" required>
                    <option value="">Téléphone / Email / Direct</option>
                    <?php foreach ($sources as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= (isset($_POST['source_id']) && $_POST['source_id'] == $s['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Numéro de bureau <span class="req">*</span></label>
                <input type="text" name="bureau" placeholder="Ex: Bureau 204" required
                       value="<?= htmlspecialchars($_POST['bureau'] ?? '') ?>">
            </div>
        </div>

        <!-- Description -->
        <div class="form-group" style="margin-bottom:0">
            <label>Description du problème <span class="req">*</span></label>
            <textarea name="description" placeholder="Décrivez le problème en détail pour nous permettre de mieux le comprendre et le traiter." required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
        </div>

        <!-- Footer -->
        <div class="form-footer">
            <a href="<?= BASE_URL ?>/utilisateur/espace.php" class="link-retour">← Retour à l'accueil</a>
            <div class="btns">
                <a href="<?= BASE_URL ?>/utilisateur/espace.php" class="btn-annuler">Annuler</a>
                <button type="submit" class="btn-envoyer">Envoyer</button>
            </div>
        </div>

    </form>
</div>

</body>
</html>
