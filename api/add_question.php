<?php
// api/add_question.php — Ajouter une question à un quiz existant
session_start();
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'enseignant') {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Non autorisé"]);
    exit();
}

$quiz_id = $_POST['quiz_id'] ?? '';
$question = trim($_POST['question'] ?? '');
$option_a = trim($_POST['option_a'] ?? '');
$option_b = trim($_POST['option_b'] ?? '');
$option_c = trim($_POST['option_c'] ?? '');
$bonne_reponse = trim($_POST['bonne_reponse'] ?? '');
$ordre = (int)($_POST['ordre'] ?? 0);

if (empty($quiz_id) || empty($question) || empty($option_a) || empty($option_b) || empty($option_c) || empty($bonne_reponse)) {
    echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs de la question."]);
    exit();
}

if (!in_array($bonne_reponse, ['A', 'B', 'C'])) {
    echo json_encode(["success" => false, "message" => "La bonne réponse doit être sélectionnée parmi A, B ou C."]);
    exit();
}

try {
    // 1. Vérification sécurité longue-portée (ownership)
    // On repasse la cascade de clés pour s'assurer que l'enseignant est bien le vrai garant
    // de ce quiz caché derrière la leçon caché derrière le cours.
    $stmtCheck = $pdo->prepare("
        SELECT q.id FROM quizzes q
        JOIN lessons l ON q.lesson_id = l.id
        JOIN courses c ON l.course_id = c.id
        WHERE q.id = ? AND c.enseignant_id = ?
    ");
    $stmtCheck->execute([$quiz_id, $_SESSION['user_id']]);
    if (!$stmtCheck->fetch()) {
        echo json_encode(["success" => false, "message" => "Ce quiz ne vous appartient pas."]);
        exit();
    }

    // 2. Insertion de la question enfant
    $stmt = $pdo->prepare("
        INSERT INTO quiz_questions (quiz_id, question, option_a, option_b, option_c, bonne_reponse, ordre) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$quiz_id, $question, $option_a, $option_b, $option_c, $bonne_reponse, $ordre]);
    
    echo json_encode(["success" => true, "question_id" => $pdo->lastInsertId(), "message" => "Question ajoutée avec succès."]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur DB : " . $e->getMessage()]);
}
?>
