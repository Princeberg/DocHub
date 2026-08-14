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
$sdId   = isset($_GET['sd_id']) ? (int)$_GET['sd_id'] : (isset($_GET['sousdossier_id']) ? (int)$_GET['sousdossier_id'] : (isset($_GET['sd']) ? (int)$_GET['sd'] : 0));

require_once __DIR__ . '/../config/db.php';

$currentUser = 'Jean Didier'; 
// $currentUser = $_SESSION['user_name'] ?? 'Utilisateur';

// Récupérer le nom du sous-dossier parent pour l'en-tête
$sdName = 'Sociétés';
if ($sdId > 0) {
    $stmtSd = $db->prepare("SELECT name FROM sousdossiers WHERE id = ?");
    if ($stmtSd) {
        $stmtSd->bind_param("i", $sdId);
        $stmtSd->execute();
        $resSd = $stmtSd->get_result();
        if ($rowSd = $resSd->fetch_assoc()) {
            $sdName = $rowSd['name'];
        }
        $stmtSd->close();
    }
}

$societes = [];
try {
    if ($search !== '') {
        $stmt = $db->prepare("SELECT id, sd_id, name FROM societe WHERE sd_id = ? AND name LIKE ? ORDER BY name ASC");
        $searchTerm = '%' . $search . '%';
        $stmt->bind_param("is", $sdId, $searchTerm);
    } else {
        $stmt = $db->prepare("SELECT id, sd_id, name FROM societe WHERE sd_id = ? ORDER BY name ASC");
        $stmt->bind_param("i", $sdId);
    }

    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $societes[] = $row;
        }
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Erreur récupération sociétés: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Tableau de bord DocumentHub - Sociétés">
    <link rel="icon" type="image/png" href="../images/favicon.png">
    <link rel="shortcut icon" type="image/png" href="../images/favicon.png">
    
    <title><?php echo htmlspecialchars($sdName, ENT_QUOTES, 'UTF-8'); ?></title>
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
                    <h1><?php echo htmlspecialchars($sdName, ENT_QUOTES, 'UTF-8'); ?></h1>
                </div>
                
                <div class="header-actions">
                    <button type="button" class="btn-create-dossier" id="openModalBtn">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Ajouter une société
                    </button>
                </div>
            </header>

            <?php include __DIR__ . '/search.php'; ?>

            <section class="folders-section">
                <?php if (!empty($societes)) : ?>
                    <div class="folders-container">
                        <?php foreach ($societes as $societe) : ?>
                            <a href="annee.php?societe_id=<?php echo $societe['id']; ?>" class="folder-card">
                                <div class="folder-icon">
                                    <svg viewBox="0 0 24 24" width="44" height="44" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                    </svg>
                                </div>
                                <span class="folder-title"><?php echo htmlspecialchars($societe['name'], ENT_QUOTES, 'UTF-8'); ?></span>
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
                        <h2 class="empty-state-title">Aucune société.</h2>
                    </div>
                <?php endif; ?>
            </section>

        </main>
    </div>

    <!-- Modal de création de société -->
    <div class="modal-overlay" id="createSocieteModal">
        <div class="modal-card">
            <div class="modal-header">
                <h2>Ajouter une nouvelle société</h2>
                <button type="button" class="modal-close" id="closeModalBtn">&times;</button>
            </div>
            <form action="create.php" method="POST">
                <div class="modal-body">
                    <!-- Clés transmises à create.php -->
                    <input type="hidden" name="entity" value="societe">
                    <input type="hidden" name="sd_id" value="<?php echo $sdId; ?>">
                    
                    <div class="form-group">
                        <label for="societeName">Nom de la société</label>
                        <input type="text" id="societeName" name="name" required placeholder="Entrez le nom de la société..." class="form-input" autocomplete="off">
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
    const modal = document.getElementById('createSocieteModal');
    const openBtn = document.getElementById('openModalBtn');
    const closeBtn = document.getElementById('closeModalBtn');
    const cancelBtn = document.getElementById('cancelModalBtn');
    const societeInput = document.getElementById('societeName');

    function openModal() {
        modal.classList.add('active');
        setTimeout(() => societeInput.focus(), 100);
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