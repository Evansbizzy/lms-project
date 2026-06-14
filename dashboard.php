<?php
// dashboard.php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Nom de l'utilisateur
$stmtU = $pdo->prepare("SELECT nom FROM users WHERE id = ?");
$stmtU->execute([$user_id]);
$user = $stmtU->fetch();
$nom = $user['nom'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - LMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
</head>
<body class="bg-light">

<nav class="navbar">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="dashboard.php" class="navbar-brand">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path></svg>
            LMS Platform
        </a>
        <div class="navbar-user d-flex align-items-center">
            <span class="mr-3">Bonjour, <strong><?= htmlspecialchars($nom) ?></strong> <span class="badge badge-role role-<?= $role ?>"><?= ucfirst($role) ?></span></span>
            <button id="btn-darkmode" onclick="toggleDarkMode()" class="btn btn-sm btn-outline mr-2" style="font-size:1.2rem; border:none; background:transparent;">🌙</button>
            <a href="#" id="logoutBtn" class="btn btn-sm btn-outline">Déconnexion</a>
        </div>
    </div>
</nav>

<div class="container mt-5" id="maincontent">
    <?php if ($role === 'promoteur'): ?>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="section-title">Gestion des Modules</h2>
            <button class="btn btn-primary shadow-sm" onclick="toggleModal('modalModule')">➕ Nouveau Module</button>
        </div>

        <div class="card mb-5 glassmorphism">
            <h3 class="mb-4 text-muted">Vos modules actifs</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>ID</th><th>Titre</th><th>Description</th><th>Date Création</th></tr></thead>
                    <tbody>
                        <?php
                        $stmtM = $pdo->prepare("SELECT id, titre, description, created_at FROM modules WHERE created_by = ? ORDER BY created_at DESC");
                        $stmtM->execute([$user_id]);
                        while ($m = $stmtM->fetch()):
                        ?>
                        <tr>
                            <td><?= $m['id'] ?></td>
                            <td class="font-weight-600"><?= htmlspecialchars($m['titre']) ?></td>
                            <td class="text-muted"><?= htmlspecialchars(strlen($m['description'])>50 ? substr($m['description'], 0, 50).'...' : $m['description']) ?></td>
                            <td><?= date('d/m/Y', strtotime($m['created_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card glassmorphism">
            <h3 class="mb-4 text-muted">Certificats Délivrés <small>(Lecture seule)</small></h3>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Code</th><th>Étudiant</th><th>Module</th><th>Date Obtention</th></tr></thead>
                    <tbody>
                        <?php
                        // On utilise les colonnes du nouveau schéma : delivered_at au lieu de date_obtention
                        // et l'id du certificat. (le code_certificat n'existe plus dans le schéma, on affiche l'ID)
                        $stmtC = $pdo->prepare("
                            SELECT c.id AS cert_id, c.delivered_at, u.nom, m.titre 
                            FROM certificates c
                            JOIN users u ON c.etudiant_id = u.id
                            JOIN modules m ON c.module_id = m.id
                            WHERE m.created_by = ?
                            ORDER BY c.delivered_at DESC
                        ");
                        $stmtC->execute([$user_id]);
                        while ($c = $stmtC->fetch()):
                        ?>
                        <tr>
                            <td><code class="tag-code">CERT-<?= str_pad($c['cert_id'], 4, '0', STR_PAD_LEFT) ?></code></td>
                            <td class="font-weight-600"><?= htmlspecialchars($c['nom']) ?></td>
                            <td><?= htmlspecialchars($c['titre']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($c['delivered_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Ajout Module -->
        <div class="modal" id="modalModule">
            <div class="modal-content glassmorphism">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Créer un Module</h3>
                    <span class="close" onclick="toggleModal('modalModule')">&times;</span>
                </div>
                <form id="formAddModule">
                    <div class="form-group mb-3">
                        <label>Titre du module</label>
                        <input type="text" name="titre" required class="input-modern">
                    </div>
                    <div class="form-group mb-4">
                        <label>Description (Objectifs, contenu...)</label>
                        <textarea name="description" rows="3" class="input-modern"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Enregistrer</button>
                    <div id="resModule" class="mt-3"></div>
                </form>
            </div>
        </div>

    <?php elseif ($role === 'enseignant'): ?>
        
        <!-- LEVEL 1 : VUE DES COURS -->
        <div id="teacherLevel1">
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card h-100 glassmorphism p-4">
                        <h3 class="mb-4">Créer un Nouveau Cours</h3>
                        <form id="formAddCourse">
                            <div class="form-group mb-3">
                                <label>Rattacher au module parent</label>
                                <select name="module_id" required class="input-modern">
                                    <option value="">-- Sélectionnez un module ciblé --</option>
                                    <?php
                                    $stmtAllM = $pdo->query("SELECT id, titre FROM modules ORDER BY titre");
                                    while ($am = $stmtAllM->fetch()):
                                    ?>
                                    <option value="<?= $am['id'] ?>"><?= htmlspecialchars($am['titre']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group mb-3">
                                <label>Titre du cours</label>
                                <input type="text" name="titre" required class="input-modern">
                            </div>
                            <div class="form-group mb-4">
                                <label>Description du cours</label>
                                <textarea name="description" rows="3" class="input-modern"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Créer le cours</button>
                            <div id="resCourse" class="mt-3"></div>
                        </form>
                    </div>
                </div>
                
                <div class="col-md-6 mb-4">
                    <div class="card h-100 glassmorphism p-4">
                        <h3 class="mb-4">Vos cours créés</h3>
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>Titre Cours</th><th>Module</th><th>Actions</th></tr></thead>
                                <tbody>
                                    <?php
                                    $stmtMyC = $pdo->prepare("SELECT c.id, c.titre, m.titre AS m_titre FROM courses c JOIN modules m ON c.module_id = m.id WHERE enseignant_id = ? ORDER BY c.id DESC");
                                    $stmtMyC->execute([$user_id]);
                                    while ($myc = $stmtMyC->fetch()):
                                    ?>
                                    <tr>
                                        <td class="font-weight-600"><?= htmlspecialchars($myc['titre']) ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($myc['m_titre']) ?></span></td>
                                        <td>
                                            <!-- Bouton pour passer au Level 2 -->
                                            <button class="btn btn-sm btn-outline-success" onclick="teacherOpenCourse(<?= $myc['id'] ?>, '<?= addslashes(htmlspecialchars($myc['titre'])) ?>')">Gérer Leçons</button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- LEVEL 2 : VUE DES LEÇONS D'UN COURS -->
        <div id="teacherLevel2" style="display:none;">
            <div class="d-flex justify-content-between align-items-center mb-4 sticky-top bg-primary py-3 px-4 border-bottom rounded">
                <button class="btn btn-outline-success" style="color:white; border-color:white;" onclick="teacherBackToLevel1()">
                    <span class="mr-2">←</span> Retour aux cours
                </button>
                <h3 class="m-0 text-white" id="teacherCourseTitle">...</h3>
            </div>
            
            <div class="row">
                <!-- Formulaire d'ajout de leçon (Fichier uniquement) -->
                <div class="col-md-5 mb-4">
                    <div class="card glassmorphism p-4 border-accent">
                        <h4 class="mb-4">Ajouter un support de leçon</h4>
                        <form id="formAddLessonFile">
                            <input type="hidden" name="course_id" id="hiddenCourseId">
                            <div class="form-group mb-3">
                                <label>Titre de la leçon</label>
                                <input type="text" name="titre" required class="input-modern">
                            </div>
                            <div class="form-group mb-3">
                                <label>Type de support</label>
                                <select name="type" required class="input-modern">
                                    <option value="pdf">Fichier PDF (.pdf)</option>
                                    <option value="video">Vidéo (.mp4, .webm)</option>
                                </select>
                            </div>
                            <div class="form-group mb-4">
                                <label>Fichier à téléverser (Max 20Mo)</label>
                                <input type="file" name="fichier" required class="input-file">
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Publier la leçon</button>
                            <div id="resLessonFile" class="mt-3"></div>
                        </form>
                    </div>
                </div>
                
                <!-- Liste dynamiques des leçons -->
                <div class="col-md-7 mb-4">
                    <div class="card glassmorphism p-4">
                        <h4 class="mb-4">Leçons actuelles</h4>
                        <div id="teacherLessonsList">
                            <!-- Injecté via JS (Fetch -> get_teacher_lessons.php) -->
                            <div class="text-center p-4"><span class="text-muted">Chargement...</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- LEVEL 3 : ÉDITEUR DE QUIZ -->
        <div id="teacherLevel3" style="display:none;">
            <div class="d-flex justify-content-between align-items-center mb-4 sticky-top bg-secondary py-3 px-4 border-bottom rounded">
                <button class="btn btn-outline-success" style="color:white; border-color:white;" onclick="teacherBackToLevel2()">
                    <span class="mr-2">←</span> Retour aux leçons
                </button>
                <h3 class="m-0 text-white" id="teacherQuizTitle">...</h3>
            </div>
            
            <div class="row">
                <!-- Formulaire d'ajout de question -->
                <div class="col-md-5 mb-4">
                    <div class="card glassmorphism p-4 border-accent">
                        <h4 class="mb-4 c-primary">Nouvelle Question</h4>
                        <form id="formAddQuestion">
                            <input type="hidden" name="quiz_id" id="hiddenQuizId">
                            <div class="form-group mb-3">
                                <label>Intitulé de la question</label>
                                <input type="text" name="question" required class="input-modern">
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-12 form-group"><label class="text-sm">Option A</label><input type="text" name="option_a" required class="input-modern input-sm"></div>
                                <div class="col-md-12 form-group"><label class="text-sm">Option B</label><input type="text" name="option_b" required class="input-modern input-sm"></div>
                                <div class="col-md-12 form-group"><label class="text-sm">Option C</label><input type="text" name="option_c" required class="input-modern input-sm"></div>
                            </div>
                            <div class="form-group mb-3">
                                <label>Réponse correcte</label>
                                <select name="bonne_reponse" required class="input-modern">
                                    <option value="A">Option A</option>
                                    <option value="B">Option B</option>
                                    <option value="C">Option C</option>
                                </select>
                            </div>
                            <div class="form-group mb-4">
                                <label>Ordre d'affichage (Optionnel)</label>
                                <input type="number" name="ordre" value="0" class="input-modern">
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Ajouter au quiz</button>
                            <div id="resQuestion" class="mt-3"></div>
                        </form>
                    </div>
                </div>

                <!-- Liste dynamique des questions -->
                <div class="col-md-7 mb-4">
                    <div class="card glassmorphism p-4">
                        <h4 class="mb-4">Questions du Quiz</h4>
                        <div id="teacherQuestionsList">
                            <!-- Injecté via JS (Fetch -> get_quiz_questions.php) -->
                            <div class="text-center p-4"><span class="text-muted">Chargement...</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($role === 'etudiant'): ?>
        
        <!-- Vue Grille -->
        <div id="etudiantGrid" class="fade-in">
            <div class="hero-banner">
                <h1 class="mb-2">Bonjour <?= htmlspecialchars($nom) ?> !</h1>
                <p style="font-size: 1.1rem; opacity: 0.9;">Prêt(e) à reprendre votre apprentissage ? Sélectionnez un module pour continuer.</p>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mb-5">
                <h2 class="section-title">Votre parcours</h2>
                <div class="badge-status">Phase d'étude</div>
            </div>

            <?php
            $modules = $pdo->query("SELECT id, titre, description FROM modules ORDER BY id ASC")->fetchAll();
            $hasContent = false;
            foreach ($modules as $mod):
                $mod_id = $mod['id'];
                $stmtAllCourses = $pdo->prepare("SELECT id, titre, description FROM courses WHERE module_id = ?");
                $stmtAllCourses->execute([$mod_id]);
                $courses = $stmtAllCourses->fetchAll();

                if (count($courses) > 0): $hasContent = true;
            ?>
            <div class="module-section card mb-5 p-4 glassmorphism">
                <div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
                    <div>
                        <h3 class="module-title mb-1">Module : <?= htmlspecialchars($mod['titre']) ?></h3>
                        <p class="text-muted"><?= htmlspecialchars($mod['description']) ?></p>
                    </div>
                    <!-- On va initialiser ces données via la premiere requete get_lessons, on met 0% pour le frontend direct -->
                    <div class="module-progression-container card-inner-box">
                        <div class="d-flex justify-content-between mb-1">
                            <small class="font-weight-600">Progression globale</small>
                            <small class="font-weight-600"><span class="prog-mod-text" data-mod="<?= $mod_id ?>">0</span>%</small>
                        </div>
                        <div class="progress"><div class="progress-bar bg-success prog-mod-bar" data-mod="<?= $mod_id ?>" style="width: 0%"></div></div>
                        <div class="certif-btn-container mt-2" data-mod-cert="<?= $mod_id ?>" style="display:none;">
                            <a href="certificat.php?module_id=<?= $mod_id ?>" class="btn btn-sm btn-success w-100">🎉 Voir mon certificat</a>
                        </div>
                    </div>
                </div>
                
                <div class="course-grid">
                    <?php foreach ($courses as $c): $c_id = $c['id']; ?>
                    <div class="course-card card p-4 d-flex flex-column hover-lift" onclick="loadCourseLessons(<?= $c_id ?>)">
                        <div class="course-icon mb-3">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>
                        </div>
                        <h5 class="c-primary mb-2 line-clamp-2"><?= htmlspecialchars($c['titre']) ?></h5>
                        <p class="text-sm text-muted flex-grow-1 line-clamp-3"><?= htmlspecialchars($c['description']) ?></p>
                        
                        <div class="mt-4 pt-3 border-top">
                            <div class="d-flex justify-content-between mb-2">
                                <small class="text-muted text-xs text-uppercase font-weight-600">Couverture</small>
                                <small class="font-weight-bold text-primary"><span class="prog-cours-text" data-cours="<?= $c_id ?>">0</span>%</small>
                            </div>
                            <div class="progress progress-sm"><div class="progress-bar bg-primary prog-cours-bar" data-cours="<?= $c_id ?>" style="width: 0%"></div></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; endforeach; 
            if(!$hasContent) echo "<div class='alert alert-info'>Aucun contenu disponible pour le moment.</div>";
            ?>
        </div>

        <!-- ZONE D'AFFICHAGE DES LEÇONS (Asynchrone) -->
        <div id="lessonArea" class="fade-in" style="display: none;">
            <div class="d-flex justify-content-between align-items-center mb-4 sticky-top bg-light py-3 border-bottom" style="z-index: 10;">
                <button class="btn btn-outline" onclick="closeLessonArea()">
                    <span class="mr-2">←</span> Retour au parcours
                </button>
                <div class="module-progression-container card-inner-box d-flex align-items-center m-0 py-2">
                    <span class="text-sm font-weight-600 mr-3">Progression Cours : <span id="live-course-prog" class="text-primary">0</span>%</span>
                    <div class="progress progress-sm" style="width: 150px;"><div class="progress-bar bg-primary" id="live-course-bar" style="width: 0%"></div></div>
                </div>
            </div>
            
            <div class="card glassmorphism p-5">
                <div class="mb-5 text-center">
                    <span class="badge bg-secondary mb-2" id="lessonViewModule">...</span>
                    <h2 id="lessonViewTitle" class="display-title">...</h2>
                </div>
                
                <div id="lessonContentContainer" class="lesson-timeline">
                    <!-- Les leçons seront injectées ici par Javascript -->
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>

<div id="toastContainer" class="toast-container position-fixed bottom-0 right-0 p-3" style="z-index: 1100; right: 20px; bottom: 20px;"></div>

<script src="js/app.js?v=<?= time() ?>"></script>
</body>
</html>
