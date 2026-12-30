<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

// Filters
$filtre_tech     = $_GET['technicien'] ?? '';
$filtre_statut   = $_GET['statut']     ?? '';
$filtre_priorite = $_GET['priorite']   ?? '';
$filtre_date     = $_GET['date']       ?? '';
$recherche       = $_GET['q']          ?? '';

// Handle Valider / Refuser escalade + Supprimer
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        if (in_array($action, ['valider', 'refuser'])) {
            if ($action === 'valider') {
                $pdo->prepare("UPDATE interventions SET escalade_validee=1, statut='en_cours' WHERE id=?")->execute([$id]);
            } else {
                $pdo->prepare("UPDATE interventions SET statut='en_cours', escalade_validee=0 WHERE id=?")->execute([$id]);
            }
        } elseif ($action === 'supprimer') {
            $pdo->prepare("DELETE FROM interventions WHERE id=?")->execute([$id]);
            $msg_success = 'Intervention supprimée.';
        }
    }
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . ($filtre_tech || $filtre_statut || $filtre_priorite || $filtre_date || $recherche ? '?' . http_build_query(array_filter(['technicien'=>$filtre_tech,'statut'=>$filtre_statut,'priorite'=>$filtre_priorite,'date'=>$filtre_date,'q'=>$recherche])) : ''));
    exit;
}

// Build query
$where  = ["1=1"];
$params = [];

if ($filtre_tech) {
    $where[] = "i.technicien_id = :tid";
    $params[':tid'] = $filtre_tech;
}
if ($filtre_statut) {
    $where[] = "i.statut = :statut";
    $params[':statut'] = $filtre_statut;
}
if ($filtre_priorite) {
    $where[] = "i.priorite = :priorite";
    $params[':priorite'] = $filtre_priorite;
}
if ($recherche) {
    $where[] = "(e.nom LIKE :q OR tp.nom LIKE :q2 OR CONCAT(u.prenom,' ',u.nom) LIKE :q3)";
    $params[':q']  = "%$recherche%";
    $params[':q2'] = "%$recherche%";
    $params[':q3'] = "%$recherche%";
}
if ($filtre_date === 'aujourd_hui') { $where[] = "DATE(i.date_debut) = CURDATE()"; }
if ($filtre_date === 'semaine')     { $where[] = "YEARWEEK(i.date_debut,1) = YEARWEEK(CURDATE(),1)"; }
if ($filtre_date === 'mois')        { $where[] = "MONTH(i.date_debut) = MONTH(CURDATE()) AND YEAR(i.date_debut) = YEAR(CURDATE())"; }

$sql = "SELECT i.*, e.nom AS equipement, tp.nom AS type_panne,
               u.nom AS tech_nom, u.prenom AS tech_prenom
        FROM interventions i
        LEFT JOIN equipements e  ON i.equipement_id  = e.id
        LEFT JOIN types_panne tp ON i.type_panne_id  = tp.id
        LEFT JOIN utilisateurs u ON i.technicien_id  = u.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY i.date_debut DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$interventions = $stmt->fetchAll();

// Techniciens list for filter
$techniciens = $pdo->query("SELECT id, nom, prenom FROM utilisateurs WHERE role='technicien' AND actif=1 ORDER BY prenom")->fetchAll();

// Label helpers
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
    // If stored duration exists, use it
    if ($min > 0) {
        $h = intdiv($min, 60);
        $m = $min % 60;
        return $h . 'h' . ($m ? str_pad($m, 2, '0', STR_PAD_LEFT) : '00');
    }
    // Calculate live from dates if available
    if ($debut && $fin) {
        $diff = strtotime($fin) - strtotime($debut);
        if ($diff > 0) {
            $h = intdiv($diff, 3600);
            $m = intdiv($diff % 3600, 60);
            return $h . 'h' . str_pad($m, 2, '0', STR_PAD_LEFT);
        }
    }
    // In progress: show elapsed time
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
    <title>Toutes les Interventions — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="layout">

    <!-- SIDEBAR -->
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

    <!-- CONTENU -->
    <main class="main-content">

        <div class="table-header" style="padding:0 0 16px 0;border:none">
            <h1 class="page-title" style="margin:0">Toutes les Interventions</h1>
            <a href="<?= BASE_URL ?>/admin/export_pdf.php" class="btn-primary">⬇ Exporter PDF</a>
        </div>

        <?php if (!empty($msg_success)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg_success) ?></div>
        <?php endif; ?>

        <!-- FILTRES -->
        <form method="GET" class="filters-bar">
            <select name="technicien" class="filter-select" onchange="this.form.submit()">
                <option value="">Technicien ▾</option>
                <?php foreach ($techniciens as $t): ?>
                <option value="<?= $t['id'] ?>" <?= $filtre_tech == $t['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($t['prenom'] . ' ' . $t['nom']) ?>
                </option>
                <?php endforeach; ?>
            </select>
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
                        <th>Technicien</th>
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
                        <td>
                            <?php if (!$i['tech_nom'] && !$i['tech_prenom']): ?>
                                <span style="background:#FFF3E0;color:#BA7517;border:1px solid #BA751740;border-radius:12px;padding:2px 10px;font-size:11px;font-weight:600">
                                    ⚠️ Non assigné
                                </span>
                                <a href="<?= BASE_URL ?>/admin/modifier_intervention.php?id=<?= $i['id'] ?>"
                                   style="display:block;font-size:11px;color:var(--rouge);font-weight:600;margin-top:4px;text-decoration:none">
                                    → Affecter maintenant
                                </a>
                            <?php else: ?>
                                <?= htmlspecialchars($i['tech_prenom'] . ' ' . $i['tech_nom']) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= labelPriorite($i['priorite']) ?></td>
                        <td><?= labelStatut($i['statut']) ?></td>
                        <td><?= formatDate($i['date_debut']) ?></td>
                        <td><?= formatDate($i['date_fin']) ?></td>
                        <td><?= formatDuree($i['duree_minutes'], $i['date_debut'], $i['date_fin']) ?></td>
                        <td>
                            <div class="actions">
                                <?php if ($i['statut'] === 'escaladee'): ?>
                                    <a href="<?= BASE_URL ?>/admin/escalades.php" class="btn-escalader" style="background:#FFF3E0;color:#BA7517;border-color:#BA751750">⚠️ Voir escalades</a>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>/admin/voir_intervention.php?id=<?= $i['id'] ?>" class="btn-action btn-voir" title="Voir">👁</a>
                                    <?php if ($i['statut'] !== 'terminee'): ?>
                                    <a href="<?= BASE_URL ?>/admin/modifier_intervention.php?id=<?= $i['id'] ?>" class="btn-action btn-modifier" title="Modifier">✏️</a>
                                    <?php endif; ?>
                                <?php endif; ?>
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
