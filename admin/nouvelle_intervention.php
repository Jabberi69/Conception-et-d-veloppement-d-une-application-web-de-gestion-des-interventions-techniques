<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

$admin_id = $_SESSION['user_id'];
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $equipement_id = (int)$_POST['equipement_id'];
    $type_panne_id = (int)$_POST['type_panne_id'];
    $technicien_id = (int)$_POST['technicien_id'];
    $priorite      = $_POST['priorite'];
    $description   = trim($_POST['description']);
    $date_debut    = $_POST['date_debut'];

    if (!$technicien_id) {
        $error = 'Vous devez obligatoirement affecter un technicien à cette intervention.';
    } elseif (!$equipement_id || !$type_panne_id || !$priorite || !$description || !$date_debut) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } else {
        $year      = date('Y');
        $count     = $pdo->query("SELECT COUNT(*) FROM interventions WHERE YEAR(created_at) = $year")->fetchColumn() + 1;
        $reference = 'INT-' . $year . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);

        $pdo->prepare("INSERT INTO interventions
                       (reference, technicien_id, equipement_id, type_panne_id, priorite, description, date_debut, statut)
                       VALUES (?, ?, ?, ?, ?, ?, ?, 'en_cours')")
            ->execute([$reference, $technicien_id, $equipement_id, $type_panne_id, $priorite, $description, $date_debut]);

        header('Location: ' . BASE_URL . '/admin/interventions.php');
        exit;
    }
}

$equipements = $pdo->query("SELECT id, nom, type FROM equipements WHERE actif=1 ORDER BY nom")->fetchAll();
$types_panne = $pdo->query("SELECT id, nom FROM types_panne WHERE actif=1 ORDER BY nom")->fetchAll();
$techniciens = $pdo->query("SELECT id, nom, prenom, service FROM utilisateurs WHERE role='technicien' AND actif=1 ORDER BY prenom")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle Intervention — Admin — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="layout">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/admin/interventions.php">Interventions</a></li>
            <li><a href="<?= BASE_URL ?>/admin/escalades.php">Escalades</a></li>
            <li><a href="<?= BASE_URL ?>/admin/mes_interventions.php" class="active">Mes interv.</a></li>
            <li><a href="<?= BASE_URL ?>/admin/techniciens.php">Techniciens</a></li>
            <li><a href="<?= BASE_URL ?>/admin/equipements.php">Equipements</a></li>
            <li><a href="<?= BASE_URL ?>/admin/services.php">Services</a></li>
            <li><a href="<?= BASE_URL ?>/admin/export_pdf.php">Export PDF</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <h1 class="page-title">Nouvelle Intervention</h1>

        <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="form-card">

            <!-- Technicien — obligatoire -->
            <div class="form-row full" style="margin-bottom:0">
                <div class="form-group">
                    <label>
                        Technicien assigné <span class="req">*</span>
                        <span style="font-size:11px;font-weight:400;color:#e07b00;margin-left:8px">⚠️ Affectation obligatoire</span>
                    </label>
                    <select name="technicien_id" class="form-control" required
                            style="border: 2px solid <?= empty($_POST['technicien_id']) && $_SERVER['REQUEST_METHOD']==='POST' ? '#C73D38' : '#E0E0E0' ?>">
                        <option value="">— Sélectionner un technicien —</option>
                        <?php foreach ($techniciens as $t): ?>
                        <option value="<?= $t['id'] ?>"
                            <?= (isset($_POST['technicien_id']) && $_POST['technicien_id'] == $t['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t['prenom'] . ' ' . $t['nom']) ?>
                            <?php if ($t['service']): ?>— <?= htmlspecialchars($t['service']) ?><?php endif; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Équipement <span class="req">*</span></label>
                    <select name="equipement_id" class="form-control" required>
                        <option value="">Sélectionner...</option>
                        <?php foreach ($equipements as $e): ?>
                        <option value="<?= $e['id'] ?>" <?= (isset($_POST['equipement_id']) && $_POST['equipement_id'] == $e['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($e['nom']) ?> (<?= htmlspecialchars($e['type']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Type de panne <span class="req">*</span></label>
                    <select name="type_panne_id" class="form-control" required>
                        <option value="">Sélectionner...</option>
                        <?php foreach ($types_panne as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= (isset($_POST['type_panne_id']) && $_POST['type_panne_id'] == $t['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t['nom']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Priorité <span class="req">*</span></label>
                    <input type="hidden" name="priorite" id="priorite_input" value="normal">
                    <div class="priority-group">
                        <button type="button" class="priority-btn haute" data-value="haute">Haute</button>
                        <button type="button" class="priority-btn normal selected" data-value="normal">Normal</button>
                        <button type="button" class="priority-btn faible" data-value="faible">Faible</button>
                    </div>
                </div>
                <div class="form-group">
                    <label>Date début <span class="req">*</span></label>
                    <input type="datetime-local" name="date_debut" class="form-control" required value="<?= date('Y-m-d\TH:i') ?>">
                </div>
            </div>

            <div class="form-row full">
                <div class="form-group">
                    <label>Description <span class="req">*</span></label>
                    <textarea name="description" class="form-control" required placeholder="Décrivez le problème..."></textarea>
                </div>
            </div>

            <div class="form-footer">
                <a href="<?= BASE_URL ?>/admin/mes_interventions.php" class="btn-secondary">Annuler</a>
                <button type="submit" class="btn-primary">Créer l'intervention</button>
            </div>
        </form>
    </main>
</div>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
