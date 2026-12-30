<?php
require_once '../includes/auth_check.php';
requireConnexion();
require_once '../config/db.php';

$user_id = $_SESSION['user_id'];

// ── SUPPRESSION ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int)$_POST['delete_id'];
    // Sécurité : appartient à l'utilisateur ET encore en_attente
    $stmt = $pdo->prepare("SELECT id FROM interventions WHERE id = ? AND utilisateur_id = ? AND statut = 'en_attente'");
    $stmt->execute([$del_id, $user_id]);
    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM interventions WHERE id = ?")->execute([$del_id]);
        $msg_success = 'Demande supprimée avec succès.';
    } else {
        $msg_error = 'Impossible de supprimer cette demande (déjà prise en charge).';
    }
}

// ── FILTRES ───────────────────────────────────────────────────
$filtre_statut = $_GET['statut'] ?? '';
$recherche     = $_GET['q']      ?? '';

$where  = ["i.utilisateur_id = :uid"];
$params = [':uid' => $user_id];

if ($filtre_statut) {
    $where[]           = "i.statut = :statut";
    $params[':statut'] = $filtre_statut;
}
if ($recherche) {
    $where[]       = "(e.nom LIKE :q OR c.nom LIKE :q2)";
    $params[':q']  = "%$recherche%";
    $params[':q2'] = "%$recherche%";
}

$sql = "SELECT i.*, e.nom AS equipement, c.nom AS categorie
        FROM interventions i
        LEFT JOIN equipements e ON i.equipement_id = e.id
        LEFT JOIN categories  c ON i.categorie_id  = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY i.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$interventions = $stmt->fetchAll();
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
            <li><a href="<?= BASE_URL ?>/utilisateur/espace.php">Mon espace</a></li>
            <li><a href="<?= BASE_URL ?>/utilisateur/mes_interventions.php" class="active">Mes interventions</a></li>
            <li><a href="<?= BASE_URL ?>/utilisateur/nouvelle_demande.php">Nouvelle demande</a></li>
        </ul>
    </aside>

    <main class="main-content">

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
            <h1 class="page-title" style="margin:0">Mes Interventions</h1>
            <a href="<?= BASE_URL ?>/utilisateur/nouvelle_demande.php" class="btn-primary">+ Nouvelle demande</a>
        </div>

        <?php if (!empty($msg_success)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg_success) ?></div>
        <?php endif; ?>
        <?php if (($_GET['msg'] ?? '') === 'modifie'): ?>
        <div class="alert alert-success">✅ Demande modifiée avec succès.</div>
        <?php endif; ?>
        <?php if (!empty($msg_error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($msg_error) ?></div>
        <?php endif; ?>

        <!-- FILTRES -->
        <form method="GET" class="filters-bar">
            <select name="statut" class="filter-select" onchange="this.form.submit()">
                <option value="">Tous les statuts</option>
                <option value="en_attente" <?= $filtre_statut==='en_attente'?'selected':'' ?>>En attente</option>
                <option value="en_cours"   <?= $filtre_statut==='en_cours'  ?'selected':'' ?>>En cours</option>
                <option value="escaladee"  <?= $filtre_statut==='escaladee' ?'selected':'' ?>>Escaladée</option>
                <option value="terminee"   <?= $filtre_statut==='terminee'  ?'selected':'' ?>>Terminée</option>
            </select>
            <input type="text" name="q" class="search-input"
                   placeholder="🔍 Rechercher équipement..."
                   value="<?= htmlspecialchars($recherche) ?>">
        </form>

        <!-- TABLEAU -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Équipement</th>
                        <th>Catégorie</th>
                        <th>Priorité</th>
                        <th>Statut</th>
                        <th>Date soumission</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($interventions)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;color:#888;padding:28px">
                            Aucune intervention trouvée
                        </td>
                    </tr>
                <?php else: ?>
                <?php foreach ($interventions as $i): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($i['reference'] ?? '—') ?></strong></td>
                        <td><?= htmlspecialchars($i['equipement'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($i['categorie']  ?? '—') ?></td>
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
                        <td><?= $i['created_at'] ? date('d/m/Y H:i', strtotime($i['created_at'])) : '—' ?></td>
                        <td>
                            <?php if ($i['statut'] === 'en_attente'): ?>
                            <a href="<?= BASE_URL ?>/utilisateur/modifier_demande.php?id=<?= $i['id'] ?>"
                               class="btn-action btn-modifier" title="Modifier">✏️</a>
                            <?php else: ?>
                            <span style="color:#ccc;font-size:12px">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <p style="margin-top:10px;font-size:12px;color:#aaa">
            ✏️ La modification n'est possible que pour les demandes encore <strong>En attente</strong> (non prises en charge).
        </p>

    </main>
</div>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
