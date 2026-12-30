<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

$admin_id = $_SESSION['user_id'];

// ── SUPPRESSION ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int)$_POST['delete_id'];
    // Sécurité : créée par cet admin
    $stmt = $pdo->prepare("SELECT id FROM interventions WHERE id = ? AND technicien_id = ?");
    $stmt->execute([$del_id, $admin_id]);
    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM interventions WHERE id = ?")->execute([$del_id]);
        $msg_success = 'Intervention supprimée avec succès.';
    } else {
        $msg_error = 'Suppression non autorisée.';
    }
}

// ── FILTRES ───────────────────────────────────────────────
$filtre_statut   = $_GET['statut']   ?? '';
$filtre_priorite = $_GET['priorite'] ?? '';
$recherche       = $_GET['q']        ?? '';

$where  = ["i.technicien_id = :aid"];
$params = [':aid' => $admin_id];

if ($filtre_statut)   { $where[] = "i.statut = :statut";     $params[':statut']   = $filtre_statut; }
if ($filtre_priorite) { $where[] = "i.priorite = :priorite"; $params[':priorite'] = $filtre_priorite; }
if ($recherche) {
    $where[]       = "(e.nom LIKE :q OR tp.nom LIKE :q2)";
    $params[':q']  = "%$recherche%";
    $params[':q2'] = "%$recherche%";
}

$sql = "SELECT i.*, e.nom AS equipement, tp.nom AS type_panne
        FROM interventions i
        LEFT JOIN equipements e  ON i.equipement_id = e.id
        LEFT JOIN types_panne tp ON i.type_panne_id = tp.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY i.date_debut DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$interventions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Interventions — Admin — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="layout">

    <!-- SIDEBAR -->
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

    <!-- CONTENU -->
    <main class="main-content">

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
            <h1 class="page-title" style="margin:0">Mes Interventions</h1>
            <a href="<?= BASE_URL ?>/admin/nouvelle_intervention.php" class="btn-primary">+ Nouvelle Intervention</a>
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
            <input type="text" name="q" class="search-input" placeholder="🔍 Rechercher..." value="<?= htmlspecialchars($recherche) ?>">
        </form>

        <!-- TABLEAU -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Équipement</th>
                        <th>Type panne</th>
                        <th>Priorité</th>
                        <th>Statut</th>
                        <th>Date début</th>
                        <th>Durée</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($interventions)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center;color:#888;padding:32px">
                            Aucune intervention créée par vous.<br>
                            <a href="<?= BASE_URL ?>/admin/nouvelle_intervention.php" class="btn-primary" style="margin-top:12px;display:inline-flex">+ Nouvelle Intervention</a>
                        </td>
                    </tr>
                <?php else: ?>
                <?php foreach ($interventions as $i): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($i['reference'] ?? '—') ?></strong></td>
                        <td><?= htmlspecialchars($i['equipement'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($i['type_panne'] ?? '—') ?></td>
                        <td>
                            <?php echo match($i['priorite']) {
                                'haute'  => '<span class="badge badge-haute">Haute</span>',
                                'normal' => '<span class="badge badge-normal">Normal</span>',
                                'faible' => '<span class="badge badge-faible">Faible</span>',
                                default  => '—'
                            }; ?>
                        </td>
                        <td>
                            <?php echo match($i['statut']) {
                                'en_attente' => '<span class="badge badge-en_attente">En attente</span>',
                                'en_cours'   => '<span class="badge badge-en_cours">En cours</span>',
                                'escaladee'  => '<span class="badge badge-escaladee">Escaladée</span>',
                                'terminee'   => '<span class="badge badge-terminee">Terminée</span>',
                                default      => '—'
                            }; ?>
                        </td>
                        <td><?= $i['date_debut'] ? date('d/m H\hi', strtotime($i['date_debut'])) : '—' ?></td>
                        <td>
                            <?php
                            if ($i['duree_minutes']) {
                                $h = intdiv($i['duree_minutes'], 60);
                                $m = $i['duree_minutes'] % 60;
                                echo $h . 'h' . ($m ? $m : '');
                            } else { echo '—'; }
                            ?>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="<?= BASE_URL ?>/admin/voir_intervention.php?id=<?= $i['id'] ?>" class="btn-action btn-voir" title="Voir">👁</a>
                                <?php if ($i['statut'] !== 'terminee'): ?>
                                <a href="<?= BASE_URL ?>/admin/modifier_intervention.php?id=<?= $i['id'] ?>" class="btn-action btn-modifier" title="Modifier">✏️</a>
                                <?php endif; ?>
                                <!-- 🗑 Delete — only for interventions created by this admin -->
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
