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
$search    = trim($_GET['search'] ?? '');
$societeId = isset($_GET['societe_id']) ? (int)$_GET['societe_id'] : (isset($_GET['societe']) ? (int)$_GET['societe'] : 0);

require_once __DIR__ . '/../config/db.php';

$currentUser = 'Jean Didier'; 
// $currentUser = $_SESSION['user_name'] ?? 'Utilisateur';

// Récupérer le nom de la société parente pour l'en-tête
$societeName = 'Années';
if ($societeId > 0) {
    $stmtSoc = $db->prepare("SELECT name FROM societe WHERE id = ?");
    if ($stmtSoc) {
        $stmtSoc->bind_param("i", $societeId);
        $stmtSoc->execute();
        $resSoc = $stmtSoc->get_result();
        if ($rowSoc = $resSoc->fetch_assoc()) {
            $societeName = $rowSoc['name'];
        }
        $stmtSoc->close();
    }
}

$annees = [];
try {
    if ($search !== '') {
        $stmt = $db->prepare("SELECT id, societe_id, name FROM annee WHERE societe_id = ? AND name LIKE ? ORDER BY name DESC");
        $searchTerm = '%' . $search . '%';
        $stmt->bind_param("is", $societeId, $searchTerm);
    } else {
        $stmt = $db->prepare("SELECT id, societe_id, name FROM annee WHERE societe_id = ? ORDER BY name DESC");
        $stmt->bind_param("i", $societeId);
    }

    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $annees[] = $row;
        }
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Erreur récupération années: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Tableau de bord DocumentHub - Années">
    <link rel="icon" type="image/png" href="../images/favicon.png">
    <link rel="shortcut icon" type="image/png" href="../images/favicon.png">
    
    <title><?php echo htmlspecialchars($societeName, ENT_QUOTES, 'UTF-8'); ?></title>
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
                    <h1><?php echo htmlspecialchars($societeName, ENT_QUOTES, 'UTF-8'); ?></h1>
                </div>
                
                <div class="header-actions">
                    <button type="button" class="btn-create-dossier" id="openModalBtn">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Ajouter une année
                    </button>
                </div>
            </header>

        
        <?php include __DIR__ . '/search.php'; ?>

            <section class="folders-section">
                <?php if (!empty($annees)) : ?>
                    <div class="folders-container">
                        <?php foreach ($annees as $annee) : ?>
                            <a href="doc.php?annee_id=<?php echo $annee['id']; ?>" class="folder-card">
                                <div class="folder-icon">
                                    <svg viewBox="0 0 24 24" width="44" height="44" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                    </svg>
                                </div>
                                <span class="folder-title"><?php echo htmlspecialchars($annee['name'], ENT_QUOTES, 'UTF-8'); ?></span>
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
                        <h2 class="empty-state-title">Aucune année.</h2>
                    </div>
                <?php endif; ?>
            </section>

        </main>
    </div>

    <!-- Modal d'ajout d'année -->
    <div class="modal-overlay" id="addAnneeModal">
        <div class="modal-card">
            <div class="modal-header">
                <h2>Ajouter une année</h2>
                <button type="button" class="modal-close" id="closeModalBtn">&times;</button>
            </div>
            <form action="create.php" method="POST">
                <div class="modal-body">
                    <!-- Définition explicite de l'entité à créer pour create.php -->
                    <input type="hidden" name="entity" value="annee">
                    <input type="hidden" name="societe_id" value="<?php echo $societeId; ?>">
                    
                    <div class="form-group">
                        <label for="anneeName">Année</label>
                        <input type="text" id="anneeName" name="name" required placeholder="Ex: 2026" class="form-input" autocomplete="off">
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
    // Gestion d'ouverture/fermeture du modal
    const modal = document.getElementById('addAnneeModal');
    const openBtn = document.getElementById('openModalBtn');
    const closeBtn = document.getElementById('closeModalBtn');
    const cancelBtn = document.getElementById('cancelModalBtn');
    const anneeInput = document.getElementById('anneeName');

    function openModal() {
        modal.classList.add('active');
        setTimeout(() => anneeInput.focus(), 100);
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