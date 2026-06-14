<?php
// api/add_lesson.php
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

$course_id = $_POST['course_id'] ?? '';
$titre = trim($_POST['titre'] ?? '');
$type = $_POST['type'] ?? '';

if (empty($course_id) || empty($titre) || empty($type)) {
    echo json_encode(["success" => false, "message" => "Tous les champs (titre, type, cours) sont obligatoires."]);
    exit();
}
if ($type !== 'pdf' && $type !== 'video') {
    echo json_encode(["success" => false, "message" => "Type de leçon invalide (attendu: pdf ou video)."]);
    exit();
}

// Sécurité: Est-ce que le cours appartient à l'enseignant ?
try {
    $stmtCheck = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND enseignant_id = ?");
    $stmtCheck->execute([$course_id, $_SESSION['user_id']]);
    if (!$stmtCheck->fetch()) {
        echo json_encode(["success" => false, "message" => "Ce cours ne vous appartient pas ou n'existe pas."]);
        exit();
    }
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur DB."]);
    exit();
}

// Gestion de l'upload du fichier
if (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["success" => false, "message" => "Erreur lors du téléversement du fichier."]);
    exit();
}

$fileTmpPath = $_FILES['fichier']['tmp_name'];
$fileName = $_FILES['fichier']['name'];
$fileSize = $_FILES['fichier']['size'];
$fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

$allowedPdf = ['pdf'];
$allowedVideo = ['mp4', 'webm'];

if ($type === 'pdf' && !in_array($fileExtension, $allowedPdf)) {
    echo json_encode(["success" => false, "message" => "Pour un type PDF, l'extension doit être .pdf"]);
    exit();
}
if ($type === 'video' && !in_array($fileExtension, $allowedVideo)) {
    echo json_encode(["success" => false, "message" => "Pour un type Vidéo, l'extension doit être .mp4 ou .webm"]);
    exit();
}

if ($fileSize > 20971520) { // 20 MB max
    echo json_encode(["success" => false, "message" => "Le fichier dépasse la taille maximale autorisée de 20Mo."]);
    exit();
}

// Renommage avec uniqid pour éviter les collisions et injections
$newFileName = uniqid() . '.' . $fileExtension;
$uploadFileDir = '../uploads/';
if (!is_dir($uploadFileDir)) {
    mkdir($uploadFileDir, 0755, true);
}
$destFilePath = $uploadFileDir . $newFileName;
$dbFilePath = 'uploads/' . $newFileName;

try {
    // move_uploaded_file empêche toute falsification de dépôt
    if (!move_uploaded_file($fileTmpPath, $destFilePath)) {
        throw new Exception("Impossible de déplacer le fichier vers le dossier uploads. Vérifiez les permissions.");
    }

    // Leçon ajoutée sans quiz ! Le quiz est devenu indépendant (Phase E)
    $stmt = $pdo->prepare("INSERT INTO lessons (titre, type, chemin_fichier, course_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$titre, $type, $dbFilePath, $course_id]);
    $lesson_id = $pdo->lastInsertId();

    echo json_encode(["success" => true, "lesson_id" => $lesson_id, "titre" => $titre, "message" => "Leçon ajoutée avec succès !"]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur : " . $e->getMessage()]);
}
?>
