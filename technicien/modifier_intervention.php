<?php
require_once '../includes/auth_check.php';
requireTechnicien();
require_once '../config/db.php';

$id = (int)($_GET['id'] ?? 0);
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $statut              = $_POST['statut'];
    $priorite            = $_POST['priorite'];
    $date_debut          = $_POST['date_debut'];
    $date_fin            = $_POST['date_fin'] ?? null;
    $actions_effectuees  = $_POST['actions_effectuees'] ?? '';
    $commentaire         = $_POST['commentaire_resolution'] ?? '';
    
    // Calcul durée
    $duree = 0;
    if ($date_debut && $date_fin) {
        $debut = strtotime($date_debut);
        $fin   = strtotime($date_fin);
        if ($fin > $debut) {
            $duree = intdiv($fin - $debut, 60);
        }
    }
    
    $sql = "UPDATE interventions SET 
            statut = ?, priorite = ?, date_debut = ?, date_fin = ?, duree_minutes = ?,
            actions_effectuees = ?, commentaire_resolution = ?
            WHERE id = ? AND technicien_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$statut, $priorite, $date_debut, $date_fin, $duree, $actions_effectuees, $commentaire, $id, $_SESSION['user_id']]);
    
    header('Location: ' . BASE_URL . '/technicien/voir_intervention.php?id=' . $id);
    exit;
}

// Charger intervention
$stmt = $pdo->prepare("SELECT * FROM interventions WHERE id = ? AND technicien_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$i = $stmt->fetch();

if (!$i) {
    header('Location: ' . BASE_URL . '/technicien/mes_interventions.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Intervention — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="layout">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="<?= BASE_URL ?>/technicien/dashboard.php">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/technicien/nouvelle_intervention.php">Nouvelle</a></li>
            <li><a href="<?= BASE_URL ?>/technicien/mes_interventions.php" class="active">Mes interv.</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <h1 class="page-title">Modifier Intervention <?= htmlspecialchars($i['reference']) ?></h1>

        <form method="POST" class="form-card">
            <div class="form-row">
                <div class="form-group">
                    <label>Statut <span class="req">*</span></label>
                    <select name="statut" class="form-control" required>
                        <option value="en_attente" <?= $i['statut']==='en_attente'?'selected':'' ?>>En attente</option>
                        <option value="en_cours"   <?= $i['statut']==='en_cours'  ?'selected':'' ?>>En cours</option>
                        <option value="terminee"   <?= $i['statut']==='terminee'  ?'selected':'' ?>>Terminée</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Priorité <span class="req">*</span></label>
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
                    <label>Date début <span class="req">*</span></label>
                    <input type="datetime-local" id="date_debut" name="date_debut" class="form-control" required 
                           value="<?= date('Y-m-d\TH:i', strtotime($i['date_debut'])) ?>">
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
                    <input type="text" id="duree" class="form-control auto" readonly placeholder="Sera calculée">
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
                <a href="<?= BASE_URL ?>/technicien/voir_intervention.php?id=<?= $i['id'] ?>" class="btn-secondary">Annuler</a>
                <button type="submit" class="btn-primary">Enregistrer</button>
            </div>
        </form>
    </main>
</div>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
