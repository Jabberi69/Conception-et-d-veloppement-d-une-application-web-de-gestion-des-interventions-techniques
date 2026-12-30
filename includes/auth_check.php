<?php
// ============================================================
// VÉRIFICATION SESSION - Tunisair Handling
// ============================================================

session_start();

// Determine the project folder name (e.g. TUNISAIR2) dynamically
$project_dir = basename(dirname(__DIR__));
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
if ($script_name && strpos($script_name, '/' . $project_dir) === 0) {
    define('BASE_URL', '/' . $project_dir);
} else {
    define('BASE_URL', '');
}

// Vérifier si connecté
function isConnecte() {
    return isset($_SESSION['user_id']);
}

// Vérifier rôle admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Vérifier rôle technicien
function isTechnicien() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'technicien';
}

// Vérifier rôle utilisateur
function isUtilisateur() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'utilisateur';
}

// Rediriger si pas connecté
function requireConnexion() {
    if (!isConnecte()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

// Rediriger si pas admin
function requireAdmin() {
    requireConnexion();
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

// Rediriger si pas technicien
function requireTechnicien() {
    requireConnexion();
    if (!isTechnicien()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}
