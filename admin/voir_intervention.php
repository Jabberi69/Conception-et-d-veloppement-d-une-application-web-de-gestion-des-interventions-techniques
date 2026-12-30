<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/admin/interventions.php');
    exit;
}

$stmt = $pdo->prepare("SELECT i.*, e.nom AS equipement, tp.nom AS type_panne, s.nom AS site,
                              u.nom AS tech_nom, u.prenom AS tech_prenom
                       FROM interventions i
                       LEFT JOIN equipements e ON i.equipement_id = e.id
                       LEFT JOIN types_panne tp ON i.type_panne_id = tp.id
                       LEFT JOIN sites s ON i.site_id = s.id
                       LEFT JOIN utilisateurs u ON i.technicien_id = u.id
                       WHERE i.id = ?");
$stmt->execute([$id]);
$i = $stmt->fetch();

if (!$i) {
    header('Location: ' . BASE_URL . '/admin/interventions.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Intervention <?= htmlspecialchars($i['reference']) ?> — Admin</title>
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
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
            <h1 class="page-title" style="margin:0">Intervention <?= htmlspecialchars($i['reference']) ?></h1>
            <a href="<?= BASE_URL ?>/admin/interventions.php" class="btn-secondary">← Retour</a>
        </div>

        <div class="detail-grid">
            <div class="detail-card">
                <div class="card-title">Informations générales</div>
                <div class="info-row"><span class="key">Référence :</span><span class="value"><?= htmlspecialchars($i['reference']) ?></span></div>
                <div class="info-row"><span class="key">Équipement :</span><span class="value"><?= htmlspecialchars($i['equipement'] ?? '—') ?></span></div>
                <div class="info-row"><span class="key">Type panne :</span><span class="value"><?= htmlspecialchars($i['type_panne'] ?? '—') ?></span></div>
                <div class="info-row"><span class="key">Site :</span><span class="value"><?= htmlspecialchars($i['site'] ?? '—') ?></span></div>
                <div class="info-row"><span class="key">Technicien :</span><span class="value"><?= htmlspecialchars(($i['tech_prenom'] ?? '') . ' ' . ($i['tech_nom'] ?? '')) ?></span></div>
                <div class="info-row"><span class="key">Priorité :</span><span class="value">
                    <?php
                    echo match($i['priorite']) {
                        'haute'  => '<span class="badge badge-haute">Haute</span>',
                        'normal' => '<span class="badge badge-normal">Normal</span>',
                        'faible' => '<span class="badge badge-faible">Faible</span>',
                        default  => '—'
                    };
                    ?>
                </span></div>
                <div class="info-row"><span class="key">Statut :</span><span class="value">
                    <?php
                    echo match($i['statut']) {
                        'en_attente' => '<span class="badge badge-en_attente">En attente</span>',
                        'en_cours'   => '<span class="badge badge-en_cours">En cours</span>',
                        'escaladee'  => '<span class="badge badge-escaladee">Escaladée</span>',
                        'terminee'   => '<span class="badge badge-terminee">Terminée</span>',
                        default      => '—'
                    };
                    ?>
                </span></div>
            </div>

            <div class="detail-card">
                <div class="card-title">Dates et durée</div>
                <div class="info-row"><span class="key">Date début :</span><span class="value"><?= $i['date_debut'] ? date('d/m/Y H:i', strtotime($i['date_debut'])) : '—' ?></span></div>
                <div class="info-row"><span class="key">Date fin :</span><span class="value"><?= $i['date_fin'] ? date('d/m/Y H:i', strtotime($i['date_fin'])) : '—' ?></span></div>
                <div class="info-row"><span class="key">Durée :</span><span class="value">
                    <?php
                    if ($i['duree_minutes']) {
                        $h = intdiv($i['duree_minutes'], 60);
                        $m = $i['duree_minutes'] % 60;
                        echo $h . 'h' . ($m ? $m : '');
                    } else {
                        echo '—';
                    }
                    ?>
                </span></div>
            </div>
        </div>

        <div class="detail-card" style="margin-top:20px">
            <div class="card-title">Description</div>
            <div class="desc-box"><?= nl2br(htmlspecialchars($i['description'] ?? 'Aucune description')) ?></div>
        </div>

        <?php if ($i['actions_effectuees']): ?>
        <div class="detail-card" style="margin-top:20px">
            <div class="card-title">Actions effectuées</div>
            <div class="desc-box"><?= nl2br(htmlspecialchars($i['actions_effectuees'])) ?></div>
        </div>
        <?php endif; ?>

        <?php if ($i['commentaire_resolution']): ?>
        <div class="detail-card" style="margin-top:20px">
            <div class="card-title">Commentaire de résolution</div>
            <div class="desc-box"><?= nl2br(htmlspecialchars($i['commentaire_resolution'])) ?></div>
        </div>
        <?php endif; ?>

        <?php if ($i['statut'] !== 'terminee'): ?>
        <div style="margin-top:20px;display:flex;gap:10px">
            <a href="<?= BASE_URL ?>/admin/modifier_intervention.php?id=<?= $i['id'] ?>" class="btn-primary">Modifier</a>
            <?php if ($i['statut'] === 'escaladee'): ?>
            <a href="<?= BASE_URL ?>/admin/escalades.php" class="btn-secondary">⚠️ Gérer les escalades</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </main>
</div>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
