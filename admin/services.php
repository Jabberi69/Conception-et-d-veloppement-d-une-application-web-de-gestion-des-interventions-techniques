<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── AJOUTER ───────────────────────────────────────────
    if ($action === 'ajouter') {
        $nom  = trim($_POST['nom']  ?? '');
        $type = trim($_POST['type'] ?? '');
        if (!$nom || !$type) {
            $error = 'Veuillez remplir tous les champs obligatoires.';
        } else {
            $pdo->prepare("INSERT INTO sites (nom, type) VALUES (?, ?)")
                ->execute([$nom, $type]);
            $success = "Service « {$nom} » ajouté avec succès.";
        }
    }

    // ── MODIFIER ──────────────────────────────────────────
    if ($action === 'modifier') {
        $id   = (int)$_POST['id'];
        $nom  = trim($_POST['nom']  ?? '');
        $type = trim($_POST['type'] ?? '');
        if (!$id || !$nom || !$type) {
            $error = 'Données invalides.';
        } else {
            $pdo->prepare("UPDATE sites SET nom=?, type=? WHERE id=?")
                ->execute([$nom, $type, $id]);
            $success = "Service « {$nom} » modifié avec succès.";
        }
    }

    // ── SUPPRIMER ─────────────────────────────────────────
    if ($action === 'supprimer') {
        $id = (int)$_POST['id'];
        if ($id) {
            // Check if linked to equipements or interventions
            $nbEq = $pdo->prepare("SELECT COUNT(*) FROM equipements WHERE site_id=?");
            $nbEq->execute([$id]);
            $nbInt = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE site_id=?");
            $nbInt->execute([$id]);
            if ($nbEq->fetchColumn() > 0 || $nbInt->fetchColumn() > 0) {
                $error = 'Impossible de supprimer : ce service est lié à des équipements ou des interventions.';
            } else {
                $stmt = $pdo->prepare("SELECT nom FROM sites WHERE id=?");
                $stmt->execute([$id]);
                $s = $stmt->fetch();
                $pdo->prepare("DELETE FROM sites WHERE id=?")->execute([$id]);
                $success = "Service « {$s['nom']} » supprimé.";
            }
        }
    }
}

// ── LISTE ─────────────────────────────────────────────────
$recherche = $_GET['q'] ?? '';
$filtre_type = $_GET['type'] ?? '';
$where  = ['1=1'];
$params = [];

if ($recherche) {
    $where[]      = "s.nom LIKE :q";
    $params[':q'] = "%$recherche%";
}
if ($filtre_type) {
    $where[]         = "s.type = :type";
    $params[':type'] = $filtre_type;
}

$sql = "SELECT s.*,
        (SELECT COUNT(*) FROM equipements WHERE site_id = s.id) AS nb_equipements,
        (SELECT COUNT(*) FROM interventions WHERE site_id = s.id) AS nb_interventions
        FROM sites s
        WHERE " . implode(' AND ', $where) . "
        ORDER BY s.type, s.nom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

// Pour le modal modifier, charger le service en cours si demandé
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM sites WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

function typeLabel($t) {
    return match($t) {
        'siege'       => '<span class="badge badge-en_cours">Siège</span>',
        'aeroport'    => '<span class="badge badge-haute">Aéroport</span>',
        'departement' => '<span class="badge badge-terminee">Département</span>',
        default       => $t
    };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services — Tunisair Handling</title>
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
            box-sizing:border-box;
        }
        .modal .form-group input:focus,
        .modal .form-group select:focus { outline:none; border-color:var(--rouge); background:#fff; }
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

<!-- ── MODAL AJOUTER ─────────────────────────────────────── -->
<div class="modal-overlay" id="modal-add">
    <div class="modal">
        <h3>➕ Ajouter un service</h3>
        <form method="POST" id="form-add">
            <input type="hidden" name="action" value="ajouter">
            <div class="form-group">
                <label>Nom du service <span class="req">*</span></label>
                <input type="text" name="nom" required placeholder="Ex: Aéroport Gafsa">
            </div>
            <div class="form-group">
                <label>Type <span class="req">*</span></label>
                <select name="type" required>
                    <option value="">— Sélectionner —</option>
                    <option value="siege">Siège</option>
                    <option value="aeroport">Aéroport</option>
                    <option value="departement">Département</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('modal-add')">Annuler</button>
                <button type="button" class="btn-primary" onclick="confirmAjouter()">Ajouter</button>
            </div>
        </form>
    </div>
</div>

<!-- ── MODAL MODIFIER ────────────────────────────────────── -->
<div class="modal-overlay <?= $edit ? 'open' : '' ?>" id="modal-edit">
    <div class="modal">
        <h3>✏️ Modifier le service</h3>
        <form method="POST" id="form-edit">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id" id="edit-id" value="<?= $edit['id'] ?? '' ?>">
            <div class="form-group">
                <label>Nom du service <span class="req">*</span></label>
                <input type="text" name="nom" id="edit-nom" required value="<?= htmlspecialchars($edit['nom'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Type <span class="req">*</span></label>
                <select name="type" id="edit-type" required>
                    <option value="">— Sélectionner —</option>
                    <option value="siege"       <?= ($edit['type'] ?? '') === 'siege'       ? 'selected' : '' ?>>Siège</option>
                    <option value="aeroport"    <?= ($edit['type'] ?? '') === 'aeroport'    ? 'selected' : '' ?>>Aéroport</option>
                    <option value="departement" <?= ($edit['type'] ?? '') === 'departement' ? 'selected' : '' ?>>Département</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('modal-edit')">Annuler</button>
                <button type="button" class="btn-primary" onclick="confirmModifier()">Enregistrer</button>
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
            <li><a href="<?= BASE_URL ?>/admin/equipements.php">Equipements</a></li>
            <li><a href="<?= BASE_URL ?>/admin/services.php" class="active">Services</a></li>
            <li><a href="<?= BASE_URL ?>/admin/export_pdf.php">Export PDF</a></li>
        </ul>
    </aside>

    <main class="main-content">

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
            <h1 class="page-title" style="margin:0">Services & Sites</h1>
            <button class="btn-primary" onclick="openModal('modal-add')">+ Ajouter un service</button>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- FILTRES -->
        <form method="GET" class="filters-bar">
            <select name="type" class="filter-select" onchange="this.form.submit()">
                <option value="">Tous les types</option>
                <option value="siege"       <?= $filtre_type==='siege'       ? 'selected':'' ?>>Siège</option>
                <option value="aeroport"    <?= $filtre_type==='aeroport'    ? 'selected':'' ?>>Aéroport</option>
                <option value="departement" <?= $filtre_type==='departement' ? 'selected':'' ?>>Département</option>
            </select>
            <input type="text" name="q" class="search-input" placeholder="🔍 Rechercher..." value="<?= htmlspecialchars($recherche) ?>">
            <button type="submit" class="btn-secondary">Rechercher</button>
        </form>

        <!-- TABLEAU -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>Type</th>
                        <th>Équipements</th>
                        <th>Interventions</th>
                        <th>Créé le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($services)): ?>
                    <tr><td colspan="7" style="text-align:center;color:#888;padding:24px">Aucun service trouvé.</td></tr>
                <?php endif; ?>
                <?php foreach ($services as $s): ?>
                    <tr>
                        <td style="color:#aaa;font-size:12px"><?= $s['id'] ?></td>
                        <td><strong><?= htmlspecialchars($s['nom']) ?></strong></td>
                        <td><?= typeLabel($s['type']) ?></td>
                        <td><?= $s['nb_equipements'] ?></td>
                        <td><?= $s['nb_interventions'] ?></td>
                        <td style="color:#aaa;font-size:12px"><?= date('d/m/Y', strtotime($s['created_at'])) ?></td>
                        <td>
                            <div class="actions">
                                <!-- Modifier -->
                                <button type="button" class="btn-action btn-modifier" title="Modifier"
                                    onclick="openEdit(<?= $s['id'] ?>, '<?= addslashes($s['nom']) ?>', '<?= $s['type'] ?>')">✏️</button>

                                <!-- Supprimer -->
                                <form method="POST" id="form-del-<?= $s['id'] ?>" style="display:inline">
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                    <button type="button" class="btn-action btn-supprimer" title="Supprimer"
                                        onclick="askConfirm('🗑️','Supprimer ce service ?',
                                            'Action irréversible. Impossible si des équipements ou interventions sont liés.',
                                            'form-del-<?= $s['id'] ?>',false)">🗑</button>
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
// ── MODALS ────────────────────────────────────────────────
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('open');
    });
});

// ── OUVRIR MODAL MODIFIER ─────────────────────────────────
function openEdit(id, nom, type) {
    document.getElementById('edit-id').value   = id;
    document.getElementById('edit-nom').value  = nom;
    document.getElementById('edit-type').value = type;
    openModal('modal-edit');
}

// ── CONFIRMATIONS ─────────────────────────────────────────
function confirmAjouter() {
    const nom  = document.querySelector('#form-add [name="nom"]').value.trim();
    const type = document.querySelector('#form-add [name="type"]').value;
    if (!nom || !type) { alert('Veuillez remplir tous les champs.'); return; }
    askConfirm('➕', 'Ajouter ce service ?',
        `Créer le service « ${nom} » ?`, 'form-add', true);
    closeModal('modal-add');
}

function confirmModifier() {
    const nom  = document.getElementById('edit-nom').value.trim();
    const type = document.getElementById('edit-type').value;
    if (!nom || !type) { alert('Veuillez remplir tous les champs.'); return; }
    askConfirm('✏️', 'Modifier ce service ?',
        `Enregistrer les modifications pour « ${nom} » ?`, 'form-edit', true);
    closeModal('modal-edit');
}

let pendingFormId = null;

function askConfirm(icon, title, msg, formId, isGreen) {
    document.getElementById('confirm-icon').textContent  = icon;
    document.getElementById('confirm-title').textContent = title;
    document.getElementById('confirm-msg').textContent   = msg;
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
