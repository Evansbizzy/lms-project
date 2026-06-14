<?php
// helpers.php — Fonctions PHP réutilisables pour le LMS
// Ce fichier est INCLUS par les endpoints API, il ne s'exécute pas seul.
// Il ne doit PAS appeler session_start() — c'est fait dans le fichier appelant.

/**
 * Calcule la progression d'un étudiant dans un module.
 *
 * Logique :
 *   1. On compte le nombre total de leçons appartenant à ce module
 *      (via la jointure lessons → courses → modules)
 *   2. On compte combien de ces leçons ont completed=TRUE dans student_progress
 *      pour cet étudiant
 *   3. Progression = (leçons complétées / total leçons) * 100
 *
 * @param PDO $pdo      Instance de connexion PDO
 * @param int $etudiantId  ID de l'étudiant
 * @param int $moduleId    ID du module
 * @return float           Pourcentage de progression (0 à 100)
 */
function calculerProgressionModule(PDO $pdo, int $etudiantId, int $moduleId): float {
    // Compter le total de leçons dans ce module
    $stmtTotal = $pdo->prepare("
        SELECT COUNT(l.id) as total
        FROM lessons l
        JOIN courses c ON l.course_id = c.id
        WHERE c.module_id = :module_id
    ");
    $stmtTotal->execute([':module_id' => $moduleId]);
    $total = (int) $stmtTotal->fetchColumn();

    // Si le module n'a aucune leçon, progression = 0 (évite la division par zéro)
    if ($total === 0) return 0.0;

    // Compter les leçons complétées par cet étudiant dans ce module
    $stmtDone = $pdo->prepare("
        SELECT COUNT(sp.id) as done
        FROM student_progress sp
        JOIN lessons l ON sp.lesson_id = l.id
        JOIN courses c ON l.course_id = c.id
        WHERE c.module_id = :module_id
          AND sp.etudiant_id = :etudiant_id
          AND sp.completed = TRUE
    ");
    $stmtDone->execute([
        ':module_id'   => $moduleId,
        ':etudiant_id' => $etudiantId
    ]);
    $done = (int) $stmtDone->fetchColumn();

    return round(($done / $total) * 100, 2);
}

/**
 * Génère un certificat si l'étudiant a complété toutes les leçons d'un module.
 *
 * Logique :
 *   On appelle calculerProgressionModule(). Si le résultat est 100%,
 *   on INSERT dans la table certificates (IGNORE si déjà délivré grâce à UNIQUE KEY).
 *
 * @param PDO $pdo
 * @param int $etudiantId
 * @param int $moduleId
 * @return bool  TRUE si un nouveau certificat vient d'être créé, FALSE sinon
 */
function genererCertificatSiModule100(PDO $pdo, int $etudiantId, int $moduleId): bool {
    $progression = calculerProgressionModule($pdo, $etudiantId, $moduleId);

    if ($progression < 100.0) {
        return false; // Le module n'est pas encore entièrement complété
    }

    // INSERT IGNORE : si le certificat existe déjà (UNIQUE KEY), on n'insère pas en double
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO certificates (etudiant_id, module_id)
        VALUES (:etudiant_id, :module_id)
    ");
    $stmt->execute([
        ':etudiant_id' => $etudiantId,
        ':module_id'   => $moduleId
    ]);

    // rowCount() retourne 1 si l'INSERT a eu lieu, 0 si la ligne existait déjà
    return $stmt->rowCount() > 0;
}
?>
