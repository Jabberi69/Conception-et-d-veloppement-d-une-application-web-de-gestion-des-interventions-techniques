<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $statut             = $_POST['statut'];
    $priorite           = $_POST['priorite'];
    $technicien_id      = (int)$_POST['technicien_id'];
    $date_debut         = $_POST['date_debut'];
    $date_fin           = $_POST['date_fin'] ?: null;
    $actions_effectuees = $_POST['actions_effectuees'] ?? '';
    $commentaire        = $_POST['commentaire_resolution'] ?? '';

    if (!$technicien_id) {
        $error = 'Vous devez obligatoirement affecter un technicien à cette intervention.';
    } else {
        $duree = 0;
        if ($date_debut && $date_fin) {
            $fin = strtotime($date_fin);
            $deb = strtotime($date_debut);
            if ($fin > $deb) $duree = intdiv($fin - $deb, 60);
        }

        $pdo->prepare("UPDATE interventions SET statut=?, priorite=?, technicien_id=?, date_debut=?, date_fin=?,
                       duree_minutes=?, actions_effectuees=?, commentaire_resolution=? WHERE id=?")
            ->execute([$statut, $priorite, $technicien_id, $date_debut, $date_fin, $duree, $actions_effectuees, $commentaire, $id]);

        header('Location: ' . BASE_URL . '/admin/voir_intervention.php?id=' . $id);
        exit;
    }
}

$stmt = $pdo->prepare("SELECT * FROM interventions WHERE id=?");
$stmt->execute([$id]);
$i = $stmt->fetch();

if (!$i) {
    header('Location: ' . BASE_URL . '/admin/interventions.php');
    exit;
}

$error    = $error ?? '';
$techniciens = $pdo->query("SELECT id, nom, prenom, service FROM utilisateurs WHERE role='technicien' AND actif=1 ORDER BY prenom")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Intervention — Admin</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="layout">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/admin/interventions.php" class="active">Interventions</a></li>
            <li><a href="<?= BASE_URL ?>/admin/escalades.php">Escalades</a></li>
            <li><a href="<?= BASE_URL ?>/admin/mes_interventions.php">Mes interv.</a></li>
            <li><a href="<?= BASE_URL ?>/admin/techniciens.php">Techniciens</a></li>
            <li><a href="<?= BASE_URL ?>/admin/equipements.php">Equipements</a></li>
            <li><a href="<?= BASE_URL ?>/admin/services.php">Services</a></li>
            <li><a href="<?= BASE_URL ?>/admin/export_pdf.php">Export PDF</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <h1 class="page-title">Modifier Intervention <?= htmlspecialchars($i['reference']) ?></h1>

        <form method="POST" class="form-card">
            <div class="form-row">
                <div class="form-group">
                    <label>Statut</label>
                    <select name="statut" class="form-control">
                        <option value="en_attente" <?= $i['statut']==='en_attente'?'selected':'' ?>>En attente</option>
                        <option value="en_cours"   <?= $i['statut']==='en_cours'  ?'selected':'' ?>>En cours</option>
                        <option value="escaladee"  <?= $i['statut']==='escaladee' ?'selected':'' ?>>Escaladée</option>
                        <option value="terminee"   <?= $i['statut']==='terminee'  ?'selected':'' ?>>Terminée</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Priorité</label>
                    <input type="hidden" name="priorite" id="priorite_input" value="<?= $i['priorite'] ?>">
                    <div class="priority-group">
                        <button type="button" class="priority-btn haute <?= $i['priorite']==='haute'?'selected':'' ?>" data-value="haute">Haute</button>
                        <button type="button" class="priority-btn normal <?= $i['priorite']==='normal'?'selected':'' ?>" data-value="normal">Normal</button>
                        <button type="button" class="priority-btn faible <?= $i['priorite']==='faible'?'selected':'' ?>" data-value="faible">Faible</button>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>
                        Technicien assigné <span class="req">*</span>
                        <span style="font-size:11px;font-weight:400;color:#e07b00;margin-left:8px">⚠️ Affectation obligatoire</span>
                    </label>
                    <?php if (!empty($error)): ?>
                    <div class="alert alert-error" style="margin-bottom:8px"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <select name="technicien_id" class="form-control" required>
                        <option value="">— Sélectionner un technicien —</option>
                        <?php foreach ($techniciens as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $i['technicien_id'] == $t['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t['prenom'] . ' ' . $t['nom']) ?>
                            <?php if ($t['service']): ?>— <?= htmlspecialchars($t['service']) ?><?php endif; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Date début</label>
                    <input type="datetime-local" id="date_debut" name="date_debut" class="form-control"
                           value="<?= $i['date_debut'] ? date('Y-m-d\TH:i', strtotime($i['date_debut'])) : '' ?>">
                </div>
                <div class="form-group">
                    <label>Date fin</label>
                    <input type="datetime-local" id="date_fin" name="date_fin" class="form-control"
                           value="<?= $i['date_fin'] ? date('Y-m-d\TH:i', strtotime($i['date_fin'])) : '' ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Durée (calculée auto)</label>
                    <input type="text" id="duree" class="form-control auto" readonly placeholder="Sera calculée automatiquement">
                </div>
            </div>

            <div class="form-row full">
                <div class="form-group">
                    <label>Actions effectuées</label>
                    <textarea name="actions_effectuees" class="form-control"><?= htmlspecialchars($i['actions_effectuees'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-row full">
                <div class="form-group">
                    <label>Commentaire de résolution</label>
                    <textarea name="commentaire_resolution" class="form-control"><?= htmlspecialchars($i['commentaire_resolution'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-footer">
                <a href="<?= BASE_URL ?>/admin/interventions.php" class="btn-secondary">Annuler</a>
                <button type="submit" class="btn-primary">Enregistrer</button>
            </div>
        </form>
    </main>
</div>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
