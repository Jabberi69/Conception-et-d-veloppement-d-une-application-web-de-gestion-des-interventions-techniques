<?php
require_once '../includes/auth_check.php';
requireAdmin();
require_once '../config/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/admin/interventions.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM interventions WHERE id = ?");
$stmt->execute([$id]);
$i = $stmt->fetch();

if (!$i || !in_array($i['statut'], ['en_cours', 'en_attente'])) {
    header('Location: ' . BASE_URL . '/admin/interventions.php');
    exit;
}

$pdo->prepare("UPDATE interventions SET statut = 'escaladee' WHERE id = ?")->execute([$id]);

$pdo->prepare("INSERT INTO historique_statuts (intervention_id, ancien_statut, nouveau_statut, utilisateur_id, commentaire) 
               VALUES (?, ?, 'escaladee', ?, 'Escalade déclenchée par le responsable')")
    ->execute([$id, $i['statut'], $_SESSION['user_id']]);

header('Location: ' . BASE_URL . '/admin/interventions.php');
exit;
