<?php
// api/create_quiz.php — Créer un quiz optionnel lié à une leçon existante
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

$lesson_id = $_POST['lesson_id'] ?? '';
$titre = trim($_POST['titre'] ?? '');

if (empty($lesson_id) || empty($titre)) {
    echo json_encode(["success" => false, "message" => "Le titre et la leçon cible sont manquants."]);
    exit();
}

try {
    // 1. Vérification sécurité (ownership)
    // Seul le propriétaire du cours (et donc de la leçon) a le droit d'y ajouter un quiz
    $stmtCheck = $pdo->prepare("
        SELECT l.id FROM lessons l 
        JOIN courses c ON l.course_id = c.id 
        WHERE l.id = ? AND c.enseignant_id = ?
    ");
    $stmtCheck->execute([$lesson_id, $_SESSION['user_id']]);
    if (!$stmtCheck->fetch()) {
        echo json_encode(["success" => false, "message" => "Cette leçon ne vous appartient pas ou n'existe pas."]);
        exit();
    }

    // 2. Vérification unicité (1 leçon = 1 quiz max)
    $stmtUnique = $pdo->prepare("SELECT id FROM quizzes WHERE lesson_id = ?");
    $stmtUnique->execute([$lesson_id]);
    if ($stmtUnique->fetch()) {
        echo json_encode(["success" => false, "message" => "Cette leçon possède déjà un quiz."]);
        exit();
    }

    // 3. Insertion du quiz parent
    $stmt = $pdo->prepare("INSERT INTO quizzes (lesson_id, titre) VALUES (?, ?)");
    $stmt->execute([$lesson_id, $titre]);
    
    echo json_encode(["success" => true, "quiz_id" => $pdo->lastInsertId(), "message" => "Quiz créé avec succès."]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur DB : " . $e->getMessage()]);
}
?>
