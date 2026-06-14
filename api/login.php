<?php
// api/login.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Méthode non autorisée"]);
    exit();
}

$email = $_POST['email'] ?? '';
$password = $_POST['mot_de_passe'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs"]);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT id, mot_de_passe, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['mot_de_passe'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        
        echo json_encode([
            "success" => true, 
            "message" => "Connexion réussie", 
            "role" => $user['role']
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Email ou mot de passe incorrect"]);
    }
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur serveur : " . $e->getMessage()]);
}
