<?php
// api/add_module.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'promoteur') {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Non autorisé"]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Méthode non autorisée"]);
    exit();
}

$titre = trim($_POST['titre'] ?? '');
$description = trim($_POST['description'] ?? '');
$promoteur_id = $_SESSION['user_id'];

if (empty($titre)) {
    echo json_encode(["success" => false, "message" => "Le titre du module est requis"]);
    exit();
}

try {
    // created_by correspond à la colonne du nouveau schéma (anciennement promoteur_id)
    $stmt = $pdo->prepare("INSERT INTO modules (titre, description, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$titre, $description, $promoteur_id]);
    echo json_encode(["success" => true, "message" => "Module créé avec succès"]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur lors de la création du module : " . $e->getMessage()]);
}
