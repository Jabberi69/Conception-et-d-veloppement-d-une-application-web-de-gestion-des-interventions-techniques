<?php
$user_nom    = $_SESSION['user_nom']    ?? '';
$user_prenom = $_SESSION['user_prenom'] ?? '';
$user_role   = $_SESSION['user_role']   ?? '';

$role_label = match($user_role) {
    'admin'       => 'Responsable',
    'technicien'  => 'Technicien',
    'utilisateur' => 'Utilisateur',
    default       => ''
};

$role_style = match($user_role) {
    'admin'       => 'background: rgba(199, 61, 56, 0.1); border: 1px solid #c73d38; color: #c73d38;',
    'technicien'  => 'background: rgba(87, 87, 86, 0.1); border: 1px solid #575756; color: #575756;',
    'utilisateur' => 'background: rgba(0, 0, 0, 0.05); border: 1px solid #888; color: #575756;',
    default       => 'background: rgba(0, 0, 0, 0.05); border: 1px solid #888; color: #575756;'
};
?>
<nav class="navbar" style="background-color:#D3D3D3 !important;">

    <!-- LOGO -->
    <a href="<?= BASE_URL ?>/" class="navbar-brand">
        <img src="<?= BASE_URL ?>/assets/img/FR_logo_T.png"
             alt="Tunisair Handling"
             style="height:130px;display:block;">
    </a>

    <!-- USER + DÉCONNEXION -->
    <div class="navbar-right">
        <span class="navbar-user">
            <?php if ($role_label): ?>
            <span style="<?= $role_style ?> border-radius:12px;padding:2px 10px;font-size:11px;font-weight:600;margin-right:8px;text-transform:uppercase;letter-spacing:0.5px"><?= htmlspecialchars($role_label) ?></span>
            <?php endif; ?>
            <span style="font-size:13px;color:#575756;font-weight:600"><?= htmlspecialchars($user_prenom . ' ' . $user_nom) ?></span>
        </span>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="btn-deconnexion">Déconnexion</a>
    </div>

</nav>
