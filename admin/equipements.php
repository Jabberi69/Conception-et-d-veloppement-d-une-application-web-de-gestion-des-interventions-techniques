<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── AJOUTER ÉQUIPEMENT ────────────────────────────────
    if ($action === 'ajouter') {
        $nom     = trim($_POST['nom'] ?? '');
        $type    = trim($_POST['type'] ?? '');
        $site_id = (int)$_POST['site_id'];

        if (!$nom || !$type) {
            $error = 'Veuillez remplir les champs obligatoires (nom, type).';
        } else {
            $pdo->prepare("INSERT INTO equipements (nom, type, site_id, actif) VALUES (?, ?, ?, 1)")
                ->execute([$nom, $type, $site_id ?: null]);
            $success = "Équipement « {$nom} » ajouté avec succès.";
        }
    }

    // ── ACTIVER / DÉSACTIVER ──────────────────────────────
    if (in_array($action, ['activer', 'desactiver'])) {
        $id    = (int)$_POST['id'];
        $actif = $action === 'activer' ? 1 : 0;
        if ($id) {
            $pdo->prepare("UPDATE equipements SET actif=? WHERE id=?")->execute([$actif, $id]);
            $success = $actif ? 'Équipement activé.' : 'Équipement désactivé.';
        }
    }

    // ── SUPPRIMER ─────────────────────────────────────────
    if ($action === 'supprimer') {
        $id = (int)$_POST['id'];
        if ($id) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE equipement_id=?");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                $error = 'Impossible de supprimer : cet équipement a des interventions liées.';
            } else {
                $stmt = $pdo->prepare("SELECT nom FROM equipements WHERE id=?");
                $stmt->execute([$id]);
                $e = $stmt->fetch();
                $pdo->prepare("DELETE FROM equipements WHERE id=?")->execute([$id]);
                $success = "Équipement « {$e['nom']} » supprimé.";
            }
        }
    }
}

// ── LISTE ─────────────────────────────────────────────────
$recherche = $_GET['q'] ?? '';
$where  = ['1=1'];
$params = [];

if ($recherche) {
    $where[]       = "(eq.nom LIKE :q OR eq.type LIKE :q2)";
    $params[':q']  = "%$recherche%";
    $params[':q2'] = "%$recherche%";
}

$sql = "SELECT eq.*, s.nom AS site_nom,
        (SELECT COUNT(*) FROM interventions WHERE equipement_id=eq.id) AS nb_interventions
        FROM equipements eq
        LEFT JOIN sites s ON eq.site_id = s.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY eq.nom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$equipements = $stmt->fetchAll();

$sites = $pdo->query("SELECT * FROM sites ORDER BY nom")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Équipements — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
    <style>
        .modal-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.45); z-index: 2000;
            align-items: center; justify-content: center;
        }
        .modal-overlay.open { display: flex; }
        .modal {
            background: #fff; border-radius: 12px; padding: 32px;
            width: 460px; max-width: 95vw;
            box-shadow: 0 8px 32px rgba(0,0,0,0.18);
            animation: modalIn 0.2s ease;
        }
        @keyframes modalIn {
            from { opacity:0; transform:scale(0.95) translateY(-10px); }
            to   { opacity:1; transform:scale(1) translateY(0); }
        }
        .modal h3 { font-size:17px; font-weight:700; margin-bottom:20px; color:#111; }
        .modal .form-group { display:flex; flex-direction:column; gap:6px; margin-bottom:14px; }
        .modal .form-group label { font-size:12px; font-weight:600; color:#555; }
        .modal .form-group .req { color:var(--rouge); }
        .modal .form-group input,
        .modal .form-group select {
            height:38px; border:1px solid #ddd; border-radius:7px;
            padding:0 12px; font-size:13px; background:#F9F9F9; width:100%;
        }
        .modal .form-group input:focus { outline:none; border-color:var(--rouge); background:#fff; }
        .modal-footer { display:flex; justify-content:flex-end; gap:10px; margin-top:4px; }

        .confirm-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.45); z-index: 3000;
            align-items: center; justify-content: center;
        }
        .confirm-overlay.open { display: flex; }
        .confirm-box {
            background:#fff; border-radius:12px; padding:28px 32px;
            width:380px; max-width:95vw; text-align:center;
            box-shadow:0 8px 32px rgba(0,0,0,0.18);
            animation: modalIn 0.2s ease;
        }
        .confirm-box .icon { font-size:36px; margin-bottom:12px; }
        .confirm-box h4 { font-size:16px; font-weight:700; margin-bottom:8px; color:#111; }
        .confirm-box p  { font-size:13px; color:#666; margin-bottom:20px; line-height:1.5; }
        .confirm-box .btns { display:flex; gap:10px; justify-content:center; }
        .btn-cancel-confirm { padding:9px 22px; background:#f0f0f0; border:none; border-radius:7px; font-size:13px; cursor:pointer; }
        .btn-confirm-ok { padding:9px 22px; background:var(--rouge); color:#fff; border:none; border-radius:7px; font-size:13px; font-weight:600; cursor:pointer; }
        .btn-confirm-ok.green { background:#28a745; }
    </style>
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<!-- ── MODAL AJOUTER ÉQUIPEMENT ──────────────────────────── -->
<div class="modal-overlay" id="modal-add">
    <div class="modal">
        <h3>➕ Ajouter un équipement</h3>
        <form method="POST" id="form-add-eq">
            <input type="hidden" name="action" value="ajouter">
            <div class="form-group">
                <label>Nom de l'équipement <span class="req">*</span></label>
                <input type="text" name="nom" required placeholder="Ex: Bus passagers #4">
            </div>
            <div class="form-group">
                <label>Type <span class="req">*</span></label>
                <input type="text" name="type" required placeholder="Ex: Mécanique, Électrique...">
            </div>
            <div class="form-group">
                <label>Site / Aéroport</label>
                <select name="site_id">
                    <option value="">— Aucun —</option>
                    <?php foreach ($sites as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal()">Annuler</button>
                <button type="button" class="btn-primary" onclick="confirmAjouter()">Ajouter l'équipement</button>
            </div>
        </form>
    </div>
</div>

<!-- ── CONFIRM DIALOG ────────────────────────────────────── -->
<div class="confirm-overlay" id="confirm-dialog">
    <div class="confirm-box">
        <div class="icon" id="confirm-icon">⚠️</div>
        <h4 id="confirm-title">Confirmer</h4>
        <p id="confirm-msg">Êtes-vous sûr ?</p>
        <div class="btns">
            <button class="btn-cancel-confirm" onclick="closeConfirm()">Annuler</button>
            <button class="btn-confirm-ok" id="confirm-ok-btn" onclick="executeConfirm()">Confirmer</button>
        </div>
    </div>
</div>

<div class="layout">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/admin/interventions.php">Interventions</a></li>
            <li><a href="<?= BASE_URL ?>/admin/escalades.php">Escalades</a></li>
            <li><a href="<?= BASE_URL ?>/admin/mes_interventions.php">Mes interv.</a></li>
            <li><a href="<?= BASE_URL ?>/admin/techniciens.php">Techniciens</a></li>
            <li><a href="<?= BASE_URL ?>/admin/equipements.php" class="active">Equipements</a></li>
            <li><a href="<?= BASE_URL ?>/admin/services.php">Services</a></li>
            <li><a href="<?= BASE_URL ?>/admin/export_pdf.php">Export PDF</a></li>
        </ul>
    </aside>

    <main class="main-content">

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
            <h1 class="page-title" style="margin:0">Équipements</h1>
            <button class="btn-primary" onclick="openModal()">+ Ajouter un équipement</button>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="GET" class="filters-bar">
            <input type="text" name="q" class="search-input" placeholder="🔍 Rechercher..." value="<?= htmlspecialchars($recherche) ?>">
            <button type="submit" class="btn-secondary">Rechercher</button>
        </form>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Type</th>
                        <th>Site</th>
                        <th>Interventions</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($equipements)): ?>
                    <tr><td colspan="6" style="text-align:center;color:#888;padding:24px">Aucun équipement trouvé.</td></tr>
                <?php endif; ?>
                <?php foreach ($equipements as $e): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($e['nom']) ?></strong></td>
                        <td><?= htmlspecialchars($e['type'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($e['site_nom'] ?? '—') ?></td>
                        <td><?= $e['nb_interventions'] ?></td>
                        <td>
                            <?php if ($e['actif']): ?>
                                <span class="badge badge-terminee">Actif</span>
                            <?php else: ?>
                                <span class="badge badge-escaladee">Inactif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="actions">
                                <!-- Activer / Désactiver -->
                                <form method="POST" id="form-toggle-<?= $e['id'] ?>" style="display:inline">
                                    <input type="hidden" name="id" value="<?= $e['id'] ?>">
                                    <?php if ($e['actif']): ?>
                                        <input type="hidden" name="action" value="desactiver">
                                        <button type="button" class="btn-refuser"
                                            onclick="askConfirm('⚠️','Désactiver cet équipement ?',
                                                'L\'équipement <?= addslashes($e['nom']) ?> sera marqué inactif et exclu des nouvelles interventions.',
                                                'form-toggle-<?= $e['id'] ?>',false)">
                                            Désactiver
                                        </button>
                                    <?php else: ?>
                                        <input type="hidden" name="action" value="activer">
                                        <button type="button" class="btn-valider"
                                            onclick="askConfirm('✅','Activer cet équipement ?',
                                                'L\'équipement <?= addslashes($e['nom']) ?> sera disponible pour les interventions.',
                                                'form-toggle-<?= $e['id'] ?>',true)">
                                            Activer
                                        </button>
                                    <?php endif; ?>
                                </form>
                                <!-- Supprimer -->
                                <form method="POST" id="form-del-<?= $e['id'] ?>" style="display:inline">
                                    <input type="hidden" name="id" value="<?= $e['id'] ?>">
                                    <input type="hidden" name="action" value="supprimer">
                                    <button type="button" class="btn-action btn-supprimer"
                                        onclick="askConfirm('🗑️','Supprimer cet équipement ?',
                                            'Action irréversible. Impossible si des interventions sont liées à cet équipement.',
                                            'form-del-<?= $e['id'] ?>',false)"
                                        title="Supprimer">🗑</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
<script>
function openModal()  { document.getElementById('modal-add').classList.add('open'); }
function closeModal() { document.getElementById('modal-add').classList.remove('open'); }

document.getElementById('modal-add').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

function confirmAjouter() {
    const nom  = document.querySelector('[name="nom"]').value.trim();
    const type = document.querySelector('[name="type"]').value.trim();
    if (!nom || !type) { alert('Veuillez remplir le nom et le type.'); return; }
    askConfirm('➕', 'Ajouter cet équipement ?',
        `Créer l'équipement « ${nom} » de type ${type} ?`,
        'form-add-eq', true);
    closeModal();
}

let pendingFormId = null;

function askConfirm(icon, title, msg, formId, isGreen) {
    document.getElementById('confirm-icon').textContent = icon;
    document.getElementById('confirm-title').textContent = title;
    document.getElementById('confirm-msg').textContent = msg;
    const btn = document.getElementById('confirm-ok-btn');
    btn.className = 'btn-confirm-ok' + (isGreen ? ' green' : '');
    pendingFormId = formId;
    document.getElementById('confirm-dialog').classList.add('open');
}

function closeConfirm() {
    document.getElementById('confirm-dialog').classList.remove('open');
    pendingFormId = null;
}

function executeConfirm() {
    if (pendingFormId) document.getElementById(pendingFormId).submit();
    closeConfirm();
}

document.getElementById('confirm-dialog').addEventListener('click', function(e) {
    if (e.target === this) closeConfirm();
});
</script>
</body>
</html>
