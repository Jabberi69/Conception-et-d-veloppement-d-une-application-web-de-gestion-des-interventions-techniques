<?php
// Réutilisable : navbar publique (pages sans session)
$show_back   = $show_back   ?? false;
$back_url    = $back_url    ?? (BASE_URL . '/');
$right_links = $right_links ?? true;
?>
<style>
    .nav-btn-sec {
        background: transparent;
        border: 1px solid #575756;
        color: #575756;
        padding: 6px 14px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s ease-in-out;
        display: inline-block;
    }
    .nav-btn-sec:hover {
        background: #575756;
        color: #fff;
        box-shadow: 0 2px 5px rgba(0,0,0,0.15);
    }
    .nav-btn-pri {
        background: #fff;
        border: 1px solid #c73d38;
        color: #c73d38;
        padding: 6px 14px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s ease-in-out;
        display: inline-block;
    }
    .nav-btn-pri:hover {
        background: #c73d38;
        color: #fff;
        box-shadow: 0 2px 5px rgba(199,61,56,0.20);
    }
</style>
<nav style="
    background: #D3D3D3;
    height: 90px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 28px;
    position: fixed;
    top:0; left:0; right:0;
    z-index: 1000;
    box-shadow: 0 2px 10px rgba(0,0,0,0.15);
">
    <a href="<?= BASE_URL ?>/" style="display:flex;align-items:center;text-decoration:none;gap:0">
        <img src="<?= BASE_URL ?>/assets/img/FR_logo_T.png" alt="Tunisair Handling"
             style="height:130px;display:block;">
    </a>

    <div style="display:flex;gap:10px;align-items:center">
        <?php if ($show_back): ?>
        <a href="<?= $back_url ?>" class="nav-btn-sec">← Retour</a>
        <?php endif; ?>
        <?php if ($right_links): ?>
        <a href="<?= BASE_URL ?>/auth/login.php" class="nav-btn-sec">Se connecter</a>
        <a href="<?= BASE_URL ?>/utilisateur/inscription.php" class="nav-btn-pri">Créer un compte</a>
        <?php endif; ?>
    </div>
</nav>
