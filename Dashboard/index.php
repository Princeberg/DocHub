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
require_once __DIR__ . '/stats.php';

$stats = getDashboardStats($db);
$recentDocs = getRecentDocuments($db, 10);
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
    
    <title>Tableau de bord — DocHub</title>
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
                    <h1>Tableau de bord</h1>
                    <p class="welcome-text">Bienvenue, 
                        <strong>
                            <?php echo htmlspecialchars("$currentUser"); ?>  
                        </strong></p>
                </div>
                
                <div class="header-actions">
                    
                    <button class="button button-dark" onclick="openAddDocument()">
    <svg viewBox="0 0 24 24" aria-hidden="true" width="18" height="18">
        <path d="M12 5v14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        <path d="M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
    </svg>
    Ajouter un document
</button>
                </div>
            </header>
            <section class="stats-grid">
                <article class="stat-card stat-documents">
                    <div class="stat-content">
                        <span class="stat-label">Total documents</span>
                        <span class="stat-value"><?php echo number_format($stats['total_docs']); ?></span>
                    </div>
                </article>

                <article class="stat-card stat-recent">
                    <div class="stat-content">
                        <span class="stat-label">Ajoutés (7 jours)</span>
                        <span class="stat-value"><?php echo number_format($stats['docs_7days']); ?></span>
                    </div>
                </article>
            </section>

            <section class="recent-docs">
    <div class="section-header">
        <h2>Documents récemment ajoutés</h2>
        <a href="document.php" class="view-all">
            Voir tout
            <svg viewBox="0 0 24 24" width="16" height="16">
                <path d="M5 12h13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                <path d="M13 6l6 6-6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
        </a>
    </div>
    
    <div class="docs-table-wrap">
        <table class="docs-table">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentDocs)): ?>
                    <tr>
                        <td colspan="4" class="empty-state">
                            <svg viewBox="0 0 24 24" width="32" height="32" class="empty-icon">
                                <rect x="4" y="3" width="16" height="18" rx="2" stroke="currentColor" stroke-width="1.5"/>
                                <path d="M8 8h8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                <path d="M8 12h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                            <span>Aucun document récemment ajouté</span>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentDocs as $doc): ?>
                        <tr>
                            <td class="doc-title">
                                <svg viewBox="0 0 24 24" width="18" height="18" class="doc-icon-svg">
                                    <rect x="4" y="3" width="16" height="18" rx="2" stroke="currentColor" stroke-width="1.5"/>
                                    <path d="M8 8h8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                    <path d="M8 12h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                    <path d="M8 16h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                </svg>
                                <?php echo htmlspecialchars($doc['titre']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($doc['type_name'] ?? 'Non défini'); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($doc['sdate'])); ?></td>
                            <td class="actions-cell">
                                <div class="action-buttons">
                                    <button class="action-btn view-btn" onclick="viewDocument(<?php echo $doc['id']; ?>)" title="Voir le document">
                                        Voir le document
                                    </button>
                                    <!-- <button class="action-btn download-btn" onclick="downloadDocument(<?php echo $doc['id']; ?>)" title="Télécharger le document">
                                        Télécharger
                                    </button> -->
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
        </main>
    </div>

<div class="modal-overlay" id="addDocModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Ajouter un document</h3>
            <button class="modal-close" onclick="closeAddDocument()">
                <svg viewBox="0 0 24 24" width="20" height="20">
                    <path d="M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    <path d="M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </button>
        </div>
        <form id="addDocForm" class="modal-form" enctype="multipart/form-data">
            <div class="form-group">
                <label for="docTitre">Titre du document</label>
                <input type="text" id="docTitre" placeholder="Ex: Rapport annuel 2025" required>
            </div>
            
            <div class="form-group">
                <label for="docType">Type de document</label>
                <select id="docType" required>
                    <option value="">Sélectionner un type</option>
                    <?php 
                    $types = getDocumentTypes($db);
                    foreach ($types as $type): 
                    ?>
                        <option value="<?php echo $type['id']; ?>">
                            <?php echo htmlspecialchars($type['name'] . ' - ' . $type['descr']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="docFile">Fichier</label>
                <div class="file-upload-wrapper">
                    <input type="file" id="docFile" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.gif,.txt,.ppt,.pptx" required>
                    <div class="file-upload-info">
                        <svg viewBox="0 0 24 24" width="20" height="20">
                            <path d="M13 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V9z" stroke="currentColor" stroke-width="1.5"/>
                            <path d="M13 2v7h7" stroke="currentColor" stroke-width="1.5"/>
                        </svg>
                        <span class="file-name">Aucun fichier sélectionné</span>
                        <span class="file-size"></span>
                    </div>
                </div>
            </div>
            
        
            <div class="form-actions">
                <button type="submit" class="action-btn download-btn" id="submitDocBtn">
                    <svg viewBox="0 0 24 24" width="18" height="18">
                        <path d="M5 12h13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <path d="M12 5v14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                    Ajouter le document
                </button>
            </div>
        </form>
    </div>
</div>

    <script src="../js/upload.js"></script>
    <script src="../js/redirect.js"></script>
</body>
</html>