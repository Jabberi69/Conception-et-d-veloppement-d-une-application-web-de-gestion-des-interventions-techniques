<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

$id = (int)($_GET['id'] ?? 0);

if ($id) {
    // Vérifier que l'intervention existe
    $stmt = $pdo->prepare("SELECT id FROM interventions WHERE id = ?");
    $stmt->execute([$id]);
    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM interventions WHERE id = ?")->execute([$id]);
    }
}

header('Location: ' . BASE_URL . '/admin/interventions.php');
exit;
