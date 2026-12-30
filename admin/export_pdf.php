<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

// Récupérer toutes les interventions
$interventions = $pdo->query("SELECT i.*, e.nom AS equipement, tp.nom AS type_panne, s.nom AS site,
                                     u.nom AS tech_nom, u.prenom AS tech_prenom
                              FROM interventions i
                              LEFT JOIN equipements e ON i.equipement_id = e.id
                              LEFT JOIN types_panne tp ON i.type_panne_id = tp.id
                              LEFT JOIN sites s ON i.site_id = s.id
                              LEFT JOIN utilisateurs u ON i.technicien_id = u.id
                              ORDER BY i.date_debut DESC")->fetchAll();

$stats = [
    'total'      => $pdo->query("SELECT COUNT(*) FROM interventions")->fetchColumn(),
    'en_cours'   => $pdo->query("SELECT COUNT(*) FROM interventions WHERE statut='en_cours'")->fetchColumn(),
    'escaladees' => $pdo->query("SELECT COUNT(*) FROM interventions WHERE statut='escaladee'")->fetchColumn(),
    'terminees'  => $pdo->query("SELECT COUNT(*) FROM interventions WHERE statut='terminee'")->fetchColumn(),
];

function labelStatut($s) {
    return match($s) {
        'en_attente' => 'En attente',
        'en_cours'   => 'En cours',
        'escaladee'  => 'Escaladée',
        'terminee'   => 'Terminée',
        default      => $s,
    };
}
function labelPriorite($p) {
    return match($p) {
        'haute'  => 'Haute',
        'normal' => 'Normal',
        'faible' => 'Faible',
        default  => $p,
    };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export PDF — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
    <style>
        @media print {
            .sidebar, .navbar, .no-print { display: none !important; }
            .main-content { margin-left: 0 !important; }
            .layout { display: block; }
            body { background: white; }
            .print-header { display: block !important; }
        }
        .print-header { display: none; text-align: center; margin-bottom: 20px; }
        .print-header h1 { font-size: 20px; margin-bottom: 4px; }
        .print-header p { color: #666; font-size: 12px; }
    </style>
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="layout">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/admin/interventions.php">Interventions</a></li>
            <li><a href="<?= BASE_URL ?>/admin/escalades.php">Escalades</a></li>
            <li><a href="<?= BASE_URL ?>/admin/mes_interventions.php">Mes interv.</a></li>
            <li><a href="<?= BASE_URL ?>/admin/techniciens.php">Techniciens</a></li>
            <li><a href="<?= BASE_URL ?>/admin/equipements.php">Equipements</a></li>
            <li><a href="<?= BASE_URL ?>/admin/export_pdf.php" class="active">Export PDF</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <!-- Header pour l'impression -->
        <div class="print-header">
            <h1>Tunisair Handling — Rapport Interventions</h1>
            <p>Généré le <?= date('d/m/Y à H:i') ?></p>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px" class="no-print">
            <h1 class="page-title" style="margin:0">Export PDF — Rapport Interventions</h1>
            <button onclick="window.print()" class="btn-primary">🖨️ Imprimer / Enregistrer PDF</button>
        </div>

        <!-- STATS -->
        <div class="counters-grid" style="margin-bottom:24px">
            <div class="counter-card">
                <div class="number"><?= $stats['total'] ?></div>
                <div class="label">Total interventions</div>
            </div>
            <div class="counter-card">
                <div class="number rouge"><?= $stats['en_cours'] ?></div>
                <div class="label">En cours</div>
            </div>
            <div class="counter-card">
                <div class="number rouge"><?= $stats['escaladees'] ?></div>
                <div class="label">Escaladées</div>
            </div>
            <div class="counter-card">
                <div class="number"><?= $stats['terminees'] ?></div>
                <div class="label">Terminées</div>
            </div>
        </div>

        <!-- TABLEAU -->
        <div class="table-container">
            <div class="table-header">
                <h3>Liste complète des interventions — <?= date('d/m/Y') ?></h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Équipement</th>
                        <th>Technicien</th>
                        <th>Priorité</th>
                        <th>Statut</th>
                        <th>Date début</th>
                        <th>Durée</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($interventions as $i): ?>
                    <tr>
                        <td><?= htmlspecialchars($i['reference']) ?></td>
                        <td><?= htmlspecialchars($i['equipement'] ?? '—') ?></td>
                        <td><?= htmlspecialchars(($i['tech_prenom'] ?? '') . ' ' . ($i['tech_nom'] ?? '')) ?></td>
                        <td><?= labelPriorite($i['priorite']) ?></td>
                        <td><?= labelStatut($i['statut']) ?></td>
                        <td><?= $i['date_debut'] ? date('d/m/Y H:i', strtotime($i['date_debut'])) : '—' ?></td>
                        <td>
                            <?php
                            if ($i['duree_minutes']) {
                                $h = intdiv($i['duree_minutes'], 60);
                                $m = $i['duree_minutes'] % 60;
                                echo $h . 'h' . ($m ? $m : '');
                            } else {
                                echo '—';
                            }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
