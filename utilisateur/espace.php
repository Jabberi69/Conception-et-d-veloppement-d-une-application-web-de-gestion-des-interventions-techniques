<?php
require_once '../includes/auth_check.php';
requireConnexion();
require_once '../config/db.php';

$user_id     = $_SESSION['user_id'];
$user_prenom = $_SESSION['user_prenom'] ?? '';
$user_nom    = $_SESSION['user_nom']    ?? '';

// ── SUPPRESSION ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int)$_POST['delete_id'];
    $stmt = $pdo->prepare("SELECT id FROM interventions WHERE id = ? AND utilisateur_id = ? AND statut = 'en_attente'");
    $stmt->execute([$del_id, $user_id]);
    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM interventions WHERE id = ?")->execute([$del_id]);
        $msg_success = 'Demande supprimée avec succès.';
    } else {
        $msg_error = 'Impossible de supprimer (déjà prise en charge).';
    }
}

// Stats rapides
$stmt = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE utilisateur_id = ?");
$stmt->execute([$user_id]);
$total = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE utilisateur_id = ? AND statut IN ('en_cours','en_attente')");
$stmt->execute([$user_id]);
$en_cours = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE utilisateur_id = ? AND statut = 'terminee'");
$stmt->execute([$user_id]);
$terminees = $stmt->fetchColumn();

// Dernières interventions
$stmt = $pdo->prepare("SELECT i.*, e.nom AS equipement, tp.nom AS type_panne
                       FROM interventions i
                       LEFT JOIN equipements e  ON i.equipement_id  = e.id
                       LEFT JOIN types_panne tp ON i.type_panne_id  = tp.id
                       WHERE i.utilisateur_id = ?
                       ORDER BY i.created_at DESC
                       LIMIT 5");
$stmt->execute([$user_id]);
$interventions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Espace — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="<?= BASE_URL ?>/utilisateur/espace.php" class="active">Mon espace</a></li>
            <li><a href="<?= BASE_URL ?>/utilisateur/mes_interventions.php">Mes interventions</a></li>
            <li><a href="<?= BASE_URL ?>/utilisateur/nouvelle_demande.php">Nouvelle demande</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <h1 class="page-title">Bonjour, <?= htmlspecialchars($user_prenom . ' ' . $user_nom) ?> 👋</h1>

        <!-- STATS -->
        <div class="counters-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px">
            <div class="counter-card">
                <div class="number"><?= $total ?></div>
                <div class="label">Total demandes</div>
            </div>
            <div class="counter-card">
                <div class="number rouge"><?= $en_cours ?></div>
                <div class="label">En cours</div>
            </div>
            <div class="counter-card">
                <div class="number"><?= $terminees ?></div>
                <div class="label">Terminées</div>
            </div>
        </div>

        <?php if (!empty($msg_success)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg_success) ?></div>
        <?php endif; ?>
        <?php if (!empty($msg_error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($msg_error) ?></div>
        <?php endif; ?>

        <!-- DERNIÈRES DEMANDES -->
        <div class="table-container">
            <div class="table-header">
                <h3>Mes dernières demandes</h3>
                <a href="<?= BASE_URL ?>/utilisateur/mes_interventions.php" class="btn-secondary">Voir tout</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Équipement</th>
                        <th>Priorité</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($interventions)): ?>
                    <tr><td colspan="5" style="text-align:center;color:#888;padding:24px">Aucune demande enregistrée</td></tr>
                <?php else: ?>
                <?php foreach ($interventions as $i): ?>
                    <tr>
                        <td><?= htmlspecialchars($i['reference'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($i['equipement'] ?? '—') ?></td>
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
                        <td><?= $i['date_debut'] ? date('d/m/Y', strtotime($i['date_debut'])) : '—' ?></td>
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

        <!-- QUICK ACTION -->
        <div style="margin-top:20px">
            <a href="<?= BASE_URL ?>/utilisateur/nouvelle_demande.php" class="btn-primary">+ Nouvelle demande d'intervention</a>
        </div>
    </main>
</div>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
