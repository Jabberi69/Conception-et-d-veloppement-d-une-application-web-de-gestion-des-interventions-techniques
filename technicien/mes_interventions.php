<?php
require_once '../includes/auth_check.php';
requireTechnicien();
require_once '../config/db.php';

$technicien_id = $_SESSION['user_id'];

// ── SUPPRESSION ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int)$_POST['delete_id'];
    // Sécurité : appartient au technicien
    $stmt = $pdo->prepare("SELECT id FROM interventions WHERE id = ? AND technicien_id = ?");
    $stmt->execute([$del_id, $technicien_id]);
    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM interventions WHERE id = ?")->execute([$del_id]);
        $msg_success = 'Intervention supprimée.';
    } else {
        $msg_error = 'Suppression non autorisée.';
    }
}

// Filters
$filtre_statut   = $_GET['statut']   ?? '';
$filtre_priorite = $_GET['priorite'] ?? '';
$filtre_date     = $_GET['date']     ?? '';
$recherche       = $_GET['q']        ?? '';

// Build query
$where = ["i.technicien_id = :tid"];
$params = [':tid' => $technicien_id];

if ($filtre_statut)   { $where[] = "i.statut = :statut";     $params[':statut']   = $filtre_statut; }
if ($filtre_priorite) { $where[] = "i.priorite = :priorite"; $params[':priorite'] = $filtre_priorite; }
if ($recherche) {
    $where[] = "(e.nom LIKE :q OR tp.nom LIKE :q2)";
    $params[':q']  = "%$recherche%";
    $params[':q2'] = "%$recherche%";
}
if ($filtre_date === 'aujourd_hui') { $where[] = "DATE(i.date_debut) = CURDATE()"; }
if ($filtre_date === 'semaine')     { $where[] = "YEARWEEK(i.date_debut,1) = YEARWEEK(CURDATE(),1)"; }
if ($filtre_date === 'mois')        { $where[] = "MONTH(i.date_debut) = MONTH(CURDATE()) AND YEAR(i.date_debut) = YEAR(CURDATE())"; }

$sql = "SELECT i.*, e.nom AS equipement, tp.nom AS type_panne
        FROM interventions i
        LEFT JOIN equipements e  ON i.equipement_id  = e.id
        LEFT JOIN types_panne tp ON i.type_panne_id  = tp.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY i.date_debut DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$interventions = $stmt->fetchAll();

// Labels helpers
function labelStatut($s) {
    return match($s) {
        'en_attente' => '<span class="badge badge-en_attente">En attente</span>',
        'en_cours'   => '<span class="badge badge-en_cours">En cours</span>',
        'escaladee'  => '<span class="badge badge-escaladee">Escaladée</span>',
        'terminee'   => '<span class="badge badge-terminee">Terminée</span>',
        default      => "<span class=\"badge\">$s</span>",
    };
}
function labelPriorite($p) {
    return match($p) {
        'haute'  => '<span class="badge badge-haute">Haute</span>',
        'normal' => '<span class="badge badge-normal">Normal</span>',
        'faible' => '<span class="badge badge-faible">Faible</span>',
        default  => "<span class=\"badge\">$p</span>",
    };
}
function formatDate($d) {
    if (!$d) return '—';
    return date('d/m H\hi', strtotime($d));
}
function formatDuree($min, $debut = null, $fin = null) {
    if ($min > 0) {
        $h = intdiv($min, 60);
        $m = $min % 60;
        return $h . 'h' . str_pad($m, 2, '0', STR_PAD_LEFT);
    }
    if ($debut && $fin) {
        $diff = strtotime($fin) - strtotime($debut);
        if ($diff > 0) {
            $h = intdiv($diff, 3600);
            $m = intdiv($diff % 3600, 60);
            return $h . 'h' . str_pad($m, 2, '0', STR_PAD_LEFT);
        }
    }
    if ($debut && !$fin) {
        $diff = time() - strtotime($debut);
        if ($diff > 0) {
            $h = intdiv($diff, 3600);
            $m = intdiv($diff % 3600, 60);
            return '<span style="color:#185FA5;font-size:11px">⏱ ' . $h . 'h' . str_pad($m, 2, '0', STR_PAD_LEFT) . '</span>';
        }
    }
    return '—';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Interventions — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="<?= BASE_URL ?>/technicien/dashboard.php">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/technicien/nouvelle_intervention.php">Nouvelle</a></li>
            <li><a href="<?= BASE_URL ?>/technicien/mes_interventions.php" class="active">Mes interv.</a></li>
        </ul>
    </aside>

    <!-- CONTENU -->
    <main class="main-content">

        <div class="table-header" style="padding:0 0 16px 0;border:none">
            <h1 class="page-title" style="margin:0">Mes Interventions</h1>
            <a href="<?= BASE_URL ?>/technicien/nouvelle_intervention.php" class="btn-primary">+ Nouvelle Intervention</a>
        </div>

        <?php if (!empty($msg_success)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg_success) ?></div>
        <?php endif; ?>
        <?php if (!empty($msg_error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($msg_error) ?></div>
        <?php endif; ?>

        <!-- FILTRES -->
        <form method="GET" class="filters-bar">
            <select name="statut" class="filter-select" onchange="this.form.submit()">
                <option value="">Statut ▾</option>
                <option value="en_attente" <?= $filtre_statut==='en_attente'?'selected':'' ?>>En attente</option>
                <option value="en_cours"   <?= $filtre_statut==='en_cours'  ?'selected':'' ?>>En cours</option>
                <option value="escaladee"  <?= $filtre_statut==='escaladee' ?'selected':'' ?>>Escaladée</option>
                <option value="terminee"   <?= $filtre_statut==='terminee'  ?'selected':'' ?>>Terminée</option>
            </select>
            <select name="priorite" class="filter-select" onchange="this.form.submit()">
                <option value="">Priorité ▾</option>
                <option value="haute"  <?= $filtre_priorite==='haute' ?'selected':'' ?>>Haute</option>
                <option value="normal" <?= $filtre_priorite==='normal'?'selected':'' ?>>Normal</option>
                <option value="faible" <?= $filtre_priorite==='faible'?'selected':'' ?>>Faible</option>
            </select>
            <select name="date" class="filter-select" onchange="this.form.submit()">
                <option value="">Date ▾</option>
                <option value="aujourd_hui" <?= $filtre_date==='aujourd_hui'?'selected':'' ?>>Aujourd'hui</option>
                <option value="semaine"     <?= $filtre_date==='semaine'    ?'selected':'' ?>>Cette semaine</option>
                <option value="mois"        <?= $filtre_date==='mois'       ?'selected':'' ?>>Ce mois</option>
            </select>
            <input type="text" name="q" class="search-input" placeholder="🔍 Rechercher..." value="<?= htmlspecialchars($recherche) ?>">
        </form>

        <!-- TABLEAU -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Équipement</th>
                        <th>Type panne</th>
                        <th>Priorité</th>
                        <th>Statut</th>
                        <th>Date début</th>
                        <th>Date fin</th>
                        <th>Durée</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($interventions)): ?>
                    <tr><td colspan="8" style="text-align:center;color:#888;padding:24px">Aucune intervention trouvée</td></tr>
                <?php else: ?>
                <?php foreach ($interventions as $i): ?>
                    <tr>
                        <td><?= htmlspecialchars($i['equipement'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($i['type_panne'] ?? '—') ?></td>
                        <td><?= labelPriorite($i['priorite']) ?></td>
                        <td><?= labelStatut($i['statut']) ?></td>
                        <td><?= formatDate($i['date_debut']) ?></td>
                        <td><?= formatDate($i['date_fin']) ?></td>
                        <td><?= formatDuree($i['duree_minutes'], $i['date_debut'], $i['date_fin']) ?></td>
                        <td>
                            <div class="actions">
                                <a href="<?= BASE_URL ?>/technicien/voir_intervention.php?id=<?= $i['id'] ?>" class="btn-action btn-voir" title="Voir">👁</a>
                                <?php if ($i['statut'] !== 'terminee' && $i['statut'] !== 'escaladee'): ?>
                                <a href="<?= BASE_URL ?>/technicien/modifier_intervention.php?id=<?= $i['id'] ?>" class="btn-action btn-modifier" title="Modifier">✏️</a>
                                <?php endif; ?>
                                <?php if ($i['statut'] === 'en_cours' || $i['statut'] === 'en_attente'): ?>
                                <a href="<?= BASE_URL ?>/technicien/escalader.php?id=<?= $i['id'] ?>"
                                   class="btn-escalader"
                                   onclick="return confirmerEscalade()">⬆ Escalader nv. sup</a>
                                <?php endif; ?>
                                <form method="POST" style="display:inline"
                                      onsubmit="return confirm('Supprimer cette intervention ? Cette action est irréversible.')">
                                    <input type="hidden" name="delete_id" value="<?= $i['id'] ?>">
                                    <button type="submit" class="btn-action btn-supprimer" title="Supprimer">🗑</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
