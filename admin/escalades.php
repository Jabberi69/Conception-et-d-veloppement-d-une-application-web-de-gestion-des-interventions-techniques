<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

$success = $error = '';

// ── TRAITEMENT VALIDER / REFUSER ──────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action']       ?? '';
    $id      = (int)($_POST['id']     ?? 0);
    $comment = trim($_POST['commentaire'] ?? '');

    if ($id > 0 && in_array($action, ['valider', 'refuser'])) {
        // Récupérer l'intervention
        $stmt = $pdo->prepare("SELECT i.*, e.nom AS equipement, u.prenom, u.nom AS tech_nom
                                FROM interventions i
                                LEFT JOIN equipements e ON i.equipement_id = e.id
                                LEFT JOIN utilisateurs u ON i.technicien_id = u.id
                                WHERE i.id = ? AND i.statut = 'escaladee'");
        $stmt->execute([$id]);
        $interv = $stmt->fetch();

        if ($interv) {
            if ($action === 'valider') {
                // Valider : intervention reprise en cours + escalade_validee = 1
                $pdo->prepare("UPDATE interventions SET statut='en_cours', escalade_validee=1 WHERE id=?")
                    ->execute([$id]);
                // Historique
                $pdo->prepare("INSERT INTO historique_statuts (intervention_id, ancien_statut, nouveau_statut, utilisateur_id, commentaire)
                                VALUES (?, 'escaladee', 'en_cours', ?, ?)")
                    ->execute([$id, $_SESSION['user_id'], $comment ?: 'Escalade validée par le responsable']);
                $success = "✅ Escalade validée — L'intervention sur « {$interv['equipement']} » (technicien : {$interv['prenom']} {$interv['tech_nom']}) a été reprise en cours.";
            } else {
                // Refuser : retour en cours, escalade_validee = 0
                $pdo->prepare("UPDATE interventions SET statut='en_cours', escalade_validee=0 WHERE id=?")
                    ->execute([$id]);
                $pdo->prepare("INSERT INTO historique_statuts (intervention_id, ancien_statut, nouveau_statut, utilisateur_id, commentaire)
                                VALUES (?, 'escaladee', 'en_cours', ?, ?)")
                    ->execute([$id, $_SESSION['user_id'], $comment ?: 'Escalade refusée par le responsable']);
                $error = "❌ Escalade refusée — L'intervention sur « {$interv['equipement']} » a été renvoyée au technicien {$interv['prenom']} {$interv['tech_nom']}.";
            }
        }
    }
}

// ── LISTE DES ESCALADES EN ATTENTE ────────────────────────
$escalades = $pdo->query("SELECT i.*, e.nom AS equipement, tp.nom AS type_panne,
                                  u.nom AS tech_nom, u.prenom AS tech_prenom,
                                  s.nom AS site
                           FROM interventions i
                           LEFT JOIN equipements e  ON i.equipement_id = e.id
                           LEFT JOIN types_panne tp ON i.type_panne_id = tp.id
                           LEFT JOIN utilisateurs u ON i.technicien_id = u.id
                           LEFT JOIN sites s        ON i.site_id = s.id
                           WHERE i.statut = 'escaladee'
                           ORDER BY i.date_debut ASC")->fetchAll();

// ── HISTORIQUE DES ESCALADES TRAITÉES (10 dernières) ─────
$historique = $pdo->query("SELECT h.*, i.reference, e.nom AS equipement,
                                   u.prenom AS tech_prenom, u.nom AS tech_nom,
                                   resp.prenom AS resp_prenom, resp.nom AS resp_nom
                            FROM historique_statuts h
                            LEFT JOIN interventions i  ON h.intervention_id = i.id
                            LEFT JOIN equipements e    ON i.equipement_id   = e.id
                            LEFT JOIN utilisateurs u   ON i.technicien_id   = u.id
                            LEFT JOIN utilisateurs resp ON h.utilisateur_id = resp.id
                            WHERE h.ancien_statut = 'escaladee'
                            ORDER BY h.created_at DESC
                            LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Escalades — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
    <style>
        /* ── ESCALADE CARD ── */
        .escalade-card {
            background: #fff;
            border: 1px solid #E5E5E4;
            border-left: 4px solid #BA7517;
            border-radius: 8px;
            padding: 20px 24px;
            margin-bottom: 14px;
            display: flex;
            align-items: flex-start;
            gap: 20px;
        }
        .escalade-card.urgent { border-left-color: var(--rouge); }
        .escalade-card .esc-left { flex: 1; }
        .escalade-card .esc-ref  { font-size: 11px; color: #aaa; margin-bottom: 4px; font-weight: 600; letter-spacing: 0.5px; }
        .escalade-card .esc-equip { font-size: 16px; font-weight: 700; color: #111; margin-bottom: 6px; }
        .escalade-card .esc-meta  { display: flex; flex-wrap: wrap; gap: 12px; font-size: 12px; color: #666; margin-bottom: 10px; }
        .escalade-card .esc-meta span { display: flex; align-items: center; gap: 4px; }
        .escalade-card .esc-desc  { font-size: 13px; color: #555; background: #F9F9F9; padding: 10px 14px; border-radius: 6px; line-height: 1.6; }
        .escalade-card .esc-actions { display: flex; flex-direction: column; gap: 8px; align-items: flex-end; min-width: 180px; }

        .btn-valider-big {
            width: 100%;
            padding: 10px 0;
            background: #E1F5EE;
            color: #0F6E56;
            border: 1px solid #0F6E5650;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            transition: background 0.2s;
        }
        .btn-valider-big:hover { background: #28a745; color: #fff; }

        .btn-refuser-big {
            width: 100%;
            padding: 10px 0;
            background: #FDECEA;
            color: #C73D38;
            border: 1px solid #C73D3850;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            transition: background 0.2s;
        }
        .btn-refuser-big:hover { background: var(--rouge); color: #fff; }

        /* ── EMPTY STATE ── */
        .empty-escalade {
            text-align: center;
            padding: 60px 20px;
            color: #aaa;
        }
        .empty-escalade .big-icon { font-size: 56px; margin-bottom: 16px; }
        .empty-escalade h3 { font-size: 18px; font-weight: 600; color: #777; margin-bottom: 8px; }
        .empty-escalade p  { font-size: 13px; }

        /* ── CONFIRM DIALOG ── */
        .confirm-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.5); z-index: 3000;
            align-items: center; justify-content: center;
        }
        .confirm-overlay.open { display: flex; }
        .confirm-box {
            background: #fff; border-radius: 14px; padding: 36px 32px;
            width: 440px; max-width: 95vw;
            box-shadow: 0 12px 40px rgba(0,0,0,0.2);
            animation: popIn 0.2s ease;
        }
        @keyframes popIn {
            from { opacity:0; transform:scale(0.93) translateY(-12px); }
            to   { opacity:1; transform:scale(1) translateY(0); }
        }
        .confirm-box .c-icon  { font-size:44px; text-align:center; margin-bottom:12px; }
        .confirm-box .c-title { font-size:18px; font-weight:700; text-align:center; color:#111; margin-bottom:6px; }
        .confirm-box .c-equip { font-size:13px; text-align:center; color:#888; margin-bottom:18px; }
        .confirm-box label    { font-size:12px; font-weight:600; color:#555; display:block; margin-bottom:6px; }
        .confirm-box textarea {
            width:100%; height:70px; border:1px solid #ddd; border-radius:7px;
            padding:10px 12px; font-size:13px; resize:none; background:#F9F9F9;
            margin-bottom:20px;
        }
        .confirm-box textarea:focus { outline:none; border-color:var(--rouge); background:#fff; }
        .confirm-box .c-btns  { display:flex; gap:10px; }
        .confirm-box .c-btns .btn-cancel { flex:1; padding:11px; background:#f0f0f0; border:none; border-radius:8px; font-size:13px; cursor:pointer; }
        .confirm-box .c-btns .btn-ok     { flex:2; padding:11px; border:none; border-radius:8px; font-size:14px; font-weight:700; cursor:pointer; color:#fff; }
        .confirm-box .c-btns .btn-ok.green { background:#28a745; }
        .confirm-box .c-btns .btn-ok.red   { background:var(--rouge); }

        /* ── HISTORIQUE ── */
        .hist-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            border-radius: 7px;
            border: 1px solid #F0F0F0;
            margin-bottom: 6px;
            font-size: 13px;
        }
        .hist-item .h-dot {
            width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0;
        }
        .hist-item .h-dot.green { background: #28a745; }
        .hist-item .h-dot.red   { background: var(--rouge); }
        .hist-item .h-info { flex:1; }
        .hist-item .h-date { font-size: 11px; color: #aaa; white-space: nowrap; }
    </style>
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<!-- ── CONFIRM DIALOG ────────────────────────────────────── -->
<div class="confirm-overlay" id="confirm-dialog">
    <div class="confirm-box">
        <div class="c-icon"  id="c-icon">⚠️</div>
        <div class="c-title" id="c-title">Confirmer</div>
        <div class="c-equip" id="c-equip"></div>
        <form id="confirm-form" method="POST">
            <input type="hidden" name="id"     id="c-id">
            <input type="hidden" name="action" id="c-action">
            <label>Commentaire (optionnel)</label>
            <textarea name="commentaire" id="c-comment" placeholder="Ajouter une remarque pour le technicien..."></textarea>
            <div class="c-btns">
                <button type="button" class="btn-cancel" onclick="closeConfirm()">Annuler</button>
                <button type="submit" class="btn-ok" id="c-ok-btn">Confirmer</button>
            </div>
        </form>
    </div>
</div>

<div class="layout">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/admin/interventions.php">Interventions</a></li>
            <li><a href="<?= BASE_URL ?>/admin/escalades.php" class="active">
                Escalades
                <?php if (count($escalades) > 0): ?>
                <span style="background:var(--rouge);color:#fff;border-radius:10px;padding:1px 7px;font-size:10px;margin-left:4px"><?= count($escalades) ?></span>
                <?php endif; ?>
            </a></li>
            <li><a href="<?= BASE_URL ?>/admin/mes_interventions.php">Mes interv.</a></li>
            <li><a href="<?= BASE_URL ?>/admin/techniciens.php">Techniciens</a></li>
            <li><a href="<?= BASE_URL ?>/admin/equipements.php">Equipements</a></li>
            <li><a href="<?= BASE_URL ?>/admin/services.php">Services</a></li>
            <li><a href="<?= BASE_URL ?>/admin/export_pdf.php">Export PDF</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <h1 class="page-title">Escalades — En attente de validation</h1>

        <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- ── EN ATTENTE ─────────────────────────────────── -->
        <?php if (empty($escalades)): ?>
        <div class="empty-escalade">
            <div class="big-icon">✅</div>
            <h3>Aucune escalade en attente</h3>
            <p>Toutes les interventions sont bien gérées. Bonne continuation !</p>
        </div>
        <?php else: ?>

        <p style="font-size:13px;color:#888;margin-bottom:16px">
            <strong><?= count($escalades) ?></strong> intervention(s) en attente de votre décision.
        </p>

        <?php foreach ($escalades as $i): ?>
        <div class="escalade-card <?= $i['priorite'] === 'haute' ? 'urgent' : '' ?>">
            <div class="esc-left">
                <div class="esc-ref"><?= htmlspecialchars($i['reference'] ?? '—') ?></div>
                <div class="esc-equip"><?= htmlspecialchars($i['equipement'] ?? '—') ?></div>
                <div class="esc-meta">
                    <span>🔧 <?= htmlspecialchars($i['tech_prenom'] . ' ' . $i['tech_nom']) ?></span>
                    <span>📍 <?= htmlspecialchars($i['site'] ?? '—') ?></span>
                    <span>🔩 <?= htmlspecialchars($i['type_panne'] ?? '—') ?></span>
                    <span>📅 <?= $i['date_debut'] ? date('d/m/Y H:i', strtotime($i['date_debut'])) : '—' ?></span>
                    <span>
                        <?php echo match($i['priorite']) {
                            'haute'  => '<span class="badge badge-haute">Haute priorité</span>',
                            'normal' => '<span class="badge badge-normal">Priorité normale</span>',
                            'faible' => '<span class="badge badge-faible">Faible priorité</span>',
                            default  => ''
                        }; ?>
                    </span>
                </div>
                <div class="esc-desc">
                    <?= nl2br(htmlspecialchars($i['description'] ?? 'Aucune description fournie.')) ?>
                </div>
            </div>
            <div class="esc-actions">
                <div style="font-size:11px;color:#aaa;text-align:right;margin-bottom:8px">
                    Escaladée le<br><?= $i['updated_at'] ? date('d/m/Y à H:i', strtotime($i['updated_at'])) : '—' ?>
                </div>
                <button class="btn-valider-big"
                    onclick="openConfirm(
                        '✅', 'Valider l\'escalade',
                        '<?= addslashes($i['equipement']) ?> — <?= addslashes($i['tech_prenom'].' '.$i['tech_nom']) ?>',
                        <?= $i['id'] ?>, 'valider', 'green'
                    )">
                    ✓ Valider l'escalade
                </button>
                <button class="btn-refuser-big"
                    onclick="openConfirm(
                        '❌', 'Refuser l\'escalade',
                        '<?= addslashes($i['equipement']) ?> — <?= addslashes($i['tech_prenom'].' '.$i['tech_nom']) ?>',
                        <?= $i['id'] ?>, 'refuser', 'red'
                    )">
                    ✗ Refuser — renvoyer au technicien
                </button>
                <a href="<?= BASE_URL ?>/admin/voir_intervention.php?id=<?= $i['id'] ?>"
                   style="font-size:12px;color:var(--rouge);text-decoration:none;text-align:center">
                    👁 Voir les détails
                </a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <!-- ── HISTORIQUE ─────────────────────────────────── -->
        <?php if (!empty($historique)): ?>
        <div class="table-container" style="margin-top:32px">
            <div class="table-header">
                <h3>Historique des escalades traitées</h3>
            </div>
            <div style="padding:12px 16px">
            <?php foreach ($historique as $h): ?>
                <div class="hist-item">
                    <div class="h-dot <?= str_contains($h['commentaire'], 'validée') ? 'green' : 'red' ?>"></div>
                    <div class="h-info">
                        <strong><?= htmlspecialchars($h['reference'] ?? '—') ?></strong>
                        — <?= htmlspecialchars($h['equipement'] ?? '—') ?>
                        <span style="color:#888"> · Technicien : <?= htmlspecialchars($h['tech_prenom'].' '.$h['tech_nom']) ?></span>
                        <?php if ($h['commentaire']): ?>
                        <br><span style="color:#999;font-size:12px">💬 <?= htmlspecialchars($h['commentaire']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="h-date"><?= date('d/m/Y H:i', strtotime($h['created_at'])) ?></div>
                </div>
            <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </main>
</div>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
<script>
function openConfirm(icon, title, equip, id, action, color) {
    document.getElementById('c-icon').textContent    = icon;
    document.getElementById('c-title').textContent   = title;
    document.getElementById('c-equip').textContent   = equip;
    document.getElementById('c-id').value            = id;
    document.getElementById('c-action').value        = action;
    document.getElementById('c-comment').value       = '';
    const btn = document.getElementById('c-ok-btn');
    btn.className  = 'btn-ok ' + color;
    btn.textContent = action === 'valider' ? '✓ Oui, valider' : '✗ Oui, refuser';
    document.getElementById('confirm-dialog').classList.add('open');
}
function closeConfirm() {
    document.getElementById('confirm-dialog').classList.remove('open');
}
document.getElementById('confirm-dialog').addEventListener('click', function(e) {
    if (e.target === this) closeConfirm();
});
</script>
</body>
</html>
