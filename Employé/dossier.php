<?php
// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté (à décommenter en production)
// if (!isset($_SESSION['user_id'])) {
//     header('Location: ../login.html');
//     exit;
// }

// Récupération des paramètres
$search = trim($_GET['search'] ?? '');
$typeId = isset($_GET['type_id']) ? (int)$_GET['type_id'] : (isset($_GET['type']) ? (int)$_GET['type'] : 0);

require_once __DIR__ . '/../config/db.php';

$currentUser = 'Jean Didier'; 
// $currentUser = $_SESSION['user_name'] ?? 'Utilisateur';

// Récupérer le nom du type sélectionné pour l'en-tête
$typeName = 'Dossiers';
if ($typeId > 0) {
    $stmtType = $db->prepare("SELECT name FROM types WHERE id = ?");
    if ($stmtType) {
        $stmtType->bind_param("i", $typeId);
        $stmtType->execute();
        $resType = $stmtType->get_result();
        if ($rowType = $resType->fetch_assoc()) {
            $typeName = $rowType['name'];
        }
        $stmtType->close();
    }
}

$dossiers = [];
try {
    if ($search !== '') {
        $stmt = $db->prepare("SELECT id, type_id, name FROM dossiers WHERE type_id = ? AND name LIKE ? ORDER BY name ASC");
        $searchTerm = '%' . $search . '%';
        $stmt->bind_param("is", $typeId, $searchTerm);
    } else {
        $stmt = $db->prepare("SELECT id, type_id, name FROM dossiers WHERE type_id = ? ORDER BY name ASC");
        $stmt->bind_param("i", $typeId);
    }

    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $dossiers[] = $row;
        }
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Erreur récupération dossiers: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Tableau de bord DocumentHub - Dossiers">
    <link rel="icon" type="image/png" href="../images/favicon.png">
    <link rel="shortcut icon" type="image/png" href="../images/favicon.png">
    
    <title><?php echo htmlspecialchars($typeName, ENT_QUOTES, 'UTF-8'); ?></title>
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
                    <h1><?php echo htmlspecialchars($typeName, ENT_QUOTES, 'UTF-8'); ?></h1>
                </div>
                
                <div class="header-actions">
                    <button type="button" class="btn-create-dossier" id="openModalBtn">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Ajouter un dossier
                    </button>
                </div>
            </header>

            <?php include __DIR__ . '/search.php'; ?>

            <section class="folders-section">
                <?php if (!empty($dossiers)) : ?>
                    <div class="folders-container">
                        <?php foreach ($dossiers as $dossier) : ?>
                            <a href="sousdossier.php?dossier_id=<?php echo $dossier['id']; ?>" class="folder-card">
                                <div class="folder-icon">
                                    <svg viewBox="0 0 24 24" width="44" height="44" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                    </svg>
                                </div>
                                <span class="folder-title"><?php echo htmlspecialchars($dossier['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <div class="empty-state-card">
                        <div class="empty-state-icon">
                            <svg viewBox="0 0 24 24" width="200" height="200" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                <line x1="9" y1="13" x2="15" y2="13"/>
                            </svg>
                        </div>
                        <h2 class="empty-state-title">Aucun dossier.</h2>
                    </div>
                <?php endif; ?>
            </section>

        </main>
    </div>

    <!-- Modal de création de dossier -->
    <div class="modal-overlay" id="createFolderModal">
        <div class="modal-card">
            <div class="modal-header">
                <h2>Ajouter un nouveau dossier</h2>
                <button type="button" class="modal-close" id="closeModalBtn">&times;</button>
            </div>
            <form action="create.php" method="POST">
                <div class="modal-body">
                    <!-- Clés nécessaires transmises à create.php -->
                    <input type="hidden" name="entity" value="dossier">
                    <input type="hidden" name="type_id" value="<?php echo $typeId; ?>">
                    
                    <div class="form-group">
                        <label for="folderName">Nom du dossier</label>
                        <input type="text" id="folderName" name="name" required placeholder="Entrez le nom du dossier..." class="form-input" autocomplete="off">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" id="cancelModalBtn">Annuler</button>
                    <button type="submit" class="btn-primary">Ajouter</button>
                </div>
            </form>
        </div>
    </div>

<script>
    const modal = document.getElementById('createFolderModal');
    const openBtn = document.getElementById('openModalBtn');
    const closeBtn = document.getElementById('closeModalBtn');
    const cancelBtn = document.getElementById('cancelModalBtn');
    const folderInput = document.getElementById('folderName');

    function openModal() {
        modal.classList.add('active');
        setTimeout(() => folderInput.focus(), 100);
    }

    function closeModal() {
        modal.classList.remove('active');
    }

    openBtn.addEventListener('click', openModal);
    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);
</script>
</body>
</html>