<?php
if (!isset($db)) {
    $dbConfig = __DIR__ . '/../config/db.php';
    if (file_exists($dbConfig)) {
        require_once $dbConfig;
    }
}

// 2. Traitement du terme de recherche
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
$results = [
    'societes'      => [],
    'dossiers'      => [],
    'sous_dossiers' => [],
    'documents'     => []
];
$hasSearch = !empty($searchTerm);
$totalCount = 0;

if ($hasSearch && isset($db) && $db instanceof mysqli) {
    $likeSearch = '%' . $searchTerm . '%';

    // Recherche dans les Sociétés
    $stmt = $db->prepare("SELECT id, name FROM societe WHERE name LIKE ? ORDER BY name ASC LIMIT 20");
    if ($stmt) {
        $stmt->bind_param("s", $likeSearch);
        $stmt->execute();
        $results['societes'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }

    // Recherche dans les Dossiers
    $stmt = $db->prepare("SELECT id, name FROM dossiers WHERE name LIKE ? ORDER BY name ASC LIMIT 20");
    if ($stmt) {
        $stmt->bind_param("s", $likeSearch);
        $stmt->execute();
        $results['dossiers'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }

    // Recherche dans les Sous-dossiers
    $stmt = $db->prepare("SELECT id, name FROM sousdossiers WHERE name LIKE ? ORDER BY name ASC LIMIT 20");
    if ($stmt) {
        $stmt->bind_param("s", $likeSearch);
        $stmt->execute();
        $results['sous_dossiers'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }

    // Recherche dans les Documents
    $stmt = $db->prepare("SELECT id, titre, url FROM doc WHERE titre LIKE ? ORDER BY titre ASC LIMIT 20");
    if ($stmt) {
        $stmt->bind_param("s", $likeSearch);
        $stmt->execute();
        $results['documents'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }

    $totalCount = count($results['societes']) + count($results['dossiers']) + count($results['sous_dossiers']) + count($results['documents']);
}
?>

<!-- 4. Formulaire de Recherche (Sans aucun filtre supplémentaire) -->
<form method="GET" action="" class="filters-bar" id="filterForm">
    <div class="search-box">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none">
            <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.5"/>
            <path d="M16.5 16.5L21 21" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
        <input type="text" 
               name="search" 
               id="searchInput" 
               placeholder="Rechercher une société, un dossier, sous-dossier ou document..." 
               value="<?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?>" 
               autocomplete="off">
    </div>
</form>

<!-- 5. Affichage dynamique des résultats -->
<?php if ($hasSearch): ?>
    <div class="search-results-wrapper" style="margin-top: 25px;">
        <h3 style="margin-bottom: 15px; font-size: 1.1rem; color: white">
            Résultats pour : "<em><?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?></em>" 
            <span style="font-size: 0.9rem; color: white">(<?php echo $totalCount; ?> trouvé<?php echo $totalCount > 1 ? 's' : ''; ?>)</span>
        </h3>

        <?php if ($totalCount === 0): ?>
            <p style="padding: 12px 16px; color:white; border-radius: 6px;">
                Aucun résultat ne correspond à votre recherche.
            </p>
        <?php else: ?>

            <!-- Sociétés -->
            <?php if (!empty($results['societes'])): ?>
                <div class="search-category" style="margin-bottom: 20px;">
                    <h4 style="margin-bottom: 8px; color:white"> Sociétés (<?php echo count($results['societes']); ?>)</h4>
                    <ul style="list-style: none; padding: 0; margin: 0; background: #fff; border-radius: 6px; border: 1px solid #e9ecef;">
                        <?php foreach ($results['societes'] as $item): ?>
                            <li style="padding: 10px 15px; border-bottom: 1px solid #e9ecef;">
                                <a href="societe.php?id=<?php echo (int)$item['id']; ?>" style="text-decoration: none; color: #212529; font-weight: 500;">
                                    <?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Dossiers -->
            <?php if (!empty($results['dossiers'])): ?>
                <div class="search-category" style="margin-bottom: 20px;">
                    <h4 style="margin-bottom: 8px; color: #495057;"> Dossiers (<?php echo count($results['dossiers']); ?>)</h4>
                    <ul style="list-style: none; padding: 0; margin: 0; background: #fff; border-radius: 6px; border: 1px solid #e9ecef;">
                        <?php foreach ($results['dossiers'] as $item): ?>
                            <li style="padding: 10px 15px; border-bottom: 1px solid #e9ecef;">
                                <a href="dossier.php?id=<?php echo (int)$item['id']; ?>" style="text-decoration: none; color: #212529; font-weight: 500;">
                                    <?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Sous-dossiers -->
            <?php if (!empty($results['sous_dossiers'])): ?>
                <div class="search-category" style="margin-bottom: 20px;">
                    <h4 style="margin-bottom: 8px; color:white"> Sous-dossiers (<?php echo count($results['sous_dossiers']); ?>)</h4>
                    <ul style="list-style: none; padding: 0; margin: 0; background: #fff; border-radius: 6px; border: 1px solid #e9ecef;">
                        <?php foreach ($results['sous_dossiers'] as $item): ?>
                            <li style="padding: 10px 15px; border-bottom: 1px solid #e9ecef;">
                                <a href="sous_dossier.php?id=<?php echo (int)$item['id']; ?>" style="text-decoration: none; color: #212529; font-weight: 500;">
                                    <?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Documents -->
            <?php if (!empty($results['documents'])): ?>
                <div class="search-category" style="margin-bottom: 20px;">
                    <h4 style="margin-bottom: 8px; color: white"> Documents </h4>
                    <ul style="list-style: none; padding: 0; margin: 0; background: #fff; border-radius: 6px; border: 1px solid #e9ecef;">
                        <?php foreach ($results['documents'] as $item): ?>
                            <li style="padding: 10px 15px; border-bottom: 1px solid #e9ecef; display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-weight: 500; color: var(--green)">
                                    <?php echo htmlspecialchars($item['titre'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <a href="../api/view.php?id=<?php echo (int)$item['id']; ?>" target="_blank" class="action-btn view-btn" style="text-decoration: none; font-size: 0.85rem; padding: 5px 10px; background-color: var(--green); color: #212529   ; border-radius: 6px;">
                                    Voir le document
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>
<?php endif; ?>