<?php
// config/db.php — Connexion PDO à MySQL
// PDO (PHP Data Objects) est une couche d'abstraction BDD.
// Elle permet d'utiliser des requêtes préparées qui bloquent les injections SQL.

$host    = 'localhost';   // Sur XAMPP, MySQL tourne toujours sur localhost
$dbname  = 'lms_db';
$user    = 'root';        // Utilisateur par défaut de XAMPP (pas de mot de passe)
$pass    = '';            // Mot de passe vide par défaut sur XAMPP
$charset = 'utf8mb4';     // utf8mb4 supporte tous les caractères dont les emojis et accents

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // Lève une exception en cas d'erreur SQL
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Retourne des tableaux associatifs
    PDO::ATTR_EMULATE_PREPARES   => false,                    // Utilise les vraies requêtes préparées MySQL
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // En production, ne jamais afficher le message d'erreur (risque de sécurité).
    // Ici on l'affiche pour faciliter le debug en développement (XAMPP).
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données : ' . $e->getMessage()]);
    exit;
}
?>
