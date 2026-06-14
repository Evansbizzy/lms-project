<?php
// api/get_teacher_lessons.php — Récupérer toutes les leçons d'un cours (Vue Enseignant)
// Ce point d'entrée retourne les données structurées des quiz (présence ou absence)
// avec un comptage des questions par quiz.
session_start();
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'enseignant') {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Non autorisé"]);
    exit();
}

$course_id = $_GET['course_id'] ?? '';

try {
    // Vérifier l'ownership du cours
    $stmtCheck = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND enseignant_id = ?");
    $stmtCheck->execute([$course_id, $_SESSION['user_id']]);
    if (!$stmtCheck->fetch()) {
        echo json_encode(["success" => false, "message" => "Cours introuvable ou vous n'en êtes pas l'enseignant."]);
        exit();
    }

    // Récupération des leçons avec jointure gauche sur les quiz optionnels
    $stmt = $pdo->prepare("
        SELECT l.*, q.id as quiz_id, q.titre as quiz_titre,
               COUNT(qq.id) as questions_count
        FROM lessons l
        LEFT JOIN quizzes q ON q.lesson_id = l.id
        LEFT JOIN quiz_questions qq ON qq.quiz_id = q.id
        WHERE l.course_id = ?
        GROUP BY l.id
        ORDER BY l.created_at ASC
    ");
    $stmt->execute([$course_id]);
    $lessons = $stmt->fetchAll();
    
    $result = [];
    foreach ($lessons as $l) {
        $result[] = [
            'lesson_id' => $l['id'],
            'titre' => $l['titre'],
            'type' => $l['type'],
            // Si la clé quiz_id est null, c'est qu'il n'y a pas de quiz
            'quiz_exists' => !is_null($l['quiz_id']),
            'quiz_id' => $l['quiz_id'],
            'quiz_titre' => $l['quiz_titre'],
            'questions_count' => (int)$l['questions_count']
        ];
    }
    
    echo json_encode(["success" => true, "lessons" => $result]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur DB: " . $e->getMessage()]);
}
?>
