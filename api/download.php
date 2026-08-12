<?php
// api/download.php
// Télécharger un document

// Démarrer la session (décommentez si nécessaire)
// if (session_status() === PHP_SESSION_NONE) {
//     session_start();
// }

// // Vérifier si l'utilisateur est connecté
// if (!isset($_SESSION['user_id'])) {
//     header('Location: ../login.html');
//     exit;
// }

require_once __DIR__ . '/../config/db.php';

$docId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($docId <= 0) {
    die('ID de document invalide');
}

try {
    // Récupérer les infos du document
    $stmt = $db->prepare("
        SELECT d.id, d.titre, d.url, d.descr, t.name as type_name
        FROM digi_doc d
        LEFT JOIN typ t ON d.tid = t.id
        WHERE d.id = ?
    ");
    $stmt->bind_param("i", $docId);
    $stmt->execute();
    $result = $stmt->get_result();
    $doc = $result->fetch_assoc();
    $stmt->close();

    if (!$doc) {
        die('Document non trouvé');
    }

    // Chemin du fichier
    $filePath = __DIR__ . '/../' . $doc['url'];
    
    if (!file_exists($filePath)) {
        die('Fichier non trouvé');
    }

    // Journaliser le téléchargement (décommentez si nécessaire)
    // if (isset($_SESSION['user_id'])) {
    //     $userId = $_SESSION['user_id'];
    //     $stmt = $db->prepare("
    //         INSERT INTO digi_log (uid, sid, did, ts) 
    //         VALUES (?, 2, ?, NOW())
    //     ");
    //     $stmt->bind_param("ii", $userId, $docId);
    //     $stmt->execute();
    //     $stmt->close();
    // }

    // Déterminer le type MIME
    $mimeType = mime_content_type($filePath);
    if (!$mimeType) {
        $mimeType = 'application/octet-stream';
    }

    // Préparer le nom du fichier pour le téléchargement
    $extension = pathinfo($filePath, PATHINFO_EXTENSION);
    $downloadName = $doc['titre'] . '.' . $extension;
    // Nettoyer le nom (supprimer les caractères spéciaux)
    $downloadName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $downloadName);

    // Envoyer les headers pour le téléchargement
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    
    // Envoyer le fichier
    readfile($filePath);
    exit;
    
} catch (Exception $e) {
    error_log("Erreur download.php: " . $e->getMessage());
    die('Erreur lors du téléchargement du document');
}
?>