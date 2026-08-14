<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    || (!empty($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
}

$referer = $_SERVER['HTTP_REFERER'] ?? '../index.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Méthode non autorisée. Utilisez POST.', 405, $referer, $isAjax);
}

require_once __DIR__ . '/../config/db.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$entity = trim($input['entity'] ?? $input['type'] ?? '');
$name   = trim($input['name'] ?? '');

if (empty($name)) {
    sendResponse(false, 'Le nom de l\'élément est obligatoire.', 400, $referer, $isAjax);
}

try {
    $redirectUrl = $referer;
    $insertedId  = null;

    switch ($entity) {

        case 'dossier':
            $typeId = (int)($input['type_id'] ?? 0);
            if ($typeId <= 0) {
                throw new Exception("L'identifiant du type de dossier est obligatoire.");
            }

            // 1. Vérification des doublons pour dossier sous le même type_id
            $checkStmt = $db->prepare("SELECT id FROM dossiers WHERE type_id = ? AND LOWER(name) = LOWER(?)");
            if (!$checkStmt) {
                error_log("Erreur SQL Prepare: " . $db->error);
                throw new Exception("Une erreur interne est survenue.");
            }
            $checkStmt->bind_param("is", $typeId, $name);
            $checkStmt->execute();
            if ($checkStmt->get_result()->num_rows > 0) {
                $checkStmt->close();
                throw new Exception("Un dossier portant le nom '" . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "' existe déjà pour ce type.");
            }
            $checkStmt->close();

            // 2. Insertion avec type_id et name
            $stmt = $db->prepare("INSERT INTO dossiers (type_id, name) VALUES (?, ?)");
            if (!$stmt) {
                error_log("Erreur SQL Prepare: " . $db->error);
                throw new Exception("Une erreur interne est survenue.");
            }
            $stmt->bind_param("is", $typeId, $name);
            $redirectUrl = "dossier.php?type_id=" . $typeId;
            break;

        case 'sousdossier':
            $dossierId = (int)($input['dossier_id'] ?? 0);
            if ($dossierId <= 0) {
                throw new Exception("L'identifiant du dossier parent est obligatoire.");
            }

            $checkStmt = $db->prepare("SELECT id FROM sousdossiers WHERE dossier_id = ? AND LOWER(name) = LOWER(?)");
            if (!$checkStmt) {
                error_log("Erreur SQL Prepare: " . $db->error);
                throw new Exception("Une erreur interne est survenue.");
            }
            $checkStmt->bind_param("is", $dossierId, $name);
            $checkStmt->execute();
            if ($checkStmt->get_result()->num_rows > 0) {
                $checkStmt->close();
                throw new Exception("Un sous-dossier portant le nom '" . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "' existe déjà dans ce dossier.");
            }
            $checkStmt->close();

            $stmt = $db->prepare("INSERT INTO sousdossiers (dossier_id, name) VALUES (?, ?)");
            if (!$stmt) {
                error_log("Erreur SQL Prepare: " . $db->error);
                throw new Exception("Une erreur interne est survenue.");
            }
            $stmt->bind_param("is", $dossierId, $name);
            $redirectUrl = "sousdossier.php?dossier_id=" . $dossierId;
            break;

        case 'societe':
            $sdId = (int)($input['sd_id'] ?? 0);
            if ($sdId <= 0) {
                throw new Exception("L'identifiant du sous-dossier parent est obligatoire.");
            }

            $checkStmt = $db->prepare("SELECT id FROM societe WHERE sd_id = ? AND LOWER(name) = LOWER(?)");
            if (!$checkStmt) {
                error_log("Erreur SQL Prepare: " . $db->error);
                throw new Exception("Une erreur interne est survenue.");
            }
            $checkStmt->bind_param("is", $sdId, $name);
            $checkStmt->execute();
            if ($checkStmt->get_result()->num_rows > 0) {
                $checkStmt->close();
                throw new Exception("Une société portant le nom '" . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "' existe déjà dans ce sous-dossier.");
            }
            $checkStmt->close();

            $stmt = $db->prepare("INSERT INTO societe (sd_id, name) VALUES (?, ?)");
            if (!$stmt) {
                error_log("Erreur SQL Prepare: " . $db->error);
                throw new Exception("Une erreur interne est survenue.");
            }
            $stmt->bind_param("is", $sdId, $name);
            $redirectUrl = "societe.php?sd_id=" . $sdId;
            break;

        case 'annee':
            $societeId = (int)($input['societe_id'] ?? 0);
            if ($societeId <= 0) {
                throw new Exception("L'identifiant de la société parente est obligatoire.");
            }

            $checkStmt = $db->prepare("SELECT id FROM annee WHERE societe_id = ? AND LOWER(name) = LOWER(?)");
            if (!$checkStmt) {
                error_log("Erreur SQL Prepare: " . $db->error);
                throw new Exception("Une erreur interne est survenue.");
            }
            $checkStmt->bind_param("is", $societeId, $name);
            $checkStmt->execute();
            if ($checkStmt->get_result()->num_rows > 0) {
                $checkStmt->close();
                throw new Exception("L'année '" . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "' existe déjà pour cette société.");
            }
            $checkStmt->close();

            $stmt = $db->prepare("INSERT INTO annee (societe_id, name) VALUES (?, ?)");
            if (!$stmt) {
                error_log("Erreur SQL Prepare: " . $db->error);
                throw new Exception("Une erreur interne est survenue.");
            }
            $stmt->bind_param("is", $societeId, $name);
            $redirectUrl = "annee.php?societe_id=" . $societeId;
            break;

        default:
            sendResponse(false, "Entité inconnue. Seuls dossier, sousdossier, societe et annee sont autorisés.", 400, $referer, $isAjax);
    }

    if ($stmt->execute()) {
        $insertedId = $stmt->insert_id;
        $stmt->close();

        if ($entity === 'annee') {
            $redirectUrl = "doc.php?annee_id=" . $insertedId;
        }

        sendResponse(true, 'Élément créé avec succès !', 201, $redirectUrl, $isAjax, $insertedId);
    } else {
        error_log("Erreur d'exécution SQL: " . $stmt->error);
        $stmt->close();
        throw new Exception("Erreur lors de l'enregistrement de l'élément.");
    }

} catch (Exception $e) {
    sendResponse(false, $e->getMessage(), 400, $referer, $isAjax);
}

function sendResponse(bool $success, string $message, int $statusCode, string $redirectUrl, bool $isAjax, ?int $insertedId = null) {
    if ($isAjax) {
        http_response_code($statusCode);
        echo json_encode([
            'success'      => $success,
            'message'      => $message,
            'redirect_url' => $redirectUrl,
            'id'           => $insertedId
        ], JSON_UNESCAPED_UNICODE);
        exit;
    } else {
        $_SESSION['flash'] = [
            'type'    => $success ? 'success' : 'error',
            'message' => $message
        ];
        
        header("Location: " . $redirectUrl);
        exit;
    }
}