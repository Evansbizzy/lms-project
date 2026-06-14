<?php
// api/register.php — Endpoint d'inscription pour les 3 rôles (promoteur, enseignant, étudiant)
// Cet endpoint est appelé en POST via Fetch depuis le formulaire d'inscription dans index.php.
// Il ne crée PAS de session — l'utilisateur doit se connecter après inscription.

session_start();
require_once '../config/db.php';

// Toutes les réponses sont en JSON pour être consommées par le JavaScript côté client
header('Content-Type: application/json');

// Seules les requêtes POST sont acceptées — GET n'a pas de sens pour une inscription
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Méthode non autorisée"]);
    exit();
}

// trim() supprime les espaces en début/fin de chaîne pour éviter
// les erreurs d'inscription dues à un copier-coller avec espaces invisibles
$nom = trim($_POST['nom'] ?? '');
$email = trim($_POST['email'] ?? '');
$mot_de_passe = $_POST['mot_de_passe'] ?? '';
$role = trim($_POST['role'] ?? '');

// Validation : tous les champs doivent être remplis
if (empty($nom) || empty($email) || empty($mot_de_passe) || empty($role)) {
    echo json_encode(["success" => false, "message" => "Tous les champs sont obligatoires."]);
    exit();
}

// Validation du rôle : on vérifie que la valeur reçue fait partie des rôles autorisés
// Cela empêche un utilisateur malveillant d'injecter un rôle inexistant via les DevTools
$roles_autorises = ['promoteur', 'enseignant', 'etudiant'];
if (!in_array($role, $roles_autorises)) {
    echo json_encode(["success" => false, "message" => "Rôle invalide. Choisissez parmi : promoteur, enseignant, etudiant."]);
    exit();
}

// Validation basique de l'email côté serveur
// filter_var avec FILTER_VALIDATE_EMAIL vérifie le format (présence de @, domaine, etc.)
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["success" => false, "message" => "Adresse email invalide."]);
    exit();
}

// Validation de la longueur du mot de passe
// Un mot de passe trop court est facilement craquable par brute force
if (strlen($mot_de_passe) < 6) {
    echo json_encode(["success" => false, "message" => "Le mot de passe doit contenir au moins 6 caractères."]);
    exit();
}

try {
    // Vérifier que l'email n'est pas déjà utilisé dans la base
    // On fait cette vérification AVANT l'INSERT pour retourner un message clair à l'utilisateur
    // (plutôt que de laisser MySQL lever une erreur UNIQUE KEY peu lisible)
    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
    $stmtCheck->execute([':email' => $email]);
    $count = (int) $stmtCheck->fetchColumn();

    if ($count > 0) {
        echo json_encode(["success" => false, "message" => "Cet email est déjà utilisé."]);
        exit();
    }

    // PASSWORD_BCRYPT génère un hash sécurisé incluant un sel aléatoire.
    // Même deux fois le même mot de passe donnent des hashs différents.
    // Ce hash est le SEUL élément stocké en BDD — jamais le mot de passe en clair.
    $hash = password_hash($mot_de_passe, PASSWORD_BCRYPT);

    // Insertion du nouvel utilisateur avec requête préparée
    // Les paramètres nommés (:nom, :email...) empêchent toute injection SQL
    $stmtInsert = $pdo->prepare("
        INSERT INTO users (nom, email, mot_de_passe, role) 
        VALUES (:nom, :email, :mot_de_passe, :role)
    ");
    $stmtInsert->execute([
        ':nom'          => $nom,
        ':email'        => $email,
        ':mot_de_passe' => $hash,
        ':role'         => $role
    ]);

    echo json_encode(["success" => true, "message" => "Compte créé avec succès ! Vous pouvez vous connecter."]);

} catch (Exception $e) {
    // En développement on affiche l'erreur, en production on la loggerait sans l'exposer
    echo json_encode(["success" => false, "message" => "Erreur lors de l'inscription : " . $e->getMessage()]);
}
?>
