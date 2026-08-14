<?php

require_once __DIR__ . '/../config/db.php';

// Paramètres de pagination
$anneeId = filter_input(INPUT_GET, 'annee_id', FILTER_VALIDATE_INT) ?: (filter_input(INPUT_GET, 'annee', FILTER_VALIDATE_INT) ?: 0);
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
if ($page < 1) $page = 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Variables
$documents = [];
$totalDocs = 0;
$totalPages = 0;
$errorMessage = '';
$anneeName = 'Documents';

if ($anneeId > 0) {
    $stmtAnnee = $db->prepare("SELECT name FROM annee WHERE id = ?");
    if ($stmtAnnee) {
        $stmtAnnee->bind_param("i", $anneeId);
        $stmtAnnee->execute();
        $resAnnee = $stmtAnnee->get_result();
        if ($rowAnnee = $resAnnee->fetch_assoc()) {
            $anneeName = 'Année ' . $rowAnnee['name'];
        }
        $stmtAnnee->close();
    }
}

// Récupération des documents
try {
    $conditions = [];
    $params = [];
    $paramTypes = '';

    // Filtrage par année uniquement
    if ($anneeId > 0) {
        $conditions[] = 'd.annee_id = ?';
        $params[] = $anneeId;
        $paramTypes .= 'i';
    }

    $where = !empty($conditions) ? ' WHERE ' . implode(' AND ', $conditions) : '';

    // Décompte total des documents
    $countQuery = "SELECT COUNT(*) AS total FROM doc d $where";
    $stmt = $db->prepare($countQuery);
    if (!$stmt) throw new Exception($db->error);
    if (!empty($params)) $stmt->bind_param($paramTypes, ...$params);
    if (!$stmt->execute()) throw new Exception($stmt->error);
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $totalDocs = (int)($row['total'] ?? 0);
    $stmt->close();

    // Configuration de la pagination
    $totalPages = $totalDocs > 0 ? (int)ceil($totalDocs / $limit) : 0;
    if ($totalPages > 0 && $page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $limit;
    }

    // Requête de récupération des documents
    $query = "SELECT d.id, d.annee_id, d.titre, d.url, d.sdate
              FROM doc d
              $where 
              ORDER BY d.sdate DESC LIMIT ? OFFSET ?";
    $stmt = $db->prepare($query);
    if (!$stmt) throw new Exception($db->error);

    $queryParams = $params;
    $queryTypes = $paramTypes . 'ii';
    $queryParams[] = $limit;
    $queryParams[] = $offset;

    $stmt->bind_param($queryTypes, ...$queryParams);
    if (!$stmt->execute()) throw new Exception($stmt->error);
    $result = $stmt->get_result();
    $documents = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

} catch (Exception $e) {
    error_log('Erreur doc.php: ' . $e->getMessage());
    $errorMessage = 'Impossible de récupérer les documents.';
}

$currentUser = 'Jean Didier';
$currentPage = 'documents';

function pageUrl(int $pageNumber, int $anneeId = 0): string {
    $params = ['page' => $pageNumber];
    if ($anneeId > 0) $params['annee_id'] = $anneeId;
    return '?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($anneeName, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../styles/global.css">
    <link rel="stylesheet" href="../styles/dashboard.css">
    <link rel="stylesheet" href="../styles/document.css">
    <link rel="icon" type="image/png" href="../images/favicon.png">
</head>
<body>
<div class="dashboard-shell">
    <?php include_once __DIR__ . '/navbar.php'; ?>
    <main class="dashboard-main">
        <div class="page-content">
            <!-- HEADER -->
            <header class="dashboard-header">
                <div>
                    <h1><?php echo htmlspecialchars($anneeName, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p style="margin-top:4px; font-size:14px; color: white;">
                        <?php echo number_format($totalDocs); ?>
                        document<?php echo $totalDocs > 1 ? 's' : ''; ?>
                        enregistré<?php echo $totalDocs > 1 ? 's' : ''; ?>
                    </p>
                </div>

                <div class="header-actions">
                    <button type="button" class="btn-create-dossier" id="openModalBtn">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Ajouter un document
                    </button>
                </div>
            </header>

            <!-- MESSAGE ERREUR -->
            <?php if ($errorMessage !== ''): ?>
                <div class="empty-state">
                    <strong><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
            <?php endif; ?>


            <?php include __DIR__ . '/search.php'; ?>

            <!-- TABLE DES DOCUMENTS -->
            <div class="docs-table-wrap">
                <table class="docs-table">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Date</th>
                            <th style="text-align:center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($documents)): ?>
                        <tr>
                            <td colspan="3">
                                <div class="empty-state">
                                    <svg viewBox="0 0 24 24" width="48" height="48" fill="none">
                                        <rect x="4" y="3" width="16" height="18" rx="2" stroke-width="1.5"/>
                                        <path d="M8 8h8" stroke-width="1.5" stroke-linecap="round"/>
                                        <path d="M8 12h6" stroke-width="1.5" stroke-linecap="round"/>
                                    </svg>
                                    <strong>Aucun document trouvé</strong>
                                    <span style="display:block;margin-top:4px;font-size:13px;">
                                        Commencez par ajouter un document pour cette année.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                            <tr class="document-row">
                                <td data-label="Titre">
                                    <div class="doc-title">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none">
                                            <rect x="4" y="3" width="16" height="18" rx="2" stroke-width="1.5"/>
                                            <path d="M8 8h8" stroke-width="1.5" stroke-linecap="round"/>
                                            <path d="M8 12h6" stroke-width="1.5" stroke-linecap="round"/>
                                            <path d="M8 16h4" stroke-width="1.5" stroke-linecap="round"/>
                                        </svg>
                                        <?php echo htmlspecialchars($doc['titre'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </td>
                                <td data-label="Date"><?php echo !empty($doc['sdate']) ? date('d/m/Y', strtotime($doc['sdate'])) : '-'; ?></td>
                                <td data-label="Actions" style="text-align:center;">
                                    <div class="action-buttons">
                                        <a href="../api/view.php?id=<?php echo (int)$doc['id']; ?>" target="_blank" class="action-btn view-btn" title="Voir le document">
                                            Voir le document
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?php echo htmlspecialchars(pageUrl($page - 1, $anneeId), ENT_QUOTES, 'UTF-8'); ?>">←</a>
                    <?php else: ?>
                        <span class="disabled">←</span>
                    <?php endif; ?>

                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    ?>

                    <?php if ($startPage > 1): ?>
                        <a href="<?php echo htmlspecialchars(pageUrl(1, $anneeId), ENT_QUOTES, 'UTF-8'); ?>">1</a>
                        <?php if ($startPage > 2): ?>
                            <span class="disabled">…</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="<?php echo htmlspecialchars(pageUrl($i, $anneeId), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($endPage < $totalPages): ?>
                        <?php if ($endPage < $totalPages - 1): ?>
                            <span class="disabled">…</span>
                        <?php endif; ?>
                        <a href="<?php echo htmlspecialchars(pageUrl($totalPages, $anneeId), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $totalPages; ?></a>
                    <?php endif; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?php echo htmlspecialchars(pageUrl($page + 1, $anneeId), ENT_QUOTES, 'UTF-8'); ?>">→</a>
                    <?php else: ?>
                        <span class="disabled">→</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- MODAL AJOUT DOCUMENT -->
<div class="modal-overlay" id="addDocModal">
    <div class="modal-card">
        <div class="modal-header">
            <h2>Ajouter un document</h2>
            <button type="button" class="modal-close" id="closeModalBtn">&times;</button>
        </div>
        
    
        <form id="addDocForm" enctype="multipart/form-data">
            <div class="modal-body">
                <input type="hidden" id="docAnnee" name="annee_id" value="<?php echo $anneeId; ?>">
                
                <div class="form-group">
                    <label for="docTitre">Titre du document</label>
                    <input type="text" id="docTitre" name="titre" required placeholder="Ex: Rapport d'activité" class="form-input" autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="docFile">Fichier document</label>
                    <input type="file" id="docFile" name="file" required class="form-input">
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" id="cancelModalBtn">Annuler</button>
                <!-- Ajout de id="submitDocBtn" -->
                <button type="submit" class="btn-primary" id="submitDocBtn">Ajouter</button>
            </div>
        </form>
    </div>
</div>

<script src="../js/redirect.js"></script>
<script src="../js/upload.js"></script>
<script>
    const modal = document.getElementById('addDocModal');
    const openBtn = document.getElementById('openModalBtn');
    const closeBtn = document.getElementById('closeModalBtn');
    const cancelBtn = document.getElementById('cancelModalBtn');
    const docInput = document.getElementById('docTitre');

    function openModal() {
        modal.classList.add('active');
        setTimeout(() => docInput.focus(), 100);
    }

    function closeModal() {
        modal.classList.remove('active');
    }

    if (openBtn) openBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
</script>
</body>
</html>