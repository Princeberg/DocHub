<?php

// // Démarrer la session
// if (session_status() === PHP_SESSION_NONE) {
//     session_start();
// }

// // Vérifier si l'utilisateur est connecté
// if (!isset($_SESSION['user_id'])) {
//     header('Location: ../login.html');
//     exit;
// }

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/Stats.php';

$stats = getDashboardStats($db);
$currentUser = 'Jean Didier'; 
// $currentUser = $_SESSION['user_name'] ?? 'Utilisateur';
// $isAdmin = ($_SESSION['user_role'] ?? 'user') === 'admin';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Tableau de bord DocumentHub - Gestion documentaire sécurisée">
    <link rel="icon" type="image/png" href="../images/favicon.png">
    <link rel="shortcut icon" type="image/png" href="../images/favicon.png">
    
    <title>Ministère des Hydrocarbures</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../styles/global.css">
    <link rel="stylesheet" href="../styles/dashboard.css">
</head>
<body>

    <div class="dashboard-shell">
        <?php include_once __DIR__ . '/navbar.php'; ?>
        <main class="dashboard-main">

            <header class="dashboard-header">
                <div>
                    <h1>Tableau de bord Employé</h1>
                    <p class="welcome-text"> Nom & Prénoms:  
                        <strong>
                            <?php echo htmlspecialchars("$currentUser"); ?>  
                        </strong>
                    </p>
                </div>
                
                <div class="header-actions">
                
                </div>
            </header>

             <?php include __DIR__ . '/search.php'; ?>

            <section class="stats-grid">
                <article class="stat-card stat-dossiers">
                    <div class="stat-content">
                        <span class="stat-label">Total Dossiers</span>
                        <span class="stat-value"><?php echo number_format($stats['total_dossier'] ?? 0); ?></span>
                    </div>
                </article>

                <article class="stat-card stat-documents">
                    <div class="stat-content">
                        <span class="stat-label">Total documents</span>
                        <span class="stat-value"><?php echo number_format($stats['total_docs'] ?? 0); ?></span>
                    </div>
                </article>

                <article class="stat-card stat-societes">
                    <div class="stat-content">
                        <span class="stat-label">Total Sociétés</span>
                        <span class="stat-value"><?php echo number_format($stats['total_societe'] ?? 0); ?></span>
                    </div>
                </article>
            </section>

            <section class="folders-section">
                <div class="folders-container">
                    
                    <?php
                    $folderTypes = getFolderTypes($db);
                    foreach ($folderTypes as $folder) : 
                    ?>
                    
                        <a href="dossier.php?type=<?php echo $folder['id']; ?>" class="folder-card">
                            <div class="folder-icon">
                                <svg viewBox="0 0 24 24" width="44" height="44" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                </svg>
                            </div>
                            <span class="folder-title"><?php echo htmlspecialchars($folder['name']); ?></span>
                        </a>

                    <?php endforeach; ?>

                </div>
            </section>

        </main>
    </div>
</body>
</html>