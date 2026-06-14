<?php
// api/add_course.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'enseignant') {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Non autorisé"]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Méthode non autorisée"]);
    exit();
}

$module_id = $_POST['module_id'] ?? '';
$titre = trim($_POST['titre'] ?? '');
$description = trim($_POST['description'] ?? '');
$enseignant_id = $_SESSION['user_id'];

if (empty($module_id) || empty($titre)) {
    echo json_encode(["success" => false, "message" => "Le module cible et le titre sont requis"]);
    exit();
}

try {
    $stmt = $pdo->prepare("INSERT INTO courses (module_id, titre, description, enseignant_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$module_id, $titre, $description, $enseignant_id]);
    echo json_encode(["success" => true, "message" => "Cours créé avec succès"]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur lors de la création du cours : " . $e->getMessage()]);
}
