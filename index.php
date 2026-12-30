<?php
require_once 'includes/auth_check.php';

// Si connecté → rediriger
if (isConnecte()) {
    if (isAdmin()) { header('Location: ' . BASE_URL . '/admin/dashboard.php'); exit; }
    elseif (isTechnicien()) { header('Location: ' . BASE_URL . '/technicien/dashboard.php'); exit; }
    else { header('Location: ' . BASE_URL . '/utilisateur/espace.php'); exit; }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tunisair Handling - Portail Interventions</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
    <style>
        .public-navbar {
            background: #D3D3D3;
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 1000;
        }
        .public-navbar .brand { 
            color: #333; 
            font-size: 16px; 
            font-weight: 700; 
            text-decoration: none; 
            white-space: nowrap; 
        }
        .public-navbar .brand .brand-sep { font-weight: 300; opacity: 0.7; }
        .public-navbar .nav-btns { display: flex; gap: 10px; }
        .public-navbar .btn-secondary {
            background: transparent;
            border: 1px solid #575756;
            color: #575756;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease-in-out;
        }
        .public-navbar .btn-secondary:hover {
            background: #575756;
            color: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.15);
        }
        .public-navbar .btn-primary {
            background: #fff;
            color: #c73d38;
            border: 1px solid #c73d38;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease-in-out;
        }
        .public-navbar .btn-primary:hover {
            background: #c73d38;
            color: #fff;
            box-shadow: 0 2px 5px rgba(199,61,56,0.20);
        }
        .hero {
            position: relative;
            overflow: hidden;
            padding: 100px 32px 80px;
            margin-top: 90px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            /* Base: light grey like the background image */
            background: #e8e8e8;
        }

        /* Diagonal stripe texture (subtle lines) */
        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: repeating-linear-gradient(
                135deg,
                transparent,
                transparent 3px,
                rgba(255,255,255,0.25) 3px,
                rgba(255,255,255,0.25) 4px
            );
            z-index: 0;
        }

        /* Top-left red block */
        .hero::after {
            content: '';
            position: absolute;
            top: -60px; left: -60px;
            width: 340px; height: 340px;
            background: linear-gradient(135deg, #C73D38 40%, #8B1A17 100%);
            transform: rotate(45deg);
            z-index: 0;
            box-shadow: 8px 8px 0 rgba(0,0,0,0.08);
        }

        /* Dark grey block top-left */
        .hero-shape-dark-tl {
            position: absolute;
            top: -40px; left: 60px;
            width: 200px; height: 260px;
            background: #3a3a3a;
            transform: rotate(45deg);
            z-index: 0;
            opacity: 0.85;
        }

        /* White accent top-left */
        .hero-shape-white-tl {
            position: absolute;
            top: -20px; left: 30px;
            width: 80px; height: 280px;
            background: #fff;
            transform: rotate(45deg);
            z-index: 0;
            opacity: 0.7;
        }

        /* Bottom-right red block */
        .hero-shape-red-br {
            position: absolute;
            bottom: -80px; right: -60px;
            width: 320px; height: 320px;
            background: linear-gradient(135deg, #8B1A17 0%, #C73D38 60%);
            transform: rotate(45deg);
            z-index: 0;
            box-shadow: -8px -8px 0 rgba(0,0,0,0.08);
        }

        /* Dark grey block bottom-right */
        .hero-shape-dark-br {
            position: absolute;
            bottom: -50px; right: 60px;
            width: 180px; height: 260px;
            background: #3a3a3a;
            transform: rotate(45deg);
            z-index: 0;
            opacity: 0.85;
        }

        /* White accent bottom-right */
        .hero-shape-white-br {
            position: absolute;
            bottom: -10px; right: 30px;
            width: 70px; height: 260px;
            background: #fff;
            transform: rotate(45deg);
            z-index: 0;
            opacity: 0.7;
        }

        /* All hero content above shapes */
        .hero-left { position: relative; z-index: 1; max-width: 640px; }

        .hero-tag {
            background: rgba(180,30,30,0.12);
            color: #8B1A17;
            border: 1px solid rgba(180,30,30,0.25);
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 16px;
        }
        .hero-title { font-size: 38px; font-weight: 800; color: #1a1a1a; line-height: 1.25; margin-bottom: 14px; }
        .hero-sub   { font-size: 15px; color: #555; line-height: 1.7; margin-bottom: 32px; }

        .hero-btns { display: flex; gap: 14px; flex-wrap: wrap; justify-content: center; }

        .hero-btn-w {
            background: var(--rouge);
            color: #fff;
            padding: 14px 36px; border-radius: 8px;
            font-size: 15px; font-weight: 700;
            text-decoration: none;
            display: inline-flex; align-items: center; gap: 8px;
            box-shadow: 0 4px 14px rgba(199,61,56,0.35);
        }
        .hero-btn-w:hover { background: #a32e2a; }

        .hero-btn-o {
            background: #fff;
            border: 2px solid var(--rouge);
            color: var(--rouge);
            padding: 14px 36px; border-radius: 8px;
            font-size: 15px; font-weight: 600;
            text-decoration: none;
            display: inline-flex; align-items: center; gap: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .hero-btn-o:hover { background: #fff5f5; }
        .services {
            padding: 48px 32px;
            background: var(--blanc-pur);
        }
        .services h2 { text-align: center; font-size: 20px; margin-bottom: 28px; }
        .services-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .service-card {
            background: var(--blanc);
            border: 1px solid var(--gris-clair);
            border-radius: 8px;
            padding: 24px;
            text-align: center;
        }
        .service-card .icon { font-size: 32px; margin-bottom: 12px; }
        .service-card h3 { font-size: 15px; font-weight: 600; margin-bottom: 8px; }
        .service-card p { font-size: 13px; color: #888; line-height: 1.5; margin-bottom: 16px; }
        .footer-bar {
            background: var(--noir);
            color: #888;
            text-align: center;
            padding: 16px;
            font-size: 12px;
        }
    </style>
</head>
<body>

<!-- NAVBAR PUBLIQUE -->
<nav class="public-navbar">
    <a href="<?= BASE_URL ?>" class="brand" style="display:flex;align-items:center;text-decoration:none">
        <img src="<?= BASE_URL ?>/assets/img/FR_logo_T.png" alt="Tunisair Handling"
             style="height:130px;display:block;">
        <span style="width:1px;height:28px;background:rgba(255,255,255,0.3);margin:0 14px;flex-shrink:0"></span>
        <span style="font-size:13px;color:rgba(255,255,255,0.9);font-weight:600;white-space:nowrap">Gestion des Interventions</span>
    </a>
    <div class="nav-btns">
        <a href="<?= BASE_URL ?>/auth/login.php" class="btn-secondary" style="padding:6px 14px;font-size:13px">Se connecter</a>
        <a href="<?= BASE_URL ?>/utilisateur/inscription.php" class="btn-primary" style="padding:6px 14px;font-size:13px;background:#fff;color:var(--rouge);border:1px solid #fff">Créer un compte</a>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <!-- Geometric shapes background -->
    <div class="hero-shape-dark-tl"></div>
    <div class="hero-shape-white-tl"></div>
    <div class="hero-shape-red-br"></div>
    <div class="hero-shape-dark-br"></div>
    <div class="hero-shape-white-br"></div>

    <div class="hero-left">
        <div class="hero-tag">✈️ Tunisair Handling — Depuis 2004</div>
        <div class="hero-title">Filiale de Tunisair<br>spécialisée dans<br>l'assistance au sol</div>
        <div class="hero-sub">Gestion des passagers, bagages, fret et interventions techniques dans tous les aéroports tunisiens.</div>
        <div class="hero-btns" style="justify-content:center;margin-top:8px">
            <a href="<?= BASE_URL ?>/auth/login.php" class="hero-btn-w">🔐 Se connecter</a>
            <a href="<?= BASE_URL ?>/utilisateur/inscription.php" class="hero-btn-o">📝 Créer un compte</a>
        </div>
    </div>
</section>

<!-- SERVICES -->
<section class="services">
    <h2>Nos services</h2>
    <div class="services-grid">
        <div class="service-card">
            <div class="icon">🛫</div>
            <h3>Assistance passagers</h3>
            <p>Enregistrement, embarquement et assistance spéciale</p>
        </div>
        <div class="service-card">
            <div class="icon">🧳</div>
            <h3>Traitement bagages</h3>
            <p>Tri, chargement et livraison des bagages</p>
        </div>
        <div class="service-card">
            <div class="icon">🔧</div>
            <h3>Interventions techniques</h3>
            <p>Maintenance et réparation du matériel aéroportuaire</p>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer-bar">
    © 2025 Tunisair Handling — Portail interne — Tous droits réservés
</footer>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
