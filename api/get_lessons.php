<?php
// api/get_lessons.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Non autorisé"]);
    exit();
}

$course_id = $_GET['course_id'] ?? '';
$etudiant_id = $_SESSION['user_id'];

if (empty($course_id)) {
    echo json_encode(["success" => false, "message" => "ID du cours manquant"]);
    exit();
}

try {
    // 1. Informations du cours + module
    $stmtCourse = $pdo->prepare("SELECT c.titre AS titre_cours, c.module_id, m.titre AS titre_module FROM courses c JOIN modules m ON c.module_id = m.id WHERE c.id = ?");
    $stmtCourse->execute([$course_id]);
    $courseData = $stmtCourse->fetch();

    if (!$courseData) {
        echo json_encode(["success" => false, "message" => "Cours introuvable"]);
        exit();
    }
    $module_id = $courseData['module_id'];

    // 2. Les leçons du cours
    $stmtLessons = $pdo->prepare("
        SELECT l.id, l.titre, l.type, l.chemin_fichier,
               q.id AS quiz_id, q.question, q.option_a, q.option_b, q.option_c,
               qa.est_correcte
        FROM lessons l
        JOIN quiz q ON l.id = q.lesson_id
        LEFT JOIN quiz_attempts qa ON qa.lesson_id = l.id AND qa.etudiant_id = ?
        WHERE l.course_id = ?
        ORDER BY l.id ASC
    ");
    $stmtLessons->execute([$etudiant_id, $course_id]);
    $lessonsRaw = $stmtLessons->fetchAll();

    $lessons = [];
    $total_cours_lessons = count($lessonsRaw);
    $passed_cours_lessons = 0;

    foreach ($lessonsRaw as $row) {
        $statut_quiz = false;
        if ($row['est_correcte'] === 1) {
            $statut_quiz = true;
            $passed_cours_lessons++;
        }

        $lessons[] = [
            "id" => $row['id'],
            "titre" => htmlspecialchars($row['titre']),
            "type" => $row['type'],
            "chemin_fichier" => htmlspecialchars($row['chemin_fichier']),
            "fichier_disponible" => file_exists(__DIR__ . '/../' . $row['chemin_fichier']),
            "statut_quiz" => $statut_quiz,
            "quiz" => [
                "id" => $row['quiz_id'],
                "question" => htmlspecialchars($row['question']),
                "option_a" => htmlspecialchars($row['option_a']),
                "option_b" => htmlspecialchars($row['option_b']),
                "option_c" => htmlspecialchars($row['option_c'])
            ]
        ];
    }

    // Calcul progression du cours
    $progression_cours = $total_cours_lessons > 0 ? round(($passed_cours_lessons / $total_cours_lessons) * 100) : 0;

    // 3. Calcul de la progression globale du module
    $stmtAllCourses = $pdo->prepare("SELECT id FROM courses WHERE module_id = ?");
    $stmtAllCourses->execute([$module_id]);
    $moduleCourses = $stmtAllCourses->fetchAll();
    
    $total_progression_module = 0;
    $nb_courses_in_module = count($moduleCourses);

    if ($nb_courses_in_module > 0) {
        foreach ($moduleCourses as $mc) {
            $mc_id = $mc['id'];
            $stmtL = $pdo->prepare("SELECT COUNT(*) AS total FROM lessons WHERE course_id = ?");
            $stmtL->execute([$mc_id]);
            $mc_total_lessons = $stmtL->fetch()['total'];

            if ($mc_total_lessons > 0) {
                $stmtQ = $pdo->prepare("
                    SELECT COUNT(*) AS passed 
                    FROM quiz_attempts qa 
                    JOIN lessons l ON qa.lesson_id = l.id 
                    WHERE l.course_id = ? AND qa.etudiant_id = ? AND qa.est_correcte = 1
                ");
                $stmtQ->execute([$mc_id, $etudiant_id]);
                $mc_passed_lessons = $stmtQ->fetch()['passed'];
                
                $mc_prog = ($mc_passed_lessons / $mc_total_lessons) * 100;
                $total_progression_module += round($mc_prog);
            } else {
                $total_progression_module += 0;
            }
        }
        $progression_module = round($total_progression_module / $nb_courses_in_module);
    } else {
        $progression_module = 0;
    }

    // 4. Vérification certificat existant
    $checkCertif = $pdo->prepare("SELECT id FROM certificates WHERE etudiant_id = ? AND module_id = ?");
    $checkCertif->execute([$etudiant_id, $module_id]);
    $has_certif = $checkCertif->fetch() ? true : false;

    echo json_encode([
        "success" => true,
        "titre_module" => $courseData['titre_module'],
        "titre_cours" => $courseData['titre_cours'],
        "progression_cours" => $progression_cours,
        "progression_module" => $progression_module,
        "certificat_obtenu" => $has_certif, // Déjà obtenu
        "module_id" => $module_id,
        "lessons" => $lessons
    ]);

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur : " . $e->getMessage()]);
}
