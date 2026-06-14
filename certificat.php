<?php
// certificat.php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    die("Accès refusé. Vous devez être connecté en tant qu'étudiant.");
}

$module_id = $_GET['module_id'] ?? '';
$etudiant_id = $_SESSION['user_id'];

if (empty($module_id)) {
    die("ID du module manquant.");
}

try {
    $stmt = $pdo->prepare("
        SELECT c.code_certificat, c.date_obtention, m.titre AS module_titre, u.nom AS etudiant_nom
        FROM certificates c
        JOIN modules m ON c.module_id = m.id
        JOIN users u ON c.etudiant_id = u.id
        WHERE c.module_id = ? AND c.etudiant_id = ?
    ");
    $stmt->execute([$module_id, $etudiant_id]);
    $certificat = $stmt->fetch();

    if (!$certificat) {
        die("Certificat introuvable. Avez-vous terminé tous les cours de ce module ?");
    }

} catch (Exception $e) {
    die("Erreur : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificat de Réussite</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { background-color: #f1f5f9; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; font-family: 'Inter', sans-serif; }
        .cert-container { text-align: center; max-width: 900px; width: 100%; padding: 20px;}
        .certificat-box { background: white; padding: 60px; border: 15px solid #1e3a8a; border-radius: 4px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); position: relative; margin-bottom: 30px;}
        .certificat-box::after { content: ''; position: absolute; top: 5px; left: 5px; right: 5px; bottom: 5px; border: 2px solid #d1d5db; pointer-events: none; }
        .cert-title { font-family: 'Playfair Display', serif; color: #1e3a8a; font-size: 3.5rem; margin-bottom: 10px; }
        .cert-subtitle { font-size: 1.2rem; color: #64748b; margin-bottom: 40px; letter-spacing: 2px; text-transform: uppercase; }
        .cert-name { font-family: 'Playfair Display', serif; font-size: 3rem; color: #0f172a; border-bottom: 2px solid #e2e8f0; display: inline-block; padding-bottom: 15px; margin-bottom: 40px; min-width: 60%; }
        .cert-reason { font-size: 1.1rem; color: #64748b; margin-bottom: 20px; }
        .cert-module { font-size: 2rem; color: #2563eb; margin-bottom: 60px; font-weight: 600; }
        .cert-footer { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 40px; border-top: 1px solid #f1f5f9; padding-top: 30px;}
        .cert-footer-col { text-align: left; }
        .cert-footer-col.right { text-align: right; }
        .cert-label { margin: 0; color: #94a3b8; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px;}
        .cert-value { margin: 5px 0 0; font-weight: bold; color: #334155; font-size: 1.2rem;}
        @media print {
            body { background-color: white; }
            .no-print { display: none !important; }
            .certificat-box { box-shadow: none !important; border: 10px solid #1e3a8a !important; }
        }
    </style>
</head>
<body>
    <div class="cert-container">
        <div class="certificat-box">
            <h1 class="cert-title">Certificat de Réussite</h1>
            <p class="cert-subtitle">Décerné avec fierté à</p>
            
            <h2 class="cert-name"><?= htmlspecialchars($certificat['etudiant_nom']) ?></h2>

            <p class="cert-reason">Pour avoir complété et validé toutes les évaluations du module :</p>
            <h3 class="cert-module">"<?= htmlspecialchars($certificat['module_titre']) ?>"</h3>

            <div class="cert-footer">
                <div class="cert-footer-col">
                    <p class="cert-label">Date d'obtention</p>
                    <p class="cert-value"><?= date('d/m/Y', strtotime($certificat['date_obtention'])) ?></p>
                </div>
                <div class="cert-footer-col">
                    <div style="width: 80px; height: 80px; border: 2px solid #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto;  background: #f8fafc;">
                        <span style="font-size: 2rem;">🏅</span>
                    </div>
                </div>
                <div class="cert-footer-col right">
                    <p class="cert-label">Code de vérification</p>
                    <p class="cert-value" style="font-family: monospace; font-size: 1.1rem;"><?= htmlspecialchars($certificat['code_certificat']) ?></p>
                </div>
            </div>
        </div>

        <div class="no-print">
            <button onclick="window.print()" class="btn btn-primary" style="font-size: 1.1rem; padding: 12px 30px;">Imprimer le Certificat</button>
            <a href="dashboard.php" class="btn btn-outline" style="margin-left: 10px; font-size: 1.1rem; padding: 12px 30px;">Retour au Tableau de bord</a>
        </div>
    </div>
</body>
</html>
