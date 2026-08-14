<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10 Mo
const UPLOAD_DIR = 'C:/Users/princ/Downloads/Documents/';

const ALLOWED_TYPES = [
    'application/pdf' => 'pdf',

    'application/msword' => 'doc',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',

    'application/vnd.ms-excel' => 'xls',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',

    'application/vnd.ms-powerpoint' => 'ppt',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',

    'image/png' => 'png',
    'image/jpeg' => 'jpg',
    'image/gif' => 'gif',

    'text/plain' => 'txt'
];

function response(bool $success, string $message, array $data = [], int $code = 200): never
{
    http_response_code($code);

    echo json_encode(
        array_merge(
            [
                'success' => $success,
                'message' => $message
            ],
            $data
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// 1. Vérification de la méthode HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    response(false, 'Méthode non autorisée', [], 405);
}

// 2. Vérification / Création du dossier d'upload
if (!is_dir(UPLOAD_DIR)) {
    if (!mkdir(UPLOAD_DIR, 0755, true)) {
        response(false, 'Impossible de créer le dossier de stockage');
    }
}

if (!is_writable(UPLOAD_DIR)) {
    response(false, 'Le dossier de stockage n\'est pas accessible en écriture');
}

// 3. Validation des champs du formulaire (Titre et Année)
$titre = trim($_POST['titre'] ?? '');
$anneeId = $_POST['annee_id'] ?? '';

if ($titre === '') {
    response(false, 'Le titre est obligatoire');
}

if (!is_numeric($anneeId) || (int)$anneeId <= 0) {
    response(false, 'L\'année associée est invalide ou manquante');
}

$anneeId = (int)$anneeId;

// 4. Validation du fichier transféré
if (!isset($_FILES['file'])) {
    response(false, 'Aucun fichier sélectionné');
}

$file = $_FILES['file'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $errors = [
        UPLOAD_ERR_INI_SIZE   => 'Le fichier dépasse la limite du serveur',
        UPLOAD_ERR_FORM_SIZE  => 'Le fichier dépasse la taille autorisée',
        UPLOAD_ERR_PARTIAL   => 'Le fichier a été partiellement téléchargé',
        UPLOAD_ERR_NO_FILE    => 'Aucun fichier sélectionné',
        UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant',
        UPLOAD_ERR_CANT_WRITE => 'Erreur d\'écriture sur le disque',
        UPLOAD_ERR_EXTENSION  => 'Upload bloqué par PHP'
    ];

    response(
        false,
        $errors[$file['error']] ?? 'Erreur lors de l\'upload'
    );
}

if ($file['size'] > MAX_FILE_SIZE) {
    response(false, 'Le fichier dépasse la taille maximale de 10 MB');
}

if ($file['size'] <= 0) {
    response(false, 'Le fichier est vide');
}

$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if ($extension === '') {
    response(false, 'Le fichier ne possède pas d\'extension');
}

// 5. Validation du type MIME
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file['tmp_name']);

if (!isset(ALLOWED_TYPES[$mimeType])) {
    response(false, 'Type de fichier non autorisé');
}

$expectedExtension = ALLOWED_TYPES[$mimeType];

if ($extension === 'jpeg') {
    $extension = 'jpg';
}

if ($extension !== $expectedExtension) {
    response(false, 'L\'extension du fichier ne correspond pas à son type MIME réel');
}

// 6. Vérification des doublons (Titre + Année)
$stmt = $db->prepare("SELECT id FROM doc WHERE titre = ? AND annee_id = ? LIMIT 1");

if (!$stmt) {
    response(false, 'Erreur de préparation de la requête de vérification');
}

$stmt->bind_param('si', $titre, $anneeId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $stmt->close();
    response(false, 'Un document avec ce titre existe déjà pour cette année');
}

$stmt->close();

// 7. Génération d'un nom de fichier sécurisé et stockage
$originalName = pathinfo($file['name'], PATHINFO_FILENAME);
$safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalName);
$safeName = trim($safeName, '_-');

if ($safeName === '') {
    $safeName = 'document';
}

$fileName = $safeName . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
$filePath = UPLOAD_DIR . $fileName;

if (!move_uploaded_file($file['tmp_name'], $filePath)) {
    response(false, 'Impossible de sauvegarder le fichier sur le serveur');
}

$url = 'uploads/' . $fileName;

// 8. Enregistrement en base de données
$stmt = $db->prepare(
    "INSERT INTO doc (annee_id, titre, url, sdate)
     VALUES (?, ?, ?, NOW())"
);

if (!$stmt) {
    unlink($filePath); // Suppression du fichier si la préparation échoue
    response(false, 'Erreur lors de la préparation de l\'insertion');
}

$stmt->bind_param('iss', $anneeId, $titre, $url);

if (!$stmt->execute()) {
    unlink($filePath); // Suppression du fichier si l'exécution échoue
    $stmt->close();
    response(false, 'Erreur lors de l\'enregistrement du document');
}

$docId = $db->insert_id;
$stmt->close();

// 9. Réponse JSON de succès
response(
    true,
    'Document ajouté avec succès',
    [
        'doc_id'   => $docId,
        'annee_id' => $anneeId,
        'titre'    => $titre,
        'url'      => $url
    ]
);

?>