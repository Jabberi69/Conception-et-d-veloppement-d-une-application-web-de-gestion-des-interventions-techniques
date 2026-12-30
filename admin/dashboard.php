<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

$admin_id = $_SESSION['user_id'];

// ── ACTIONS TÂCHES (AJAX) ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'ajouter') {
        $titre    = trim($_POST['titre'] ?? '');
        $priorite = $_POST['priorite'] ?? 'normal';
        if ($titre) {
            $stmt = $pdo->prepare("INSERT INTO taches (titre, priorite, terminee, utilisateur_id) VALUES (?, ?, 0, ?)");
            $stmt->execute([$titre, $priorite, $admin_id]);
            echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId(), 'titre' => $titre, 'priorite' => $priorite]);
        } else {
            echo json_encode(['ok' => false]);
        }
        exit;
    }

    if ($action === 'toggle' && $id) {
        $stmt = $pdo->prepare("SELECT terminee FROM taches WHERE id = ? AND utilisateur_id = ?");
        $stmt->execute([$id, $admin_id]);
        $t = $stmt->fetch();
        if ($t) {
            $new = $t['terminee'] ? 0 : 1;
            $pdo->prepare("UPDATE taches SET terminee = ? WHERE id = ?")->execute([$new, $id]);
            echo json_encode(['ok' => true, 'terminee' => $new]);
        }
        exit;
    }

    if ($action === 'supprimer' && $id) {
        $pdo->prepare("DELETE FROM taches WHERE id = ? AND utilisateur_id = ?")->execute([$id, $admin_id]);
        echo json_encode(['ok' => true]);
        exit;
    }

    echo json_encode(['ok' => false]);
    exit;
}

// ── STATS ─────────────────────────────────────────────────
$total      = $pdo->query("SELECT COUNT(*) FROM interventions")->fetchColumn();
$en_cours   = $pdo->query("SELECT COUNT(*) FROM interventions WHERE statut='en_cours'")->fetchColumn();
$escaladees = $pdo->query("SELECT COUNT(*) FROM interventions WHERE statut='escaladee'")->fetchColumn();
$terminees  = $pdo->query("SELECT COUNT(*) FROM interventions WHERE statut='terminee'")->fetchColumn();

// ── INTERVENTIONS RÉCENTES ────────────────────────────────
$recentes = $pdo->query("SELECT i.*, e.nom AS equipement, tp.nom AS type_panne,
                                u.nom AS tech_nom, u.prenom AS tech_prenom,
                                usr.nom AS user_nom, usr.prenom AS user_prenom, usr.role AS user_role
                         FROM interventions i
                         LEFT JOIN equipements e  ON i.equipement_id = e.id
                         LEFT JOIN types_panne tp ON i.type_panne_id = tp.id
                         LEFT JOIN utilisateurs u  ON i.technicien_id  = u.id
                         LEFT JOIN utilisateurs usr ON i.utilisateur_id = usr.id
                         ORDER BY i.date_debut DESC LIMIT 5")->fetchAll();

// ── TÂCHES ────────────────────────────────────────────────
$stmt = $pdo->prepare("SELECT * FROM taches WHERE utilisateur_id = ? ORDER BY terminee ASC, priorite DESC, id DESC");
$stmt->execute([$admin_id]);
$taches = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin — Tunisair Handling</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
    <style>
        /* ── TÂCHES ───────────────────────────────── */
        .task-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 10px;
            border-radius: 7px;
            border: 1px solid var(--gris-clair);
            margin-bottom: 6px;
            background: #fff;
            transition: opacity 0.3s, background 0.3s;
        }
        .task-item.done {
            background: #F9F9F9;
            opacity: 0.6;
        }

        /* Checkbox custom */
        .task-check {
            width: 18px;
            height: 18px;
            border-radius: 4px;
            border: 2px solid #ccc;
            flex-shrink: 0;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s, border-color 0.2s, transform 0.15s;
            font-size: 11px;
            color: transparent;
        }
        .task-check.checked {
            background: var(--rouge);
            border-color: var(--rouge);
            color: #fff;
            transform: scale(1.1);
        }
        .task-check:hover { border-color: var(--rouge); transform: scale(1.05); }

        .task-text {
            flex: 1;
            font-size: 13px;
            color: var(--gris-dark);
            line-height: 1.4;
            transition: text-decoration 0.2s, color 0.2s;
        }
        .task-text.done {
            text-decoration: line-through;
            color: #aaa;
        }

        /* Bouton supprimer tâche */
        .task-delete {
            width: 22px;
            height: 22px;
            border-radius: 4px;
            border: none;
            background: transparent;
            color: #ccc;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s, color 0.2s;
            flex-shrink: 0;
        }
        .task-delete:hover { background: #FDECEA; color: var(--rouge); }

        /* Formulaire ajout */
        .task-add-form {
            display: flex;
            gap: 8px;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid var(--gris-clair);
        }
        .task-add-form input {
            flex: 1;
            height: 34px;
            border: 1px solid var(--gris-clair);
            border-radius: 6px;
            padding: 0 10px;
            font-size: 13px;
            background: #F9F9F9;
        }
        .task-add-form input:focus { outline: none; border-color: var(--rouge); background: #fff; }
        .task-add-form select {
            height: 34px;
            border: 1px solid var(--gris-clair);
            border-radius: 6px;
            padding: 0 8px;
            font-size: 12px;
            background: #F9F9F9;
            cursor: pointer;
        }
        .task-add-form button {
            height: 34px;
            padding: 0 14px;
            background: var(--rouge);
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.2s;
        }
        .task-add-form button:hover { background: var(--rouge-dark); }

        /* Animation entrée */
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-6px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .task-item.new { animation: slideIn 0.25s ease; }

        /* Animation sortie */
        @keyframes fadeOut {
            to { opacity: 0; transform: translateX(20px); max-height: 0; margin: 0; padding: 0; border: none; }
        }
        .task-item.removing {
            animation: fadeOut 0.3s ease forwards;
            overflow: hidden;
        }
    </style>
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="layout">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="<?= BASE_URL ?>/admin/dashboard.php" class="active">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/admin/interventions.php">Interventions</a></li>
            <li><a href="<?= BASE_URL ?>/admin/escalades.php">Escalades</a></li>
            <li><a href="<?= BASE_URL ?>/admin/mes_interventions.php">Mes interv.</a></li>
            <li><a href="<?= BASE_URL ?>/admin/techniciens.php">Techniciens</a></li>
            <li><a href="<?= BASE_URL ?>/admin/equipements.php">Equipements</a></li>
            <li><a href="<?= BASE_URL ?>/admin/services.php">Services</a></li>
            <li><a href="<?= BASE_URL ?>/admin/export_pdf.php">Export PDF</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <h1 class="page-title">Dashboard</h1>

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
            <div class="counter-card" style="<?= $escaladees > 0 ? 'border-color:var(--rouge);background:#FFF5F5' : '' ?>">
                <div class="number rouge"><?= $escaladees ?></div>
                <div class="label">
                    Escaladées
                    <?php if ($escaladees > 0): ?>
                    <a href="<?= BASE_URL ?>/admin/escalades.php" style="display:block;font-size:11px;color:var(--rouge);font-weight:600;margin-top:4px">→ Traiter maintenant</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="counter-card">
                <div class="number"><?= $terminees ?></div>
                <div class="label">Terminées</div>
            </div>
        </div>

        <div class="dashboard-grid">

            <!-- INTERVENTIONS RÉCENTES -->
            <div class="table-container">
                <div class="table-header">
                    <h3>Interventions récentes</h3>
                    <a href="<?= BASE_URL ?>/admin/interventions.php" class="btn-secondary">Voir tout</a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Équipement</th>
                            <th>Technicien</th>
                            <th>Utilisateur</th>
                            <th>Priorité</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentes as $i): ?>
                        <tr>
                            <td><?= htmlspecialchars($i['equipement'] ?? '—') ?></td>
                            <td><?= htmlspecialchars(($i['tech_prenom'] ?? '') . ' ' . ($i['tech_nom'] ?? '')) ?: '—' ?></td>
                            <td>
                                <?php if ($i['user_nom']): ?>
                                    <?= htmlspecialchars($i['user_prenom'] . ' ' . $i['user_nom']) ?>
                                    <br><span class="badge <?= match($i['user_role']) {
                                        'admin'       => 'badge-escaladee',
                                        'technicien'  => 'badge-en_cours',
                                        'utilisateur' => 'badge-terminee',
                                        default       => ''
                                    } ?>" style="margin-top:3px"><?= ucfirst($i['user_role'] ?? '') ?></span>
                                <?php else: ?>
                                    <span style="color:#ccc">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo match($i['priorite']) {
                                'haute'  => '<span class="badge badge-haute">Haute</span>',
                                'normal' => '<span class="badge badge-normal">Normal</span>',
                                'faible' => '<span class="badge badge-faible">Faible</span>',
                                default  => '—'
                            }; ?></td>
                            <td><?php echo match($i['statut']) {
                                'en_attente' => '<span class="badge badge-en_attente">En attente</span>',
                                'en_cours'   => '<span class="badge badge-en_cours">En cours</span>',
                                'escaladee'  => '<span class="badge badge-escaladee">Escaladée</span>',
                                'terminee'   => '<span class="badge badge-terminee">Terminée</span>',
                                default      => '—'
                            }; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- TÂCHES -->
            <div class="table-container">
                <div class="table-header">
                    <h3>Tâches à faire</h3>
                    <span id="task-count" style="font-size:12px;color:#888">
                        <?= count(array_filter($taches, fn($t) => !$t['terminee'])) ?> restante(s)
                    </span>
                </div>
                <div style="padding:12px 12px 4px">

                    <!-- LISTE -->
                    <div id="task-list">
                    <?php foreach ($taches as $t): ?>
                        <div class="task-item <?= $t['terminee'] ? 'done' : '' ?>" data-id="<?= $t['id'] ?>">
                            <div class="task-check <?= $t['terminee'] ? 'checked' : '' ?>"
                                 onclick="toggleTache(<?= $t['id'] ?>, this)"
                                 title="Marquer comme <?= $t['terminee'] ? 'non terminée' : 'terminée' ?>">
                                <?= $t['terminee'] ? '✓' : '' ?>
                            </div>
                            <div class="task-text <?= $t['terminee'] ? 'done' : '' ?>">
                                <?= htmlspecialchars($t['titre']) ?>
                                <span style="font-size:10px;color:#ccc;margin-left:6px"><?= match($t['priorite']) {
                                    'haute'  => '🔴',
                                    'normal' => '🟡',
                                    'faible' => '🟢',
                                    default  => ''
                                } ?></span>
                            </div>
                            <button class="task-delete" onclick="supprimerTache(<?= $t['id'] ?>, this)" title="Supprimer">✕</button>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($taches)): ?>
                        <div id="empty-msg" style="text-align:center;color:#ccc;padding:16px;font-size:13px">Aucune tâche. Ajoutez-en une !</div>
                    <?php endif; ?>
                    </div>

                    <!-- FORMULAIRE AJOUT -->
                    <div class="task-add-form">
                        <input type="text" id="new-task-input" placeholder="+ Ajouter une tâche..." maxlength="255"
                               onkeydown="if(event.key==='Enter'){event.preventDefault();ajouterTache();}">
                        <select id="new-task-priorite">
                            <option value="normal">Normal</option>
                            <option value="haute">Haute</option>
                            <option value="faible">Faible</option>
                        </select>
                        <button onclick="ajouterTache()">Ajouter</button>
                    </div>

                </div>
            </div>

        </div>
    </main>
</div>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
<script>
const BASE = '<?= BASE_URL ?>';

function updateCount() {
    const total = document.querySelectorAll('#task-list .task-item:not(.done)').length;
    document.getElementById('task-count').textContent = total + ' restante(s)';
}

// ── TOGGLE (cocher / décocher) ─────────────────────────────
function toggleTache(id, checkEl) {
    const item     = checkEl.closest('.task-item');
    const textEl   = item.querySelector('.task-text');
    const isDone   = item.classList.contains('done');

    // Optimistic UI
    item.classList.toggle('done');
    textEl.classList.toggle('done');
    checkEl.classList.toggle('checked');
    checkEl.textContent = isDone ? '' : '✓';

    updateCount();

    // Si coché : déplacer en bas avec animation après un court délai
    if (!isDone) {
        setTimeout(() => {
            const list = document.getElementById('task-list');
            list.appendChild(item);
        }, 400);
    }

    // Appel serveur
    fetch(BASE + '/admin/dashboard.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: 'action=toggle&id=' + id
    });
}

// ── SUPPRIMER ──────────────────────────────────────────────
function supprimerTache(id, btn) {
    const item = btn.closest('.task-item');

    item.classList.add('removing');

    setTimeout(() => {
        item.remove();
        updateCount();
        if (document.querySelectorAll('#task-list .task-item').length === 0) {
            document.getElementById('task-list').innerHTML =
                '<div id="empty-msg" style="text-align:center;color:#ccc;padding:16px;font-size:13px">Aucune tâche. Ajoutez-en une !</div>';
        }
    }, 300);

    fetch(BASE + '/admin/dashboard.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: 'action=supprimer&id=' + id
    });
}

// ── AJOUTER ────────────────────────────────────────────────
function ajouterTache() {
    const input    = document.getElementById('new-task-input');
    const priorite = document.getElementById('new-task-priorite').value;
    const titre    = input.value.trim();
    if (!titre) { input.focus(); return; }

    fetch(BASE + '/admin/dashboard.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: 'action=ajouter&titre=' + encodeURIComponent(titre) + '&priorite=' + priorite
    })
    .then(r => r.json())
    .then(data => {
        if (!data.ok) return;

        // Supprimer le message "aucune tâche" si présent
        const empty = document.getElementById('empty-msg');
        if (empty) empty.remove();

        const emoji = data.priorite === 'haute' ? '🔴' : data.priorite === 'faible' ? '🟢' : '🟡';

        const div = document.createElement('div');
        div.className = 'task-item new';
        div.dataset.id = data.id;
        div.innerHTML = `
            <div class="task-check" onclick="toggleTache(${data.id}, this)" title="Marquer comme terminée"></div>
            <div class="task-text">
                ${escHtml(data.titre)}
                <span style="font-size:10px;color:#ccc;margin-left:6px">${emoji}</span>
            </div>
            <button class="task-delete" onclick="supprimerTache(${data.id}, this)" title="Supprimer">✕</button>
        `;

        // Insérer avant les tâches terminées
        const list  = document.getElementById('task-list');
        const dones = list.querySelectorAll('.task-item.done');
        if (dones.length > 0) {
            list.insertBefore(div, dones[0]);
        } else {
            list.appendChild(div);
        }

        input.value = '';
        input.focus();
        updateCount();
    });
}

function escHtml(str) {
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
</body>
</html>
