<?php

require_once __DIR__ . '/../config/db.php';

// Pagination
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
if (!$page || $page < 1) $page = 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Recherche
$search = trim($_GET['search'] ?? '');
$typeId = filter_input(INPUT_GET, 'type_id', FILTER_VALIDATE_INT);
if (!$typeId || $typeId < 1) $typeId = 0;

// Variables
$documents = [];
$types = [];
$totalDocs = 0;
$totalPages = 0;
$errorMessage = '';

// Récupération des documents
try {
    // Construction de la condition WHERE
    $conditions = [];
    $params = [];
    $paramTypes = '';
    
    // Recherche par titre
    if ($search !== '') {
        $conditions[] = 'd.titre LIKE ?';
        $params[] = '%' . $search . '%';
        $paramTypes .= 's';
    }
    
    // Filtre par type
    if ($typeId > 0) {
        $conditions[] = 'd.tid = ?';
        $params[] = $typeId;
        $paramTypes .= 'i';
    }
    
    $where = !empty($conditions) ? ' WHERE ' . implode(' AND ', $conditions) : '';
    
    // Nombre total de documents
    $countQuery = "SELECT COUNT(*) AS total FROM doc d $where";
    $stmt = $db->prepare($countQuery);
    if (!$stmt) throw new Exception($db->error);
    if (!empty($params)) $stmt->bind_param($paramTypes, ...$params);
    if (!$stmt->execute()) throw new Exception($stmt->error);
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $totalDocs = (int)($row['total'] ?? 0);
    $stmt->close();
    
    // Pagination
    $totalPages = $totalDocs > 0 ? (int)ceil($totalDocs / $limit) : 0;
    if ($totalPages > 0 && $page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $limit;
    }
    
    // Récupération des documents
    $query = "SELECT d.id, d.tid, d.titre, d.url, d.sdate, t.name AS type_name, t.descr FROM doc d LEFT JOIN typ t ON d.tid = t.id $where ORDER BY d.sdate DESC LIMIT ? OFFSET ?";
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
    error_log('Erreur document.php: ' . $e->getMessage());
    $errorMessage = 'Impossible de récupérer les documents.';
    $documents = [];
    $totalDocs = 0;
    $totalPages = 0;
}

// Récupération des types
try {
    $typesQuery = "SELECT id, name, descr FROM typ ORDER BY name ASC";
    $typesResult = $db->query($typesQuery);
    if ($typesResult) $types = $typesResult->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    error_log('Erreur récupération types: ' . $e->getMessage());
    $types = [];
}

// Variables navbar
$currentUser = 'Jean Didier';
$currentPage = 'documents';

// Fonction URL pagination
function pageUrl(int $pageNumber, string $search = '', int $typeId = 0): string {
    $params = ['page' => $pageNumber];
    if ($search !== '') $params['search'] = $search;
    if ($typeId > 0) $params['type_id'] = $typeId;
    return '?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tous les documents</title>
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
            <header class="documents-header">
                <h1>Tous les documents</h1>
                <p>
                    <?php echo number_format($totalDocs); ?>
                    document<?php echo $totalDocs > 1 ? 's' : ''; ?>
                    <?php if ($search !== '' || $typeId > 0): ?>
                        <span>correspondant aux filtres</span>
                    <?php else: ?>
                        <span>au total</span>
                    <?php endif; ?>
                </p>
            </header>
            <!-- FILTRES -->
            <form method="GET" action="" class="filters-bar" id="filterForm">
                <div class="search-box">
                    <svg viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.5"/>
                        <path d="M16.5 16.5L21 21" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                    <input type="text" name="search" id="searchInput" placeholder="Rechercher un document..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                </div>
                <select name="type_id" class="filter-select" id="typeFilter">
                    <option value="">Tous les types</option>
                    <?php foreach ($types as $type): ?>
                        <option value="<?php echo (int)$type['id']; ?>" <?php echo ($typeId === (int)$type['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($type['name'], ENT_QUOTES, 'UTF-8'); ?>
                            <?php if (!empty($type['descr'])): ?>
                                - <?php echo htmlspecialchars($type['descr'], ENT_QUOTES, 'UTF-8'); ?>
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="button-outline" id="searchButton">
                    Rechercher
                </button>
            </form>
            <!-- MESSAGE ERREUR -->
            <?php if ($errorMessage !== ''): ?>
                <div class="empty-state">
                    <strong><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
            <?php endif; ?>
            <!-- TABLE -->
            <div class="docs-table-wrap">
                <table class="docs-table">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Date</th>
                            <th style="text-align:center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($documents)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <svg viewBox="0 0 24 24" width="48" height="48">
                                        <rect x="4" y="3" width="16" height="18" rx="2" stroke="currentColor" stroke-width="1.5"/>
                                        <path d="M8 8h8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                        <path d="M8 12h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                    </svg>
                                    <strong>Aucun document trouvé</strong>
                                    <span style="display:block;margin-top:4px;font-size:13px;">
                                        <?php if ($search !== '' || $typeId > 0): ?>
                                            Aucun document ne correspond à votre recherche.
                                        <?php else: ?>
                                            Commencez par ajouter un document.
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                            <tr class="document-row" data-title="<?php echo htmlspecialchars(strtolower($doc['titre']), ENT_QUOTES, 'UTF-8'); ?>" data-type-id="<?php echo (int)$doc['tid']; ?>">
                                <td data-label="Titre">
                                    <div class="doc-title">
                                        <svg viewBox="0 0 24 24" width="18" height="18">
                                            <rect x="4" y="3" width="16" height="18" rx="2" stroke="currentColor" stroke-width="1.5"/>
                                            <path d="M8 8h8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                            <path d="M8 12h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                            <path d="M8 16h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                        </svg>
                                        <?php echo htmlspecialchars($doc['titre'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </td>
                                <td data-label="Type">
                                    <span class="doc-type"><?php echo htmlspecialchars($doc['type_name'] ?? 'Non défini', ENT_QUOTES, 'UTF-8'); ?></span>
                                </td>
                                <td data-label="Description"><?php echo htmlspecialchars($doc['descr'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td data-label="Date"><?php echo !empty($doc['sdate']) ? date('d/m/Y H:i', strtotime($doc['sdate'])) : '-'; ?></td>
                                <td data-label="Actions" style="text-align:center;">
                                    <div class="action-buttons">
                                        <button type="button" class="action-btn view-btn" onclick="viewDocument(<?php echo (int)$doc['id']; ?>)" title="Voir le document">Voir le document</button>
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
                        <a href="<?php echo htmlspecialchars(pageUrl($page - 1, $search, $typeId), ENT_QUOTES, 'UTF-8'); ?>">←</a>
                    <?php else: ?>
                        <span class="disabled">←</span>
                    <?php endif; ?>
                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    ?>
                    <?php if ($startPage > 1): ?>
                        <a href="<?php echo htmlspecialchars(pageUrl(1, $search, $typeId), ENT_QUOTES, 'UTF-8'); ?>">1</a>
                        <?php if ($startPage > 2): ?>
                            <span class="disabled">…</span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="<?php echo htmlspecialchars(pageUrl($i, $search, $typeId), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($endPage < $totalPages): ?>
                        <?php if ($endPage < $totalPages - 1): ?>
                            <span class="disabled">…</span>
                        <?php endif; ?>
                        <a href="<?php echo htmlspecialchars(pageUrl($totalPages, $search, $typeId), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $totalPages; ?></a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="<?php echo htmlspecialchars(pageUrl($page + 1, $search, $typeId), ENT_QUOTES, 'UTF-8'); ?>">→</a>
                    <?php else: ?>
                        <span class="disabled">→</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>
<script src="../js/filters.js"></script>
<script src="../js/search.js"></script>
<script src="../js/redirect.js"></script>
</body>
</html>