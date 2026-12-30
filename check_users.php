<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=tunisair_handling;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $pdo->query('SELECT id, matricule, prenom, nom, email, role, actif FROM utilisateurs ORDER BY id');
    echo str_pad("ID",4) . str_pad("Matricule",12) . str_pad("Nom",25) . str_pad("Email",40) . str_pad("Role",15) . "Actif\n";
    echo str_repeat("-", 100) . "\n";
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo str_pad($r['id'],4)
           . str_pad($r['matricule'],12)
           . str_pad($r['prenom'].' '.$r['nom'],25)
           . str_pad($r['email'],40)
           . str_pad($r['role'],15)
           . $r['actif'] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
