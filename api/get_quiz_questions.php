<?php
// api/get_quiz_questions.php — Retourner la liste de l'intégrité des questions d'un quiz
session_start();
require_once '../config/db.php';
header('Content-Type: application/json');

// Autorisé aux enseignants (mode édition) ET aux étudiants (plus tard)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['enseignant', 'etudiant'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Non autorisé"]);
    exit();
}

$quiz_id = $_GET['quiz_id'] ?? '';

try {
    // IMPORTANT : On ne retourne JAMAIS bonne_reponse dans le JSON
    // Cela expose la réponse en clair sur le front-end à la merci de n'importe quel devtool.
    $stmt = $pdo->prepare("
        SELECT id, question, option_a, option_b, option_c, ordre
        FROM quiz_questions
        WHERE quiz_id = ?
        ORDER BY ordre ASC
    ");
    $stmt->execute([$quiz_id]);
    $questions = $stmt->fetchAll();
    
    echo json_encode(["success" => true, "questions" => $questions]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur DB: " . $e->getMessage()]);
}
?>
