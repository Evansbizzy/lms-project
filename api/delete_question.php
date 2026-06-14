<?php
// api/delete_question.php — Supprimer une question d'un quiz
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

$question_id = $_POST['question_id'] ?? '';

try {
    // Vérification de sécurité avancée : seul le propriétaire de l'infrastructure mère
    // peut supprimer la question. En effet, `question_id` pourrait être manipulé côté client.
    $stmtCheck = $pdo->prepare("
        SELECT qq.id FROM quiz_questions qq
        JOIN quizzes q ON qq.quiz_id = q.id
        JOIN lessons l ON q.lesson_id = l.id
        JOIN courses c ON l.course_id = c.id
        WHERE qq.id = ? AND c.enseignant_id = ?
    ");
    $stmtCheck->execute([$question_id, $_SESSION['user_id']]);
    if (!$stmtCheck->fetch()) {
        echo json_encode(["success" => false, "message" => "Cette question ne vous appartient pas ou elle a déjà été supprimée."]);
        exit();
    }

    $stmt = $pdo->prepare("DELETE FROM quiz_questions WHERE id = ?");
    $stmt->execute([$question_id]);
    
    echo json_encode(["success" => true, "message" => "La question a été supprimée définitivement."]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur DB : " . $e->getMessage()]);
}
?>
