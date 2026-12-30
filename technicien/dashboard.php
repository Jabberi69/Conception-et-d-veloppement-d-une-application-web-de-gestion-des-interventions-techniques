<?php
require_once '../includes/auth_check.php';
requireTechnicien();
require_once '../config/db.php';

$technicien_id = $_SESSION['user_id'];

// Stats
$stmt = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE technicien_id = ?");
$stmt->execute([$technicien_id]);
$total = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE technicien_id = ? AND statut = 'en_cours'");
$stmt->execute([$technicien_id]);
$en_cours = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE technicien_id = ? AND statut = 'en_attente'");
$stmt->execute([$technicien_id]);
$en_attente = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE technicien_id = ? AND priorite = 'haute' AND statut != 'terminee'");
$stmt->execute([$technicien_id]);
$urgentes = $stmt->fetchColumn();

// Interventions récentes
$stmt = $pdo->prepare("SELECT i.*, e.nom AS equipement, tp.nom AS type_panne
                       FROM interventions i
                       LEFT JOIN equipements e ON i.equipement_id = e.id
                       LEFT JOIN types_panne tp ON i.type_panne_id = tp.id
                       WHERE i.technicien_id = ?
                       ORDER BY i.date_debut DESC LIMIT 5");
$stmt->execute([$technicien_id]);
$recentes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Technicien — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="layout">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="<?= BASE_URL ?>/technicien/dashboard.php" class="active">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/technicien/nouvelle_intervention.php">Nouvelle</a></li>
            <li><a href="<?= BASE_URL ?>/technicien/mes_interventions.php">Mes interv.</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <h1 class="page-title">Dashboard Technicien</h1>

        <!-- COMPTEURS -->
        <div class="counters-grid">
            <div class="counter-card">
                <div class="number"><?= $total ?></div>
                <div class="label">Total interventions</div>
            </div>
            <div class="counter-card">
                <div class="number rouge"><?= $en_cours ?></div>
                <div class="label">En cours</div>
            </div>
            <div class="counter-card">
                <div class="number"><?= $en_attente ?></div>
                <div class="label">En attente</div>
            </div>
            <div class="counter-card">
                <div class="number rouge"><?= $urgentes ?></div>
                <div class="label">Urgentes</div>
            </div>
        </div>

        <!-- INTERVENTIONS RÉCENTES -->
        <div class="table-container">
            <div class="table-header">
                <h3>Interventions récentes</h3>
                <a href="<?= BASE_URL ?>/technicien/mes_interventions.php" class="btn-secondary">Voir tout</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Équipement</th>
                        <th>Type panne</th>
                        <th>Priorité</th>
                        <th>Statut</th>
                        <th>Date début</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($recentes)): ?>
                    <tr><td colspan="5" style="text-align:center;padding:20px;color:#888">Aucune intervention</td></tr>
                <?php else: ?>
                <?php foreach ($recentes as $i): ?>
                    <tr>
                        <td><?= htmlspecialchars($i['equipement'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($i['type_panne'] ?? '—') ?></td>
                        <td>
                            <?php
                            echo match($i['priorite']) {
                                'haute'  => '<span class="badge badge-haute">Haute</span>',
                                'normal' => '<span class="badge badge-normal">Normal</span>',
                                'faible' => '<span class="badge badge-faible">Faible</span>',
                                default  => '—'
                            };
                            ?>
                        </td>
                        <td>
                            <?php
                            echo match($i['statut']) {
                                'en_attente' => '<span class="badge badge-en_attente">En attente</span>',
                                'en_cours'   => '<span class="badge badge-en_cours">En cours</span>',
                                'escaladee'  => '<span class="badge badge-escaladee">Escaladée</span>',
                                'terminee'   => '<span class="badge badge-terminee">Terminée</span>',
                                default      => '—'
                            };
                            ?>
                        </td>
                        <td><?= $i['date_debut'] ? date('d/m H\hi', strtotime($i['date_debut'])) : '—' ?></td>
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
