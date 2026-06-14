<?php
// index.php — Page d'accueil du LMS : connexion + inscription
// Si l'utilisateur est déjà connecté (session active), on le redirige vers le dashboard
// pour éviter qu'il voie le formulaire de connexion inutilement.
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LMS - Connexion & Inscription</title>
    <!-- Inter pour le corps de texte, Outfit pour les titres — cohérence typographique -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
</head>
<body class="login-body">
    <div class="login-layout">
        <!-- Panneau latéral décoratif (masqué sur mobile via CSS media query) -->
        <div class="login-sidepanel">
            <div class="sidepanel-content">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="mb-4 text-white"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path></svg>
                <h1 class="font-outfit" style="color: white; font-size: 2.5rem; margin-bottom: 1rem;">Votre Espace <br>d'Apprentissage</h1>
                <p style="color: rgba(255,255,255,0.8); font-size: 1.1rem; line-height: 1.7;">Accédez à vos cours, suivez votre progression en temps réel et débloquez vos certificats de réussite.</p>
            </div>
        </div>

        <!-- Zone formulaire : connexion OU inscription (toggle JS sans rechargement) -->
        <div class="login-container" style="position:relative;">
            <button id="btn-darkmode" onclick="toggleDarkMode()" class="btn btn-sm" style="position:absolute; top:20px; right:20px; font-size:1.5rem; background:transparent; border:none; cursor:pointer; color:var(--text-primary); z-index:100;">🌙</button>
            <div class="login-form-wrapper">

                <!-- ============================================= -->
                <!-- SECTION CONNEXION (visible par défaut)        -->
                <!-- ============================================= -->
                <div id="sectionLogin">
                    <div class="text-center mb-5">
                        <div class="logo-icon mb-3 c-primary d-flex justify-content-center">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>
                        </div>
                        <h2 class="font-outfit c-primary mb-2">Bienvenue</h2>
                        <p class="text-muted text-sm">Veuillez vous identifier pour continuer.</p>
                    </div>
                    <form id="loginForm">
                        <div class="form-group mb-4">
                            <label for="login-email">Adresse Email</label>
                            <input type="email" id="login-email" name="email" required placeholder="nom@lms.local" class="input-modern">
                        </div>
                        <div class="form-group mb-5">
                            <label for="login-password">Mot de Passe</label>
                            <input type="password" id="login-password" name="mot_de_passe" required placeholder="••••••••" class="input-modern">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block btn-lg shadow-sm" style="padding: 14px; font-size: 1.1rem;">Connexion</button>
                        <div id="loginError" class="alert alert-danger mt-3 d-none"></div>
                    </form>

                    <!-- Lien de bascule vers l'inscription -->
                    <div class="text-center mt-4">
                        <p class="text-muted text-sm">Pas encore de compte ? 
                            <a href="#" id="showRegister" class="c-primary font-weight-600" style="text-decoration: none;">S'inscrire →</a>
                        </p>
                    </div>
                </div>

                <!-- ============================================= -->
                <!-- SECTION INSCRIPTION (cachée par défaut)       -->
                <!-- ============================================= -->
                <div id="sectionRegister" style="display: none;">
                    <div class="text-center mb-5">
                        <div class="logo-icon mb-3 c-primary d-flex justify-content-center">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><line x1="19" y1="8" x2="19" y2="14"></line><line x1="22" y1="11" x2="16" y2="11"></line></svg>
                        </div>
                        <h2 class="font-outfit c-primary mb-2">Créer un compte</h2>
                        <p class="text-muted text-sm">Remplissez le formulaire pour rejoindre la plateforme.</p>
                    </div>
                    <form id="registerForm">
                        <div class="form-group mb-3">
                            <label for="reg-nom">Nom complet</label>
                            <input type="text" id="reg-nom" name="nom" required placeholder="Prénom Nom" class="input-modern">
                        </div>
                        <div class="form-group mb-3">
                            <label for="reg-email">Adresse Email</label>
                            <input type="email" id="reg-email" name="email" required placeholder="nom@email.com" class="input-modern">
                        </div>
                        <div class="form-group mb-3">
                            <label for="reg-password">Mot de Passe</label>
                            <input type="password" id="reg-password" name="mot_de_passe" required placeholder="Minimum 6 caractères" class="input-modern">
                        </div>
                        <div class="form-group mb-4">
                            <label for="reg-role">Rôle</label>
                            <!-- La liste déroulante empêche les fautes de frappe et limite aux 3 rôles autorisés -->
                            <select id="reg-role" name="role" required class="input-modern">
                                <option value="">-- Choisissez votre rôle --</option>
                                <option value="etudiant">🎒 Étudiant</option>
                                <option value="enseignant">👨‍🏫 Enseignant</option>
                                <option value="promoteur">✨ Promoteur</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block btn-lg shadow-sm" style="padding: 14px; font-size: 1.1rem;">Créer mon compte</button>
                        <!-- Zone de message : succès vert ou erreur rouge -->
                        <div id="registerMessage" class="mt-3 d-none"></div>
                    </form>

                    <!-- Lien de bascule vers la connexion -->
                    <div class="text-center mt-4">
                        <p class="text-muted text-sm">Déjà inscrit ? 
                            <a href="#" id="showLogin" class="c-primary font-weight-600" style="text-decoration: none;">Se connecter →</a>
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <script src="js/app.js?v=<?= time() ?>"></script>
</body>
</html>
