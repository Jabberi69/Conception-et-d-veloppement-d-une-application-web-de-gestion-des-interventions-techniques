<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── AJOUTER TECHNICIEN ────────────────────────────────
    if ($action === 'ajouter') {
        $nom       = trim($_POST['nom'] ?? '');
        $prenom    = trim($_POST['prenom'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $telephone = trim($_POST['telephone'] ?? '');
        $service   = trim($_POST['service'] ?? '');

        if (!$nom || !$prenom || !$email || !$password) {
            $error = 'Veuillez remplir tous les champs obligatoires.';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Cet email est déjà utilisé.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, telephone, service, actif)
                               VALUES (?, ?, ?, ?, 'technicien', ?, ?, 1)")
                    ->execute([$nom, $prenom, $email, $hash, $telephone, $service]);
                $success = "Technicien {$prenom} {$nom} ajouté avec succès.";
            }
        }
    }

    // ── ACTIVER / DÉSACTIVER ──────────────────────────────
    if (in_array($action, ['activer', 'desactiver'])) {
        $id    = (int)$_POST['id'];
        $actif = $action === 'activer' ? 1 : 0;
        if ($id) {
            $pdo->prepare("UPDATE utilisateurs SET actif=? WHERE id=? AND role='technicien'")->execute([$actif, $id]);
            $success = $actif ? 'Technicien activé.' : 'Technicien désactivé.';
        }
    }

    // ── SUPPRIMER ─────────────────────────────────────────
    if ($action === 'supprimer') {
        $id = (int)$_POST['id'];
        if ($id) {
            // Vérifier qu'il n'a pas d'interventions en cours
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE technicien_id=? AND statut IN ('en_cours','en_attente')");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                $error = 'Impossible de supprimer : ce technicien a des interventions actives.';
            } else {
                $stmt = $pdo->prepare("SELECT prenom, nom FROM utilisateurs WHERE id=? AND role='technicien'");
                $stmt->execute([$id]);
                $u = $stmt->fetch();
                $pdo->prepare("DELETE FROM utilisateurs WHERE id=? AND role='technicien'")->execute([$id]);
                $success = "Technicien {$u['prenom']} {$u['nom']} supprimé.";
            }
        }
    }
}

$techniciens = $pdo->query("SELECT u.*,
                             (SELECT COUNT(*) FROM interventions WHERE technicien_id=u.id) AS nb_interventions,
                             (SELECT COUNT(*) FROM interventions WHERE technicien_id=u.id AND statut='en_cours') AS nb_en_cours
                             FROM utilisateurs u
                             WHERE u.role='technicien'
                             ORDER BY u.prenom")->fetchAll();

$sites = $pdo->query("SELECT * FROM sites ORDER BY nom")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Techniciens — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
    <style>
        /* ── MODAL ── */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.45);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.open { display: flex; }
        .modal {
            background: #fff;
            border-radius: 12px;
            padding: 32px;
            width: 480px;
            max-width: 95vw;
            box-shadow: 0 8px 32px rgba(0,0,0,0.18);
            animation: modalIn 0.2s ease;
        }
        @keyframes modalIn {
            from { opacity:0; transform:scale(0.95) translateY(-10px); }
            to   { opacity:1; transform:scale(1) translateY(0); }
        }
        .modal h3 { font-size:17px; font-weight:700; margin-bottom:20px; color:#111; }
        .modal .form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px; }
        .modal .form-group { display:flex; flex-direction:column; gap:6px; }
        .modal .form-group label { font-size:12px; font-weight:600; color:#555; }
        .modal .form-group .req { color:var(--rouge); }
        .modal .form-group input, .modal .form-group select {
            height:38px; border:1px solid #ddd; border-radius:7px;
            padding:0 12px; font-size:13px; background:#F9F9F9;
        }
        .modal .form-group input:focus { outline:none; border-color:var(--rouge); background:#fff; }
        .modal-footer { display:flex; justify-content:flex-end; gap:10px; margin-top:20px; }

        /* ── CONFIRM DIALOG ── */
        .confirm-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.45);
            z-index: 3000;
            align-items: center;
            justify-content: center;
        }
        .confirm-overlay.open { display: flex; }
        .confirm-box {
            background: #fff;
            border-radius: 12px;
            padding: 28px 32px;
            width: 380px;
            max-width: 95vw;
            text-align: center;
            box-shadow: 0 8px 32px rgba(0,0,0,0.18);
            animation: modalIn 0.2s ease;
        }
        .confirm-box .icon { font-size: 36px; margin-bottom: 12px; }
        .confirm-box h4 { font-size: 16px; font-weight: 700; margin-bottom: 8px; color: #111; }
        .confirm-box p  { font-size: 13px; color: #666; margin-bottom: 20px; line-height: 1.5; }
        .confirm-box .btns { display: flex; gap: 10px; justify-content: center; }
        .btn-cancel-confirm { padding:9px 22px; background:#f0f0f0; border:none; border-radius:7px; font-size:13px; cursor:pointer; }
        .btn-confirm-ok { padding:9px 22px; background:var(--rouge); color:#fff; border:none; border-radius:7px; font-size:13px; font-weight:600; cursor:pointer; }
        .btn-confirm-ok.green { background:#28a745; }
    </style>
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<!-- ── MODAL AJOUTER TECHNICIEN ──────────────────────────── -->
<div class="modal-overlay" id="modal-add">
    <div class="modal">
        <h3>➕ Ajouter un technicien</h3>
        <form method="POST" id="form-add-tech">
            <input type="hidden" name="action" value="ajouter">
            <div class="modal .form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px">
                <div class="form-group">
                    <label>Prénom <span class="req">*</span></label>
                    <input type="text" name="prenom" required placeholder="Ali">
                </div>
                <div class="form-group">
                    <label>Nom <span class="req">*</span></label>
                    <input type="text" name="nom" required placeholder="Ben Salem">
                </div>
            </div>
            <div style="margin-bottom:14px">
                <div class="form-group">
                    <label>Email <span class="req">*</span></label>
                    <input type="email" name="email" required placeholder="ali@tunisairhandling.com" style="width:100%;height:38px;border:1px solid #ddd;border-radius:7px;padding:0 12px;font-size:13px;background:#F9F9F9;">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px">
                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="text" name="telephone" placeholder="+216 XX XXX XXX">
                </div>
                <div class="form-group">
                    <label>Service</label>
                    <input type="text" name="service" placeholder="Technique">
                </div>
            </div>
            <div style="margin-bottom:14px">
                <div class="form-group">
                    <label>Mot de passe <span class="req">*</span></label>
                    <input type="password" name="password" required minlength="6" placeholder="••••••••" style="width:100%;height:38px;border:1px solid #ddd;border-radius:7px;padding:0 12px;font-size:13px;background:#F9F9F9;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal()">Annuler</button>
                <button type="button" class="btn-primary" onclick="confirmAjouter()">Ajouter le technicien</button>
            </div>
        </form>
    </div>
</div>

<!-- ── CONFIRM DIALOG ────────────────────────────────────── -->
<div class="confirm-overlay" id="confirm-dialog">
    <div class="confirm-box">
        <div class="icon" id="confirm-icon">⚠️</div>
        <h4 id="confirm-title">Confirmer l'action</h4>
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
            <li><a href="<?= BASE_URL ?>/admin/techniciens.php" class="active">Techniciens</a></li>
            <li><a href="<?= BASE_URL ?>/admin/equipements.php">Equipements</a></li>
            <li><a href="<?= BASE_URL ?>/admin/services.php">Services</a></li>
            <li><a href="<?= BASE_URL ?>/admin/export_pdf.php">Export PDF</a></li>
        </ul>
    </aside>

    <main class="main-content">

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
            <h1 class="page-title" style="margin:0">Techniciens</h1>
            <button class="btn-primary" onclick="openModal()">+ Ajouter un technicien</button>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Service</th>
                        <th>Interventions</th>
                        <th>En cours</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($techniciens)): ?>
                    <tr><td colspan="8" style="text-align:center;color:#888;padding:24px">Aucun technicien enregistré.</td></tr>
                <?php endif; ?>
                <?php foreach ($techniciens as $t): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($t['prenom'] . ' ' . $t['nom']) ?></strong></td>
                        <td><?= htmlspecialchars($t['email']) ?></td>
                        <td><?= htmlspecialchars($t['telephone'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($t['service'] ?? '—') ?></td>
                        <td><?= $t['nb_interventions'] ?></td>
                        <td><?= $t['nb_en_cours'] ?></td>
                        <td>
                            <?php if ($t['actif']): ?>
                                <span class="badge badge-terminee">Actif</span>
                            <?php else: ?>
                                <span class="badge badge-escaladee">Inactif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="actions">
                                <!-- Activer / Désactiver -->
                                <form method="POST" id="form-toggle-<?= $t['id'] ?>" style="display:inline">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <?php if ($t['actif']): ?>
                                        <input type="hidden" name="action" value="desactiver">
                                        <button type="button" class="btn-refuser"
                                            onclick="askConfirm(
                                                '⚠️',
                                                'Désactiver ce technicien ?',
                                                'Le technicien <?= addslashes($t['prenom'].' '.$t['nom']) ?> ne pourra plus se connecter.',
                                                'form-toggle-<?= $t['id'] ?>',
                                                false
                                            )">Désactiver</button>
                                    <?php else: ?>
                                        <input type="hidden" name="action" value="activer">
                                        <button type="button" class="btn-valider"
                                            onclick="askConfirm(
                                                '✅',
                                                'Activer ce technicien ?',
                                                'Le technicien <?= addslashes($t['prenom'].' '.$t['nom']) ?> pourra se connecter.',
                                                'form-toggle-<?= $t['id'] ?>',
                                                true
                                            )">Activer</button>
                                    <?php endif; ?>
                                </form>
                                <!-- Supprimer -->
                                <form method="POST" id="form-del-<?= $t['id'] ?>" style="display:inline">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <input type="hidden" name="action" value="supprimer">
                                    <button type="button" class="btn-action btn-supprimer"
                                        onclick="askConfirm(
                                            '🗑️',
                                            'Supprimer ce technicien ?',
                                            'Cette action est irréversible. Impossible si des interventions actives existent.',
                                            'form-del-<?= $t['id'] ?>',
                                            false
                                        )" title="Supprimer">🗑</button>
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
// ── MODAL ──────────────────────────────────────────────────
function openModal()  { document.getElementById('modal-add').classList.add('open'); }
function closeModal() { document.getElementById('modal-add').classList.remove('open'); }

// Close on overlay click
document.getElementById('modal-add').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

// Confirm avant ajout
function confirmAjouter() {
    const prenom = document.querySelector('[name="prenom"]').value.trim();
    const nom    = document.querySelector('[name="nom"]').value.trim();
    const email  = document.querySelector('[name="email"]').value.trim();
    if (!prenom || !nom || !email) {
        alert('Veuillez remplir les champs obligatoires (prénom, nom, email, mot de passe).');
        return;
    }
    askConfirm('➕', 'Ajouter ce technicien ?',
        `Créer le compte de ${prenom} ${nom} (${email}) avec le rôle Technicien ?`,
        'form-add-tech', true);
    closeModal();
}

// ── CONFIRM DIALOG ─────────────────────────────────────────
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
    if (pendingFormId) {
        document.getElementById(pendingFormId).submit();
    }
    closeConfirm();
}

// Close confirm on overlay click
document.getElementById('confirm-dialog').addEventListener('click', function(e) {
    if (e.target === this) closeConfirm();
});
</script>
</body>
</html>
