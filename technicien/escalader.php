<?php
require_once '../includes/auth_check.php';
requireTechnicien();
require_once '../config/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/technicien/mes_interventions.php');
    exit;
}

// Vérifier que c'est bien son intervention
$stmt = $pdo->prepare("SELECT * FROM interventions WHERE id = ? AND technicien_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$i = $stmt->fetch();

if (!$i || !in_array($i['statut'], ['en_cours', 'en_attente'])) {
    header('Location: ' . BASE_URL . '/technicien/mes_interventions.php');
    exit;
}

// Escalader
$pdo->prepare("UPDATE interventions SET statut = 'escaladee' WHERE id = ?")->execute([$id]);

// Enregistrer dans historique
$pdo->prepare("INSERT INTO historique_statuts (intervention_id, ancien_statut, nouveau_statut, utilisateur_id, commentaire) 
               VALUES (?, ?, 'escaladee', ?, 'Escalade demandée par le technicien')")
    ->execute([$id, $i['statut'], $_SESSION['user_id']]);

header('Location: ' . BASE_URL . '/technicien/mes_interventions.php?msg=escalade_ok');
exit;
