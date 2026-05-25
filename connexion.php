<?php
// connexion.php — Connexion à la base de données
<?php
$host     = 'sql312.infinityfree.com';
$dbname   = 'if0_42011142_boutique_maristelle';
$user     = 'mari';
$password = 'mari2006';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("<p style='color:red;text-align:center;'>Erreur de connexion : " . $e->getMessage() . "</p>");
}


?>
