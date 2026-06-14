<?php
// api/submit_quiz.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Non autorisé"]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Méthode non autorisée"]);
    exit();
}

$lesson_id = $_POST['lesson_id'] ?? '';
$reponse_donnee = trim($_POST['reponse'] ?? '');
$etudiant_id = $_SESSION['user_id'];

if (empty($lesson_id) || empty($reponse_donnee)) {
    echo json_encode(["success" => false, "message" => "Paramètres manquants"]);
    exit();
}

try {
    // 1. Récupérer la bonne réponse et le module
    $stmtQuiz = $pdo->prepare("
        SELECT q.bonne_reponse, l.course_id, c.module_id 
        FROM quiz q 
        JOIN lessons l ON q.lesson_id = l.id
        JOIN courses c ON l.course_id = c.id
        WHERE q.lesson_id = ?
    ");
    $stmtQuiz->execute([$lesson_id]);
    $quizData = $stmtQuiz->fetch();

    if (!$quizData) {
        echo json_encode(["success" => false, "message" => "Quiz introuvable"]);
        exit();
    }

    $bonne_reponse = $quizData['bonne_reponse'];
    $course_id = $quizData['course_id'];
    $module_id = $quizData['module_id'];
    $est_correcte = ($reponse_donnee === $bonne_reponse) ? 1 : 0;

    // 2. Insérer ou mettre à jour la tentative
    $stmtAttempt = $pdo->prepare("
        INSERT INTO quiz_attempts (etudiant_id, lesson_id, reponse_donnee, est_correcte) 
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE reponse_donnee = VALUES(reponse_donnee), est_correcte = VALUES(est_correcte), date_passage = CURRENT_TIMESTAMP
    ");
    $stmtAttempt->execute([$etudiant_id, $lesson_id, $reponse_donnee, $est_correcte]);

    // 3. Calcul progression cours
    $stmtLessonsCours = $pdo->prepare("SELECT COUNT(*) AS total FROM lessons WHERE course_id = ?");
    $stmtLessonsCours->execute([$course_id]);
    $total_lecons_cours = $stmtLessonsCours->fetch()['total'];

    $stmtPassedCours = $pdo->prepare("
        SELECT COUNT(*) AS passed 
        FROM quiz_attempts qa 
        JOIN lessons l ON qa.lesson_id = l.id 
        WHERE l.course_id = ? AND qa.etudiant_id = ? AND qa.est_correcte = 1
    ");
    $stmtPassedCours->execute([$course_id, $etudiant_id]);
    $passed_lecons_cours = $stmtPassedCours->fetch()['passed'];

    $progression_cours = $total_lecons_cours > 0 ? round(($passed_lecons_cours / $total_lecons_cours) * 100) : 0;

    // 4. Calcul progression module globale
    $stmtAllCourses = $pdo->prepare("SELECT id FROM courses WHERE module_id = ?");
    $stmtAllCourses->execute([$module_id]);
    $moduleCourses = $stmtAllCourses->fetchAll();

    $total_progression_module = 0;
    $nb_courses_in_module = count($moduleCourses);
    $all_courses_100_percent = true;

    if ($nb_courses_in_module > 0) {
        foreach ($moduleCourses as $mc) {
            $mc_id = $mc['id'];
            $stmtL = $pdo->prepare("SELECT COUNT(*) AS total FROM lessons WHERE course_id = ?");
            $stmtL->execute([$mc_id]);
            $mc_tot = $stmtL->fetch()['total'];

            if ($mc_tot > 0) {
                $stmtP = $pdo->prepare("
                    SELECT COUNT(*) AS passed 
                    FROM quiz_attempts qa 
                    JOIN lessons l ON qa.lesson_id = l.id 
                    WHERE l.course_id = ? AND qa.etudiant_id = ? AND qa.est_correcte = 1
                ");
                $stmtP->execute([$mc_id, $etudiant_id]);
                $mc_pass = $stmtP->fetch()['passed'];
                
                $mc_prog = round(($mc_pass / $mc_tot) * 100);
                $total_progression_module += $mc_prog;

                if ($mc_prog < 100) {
                    $all_courses_100_percent = false;
                }
            } else {
                $all_courses_100_percent = false; // Cours vide, on ne valide pas le module
            }
        }
        $progression_module = round($total_progression_module / $nb_courses_in_module);
    } else {
        $progression_module = 0;
        $all_courses_100_percent = false;
    }

    // 5. Génération du certificat si validation
    $certificat_obtenu = false;
    if ($all_courses_100_percent) {
        $checkCertif = $pdo->prepare("SELECT id FROM certificates WHERE etudiant_id = ? AND module_id = ?");
        $checkCertif->execute([$etudiant_id, $module_id]);
        
        if (!$checkCertif->fetch()) {
            $code = 'CERT-' . strtoupper(bin2hex(random_bytes(4)));
            $insertCertif = $pdo->prepare("INSERT INTO certificates (etudiant_id, module_id, code_certificat) VALUES (?, ?, ?)");
            $insertCertif->execute([$etudiant_id, $module_id, $code]);
            $certificat_obtenu = true; // Renvoie true SEULEMENT si vient d'être validé
        }
    }

    echo json_encode([
        "success" => true,
        "correct" => (bool)$est_correcte,
        "bonne_reponse" => $bonne_reponse,
        "progression_cours" => $progression_cours,
        "progression_module" => $progression_module,
        "certificat_obtenu" => $certificat_obtenu,
        "module_id" => $module_id
    ]);

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur : " . $e->getMessage()]);
}
