<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

const MAX_FILE_SIZE = 10 * 1024 * 1024; 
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    response(false, 'Méthode non autorisée', [], 405);
}


if (!is_dir(UPLOAD_DIR)) {
    if (!mkdir(UPLOAD_DIR, 0755, true)) {
        response(false, 'Impossible de créer le dossier de stockage');
    }
}

if (!is_writable(UPLOAD_DIR)) {
    response(false, 'Le dossier de stockage n\'est pas accessible en écriture');
}


$titre = trim($_POST['titre'] ?? '');
$typeId = $_POST['type_id'] ?? '';

if ($titre === '') {
    response(false, 'Le titre est obligatoire');
}

if (!is_numeric($typeId) || (int)$typeId <= 0) {
    response(false, 'Le type de document est invalide');
}

$typeId = (int)$typeId;


if (!isset($_FILES['file'])) {
    response(false, 'Aucun fichier sélectionné');
}

$file = $_FILES['file'];

if ($file['error'] !== UPLOAD_ERR_OK) {

    $errors = [
        UPLOAD_ERR_INI_SIZE   => 'Le fichier dépasse la limite du serveur',
        UPLOAD_ERR_FORM_SIZE  => 'Le fichier dépasse la taille autorisée',
        UPLOAD_ERR_PARTIAL    => 'Le fichier a été partiellement téléchargé',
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

$extension = strtolower(
    pathinfo($file['name'], PATHINFO_EXTENSION)
);

if ($extension === '') {
    response(false, 'Le fichier ne possède pas d\'extension');
}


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
    response(false, 'L\'extension du fichier ne correspond pas à son type');
}


$stmt = $db->prepare(
    "SELECT id FROM doc WHERE titre = ? AND tid = ? LIMIT 1"
);

if (!$stmt) {
    response(false, 'Erreur de préparation de la requête');
}

$stmt->bind_param('si', $titre, $typeId);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $stmt->close();

    response(false, 'Un document avec ce titre existe déjà');
}

$stmt->close();

$originalName = pathinfo(
    $file['name'],
    PATHINFO_FILENAME
);

$safeName = preg_replace(
    '/[^a-zA-Z0-9_-]/',
    '_',
    $originalName
);

$safeName = trim($safeName, '_-');
if ($safeName === '') {
    $safeName = 'document';
}

$fileName = $safeName . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;

$filePath = UPLOAD_DIR . $fileName;


if (!move_uploaded_file($file['tmp_name'], $filePath)) {
    response(false, 'Impossible de sauvegarder le fichier');
}

$url = 'uploads/' . $fileName;

$stmt = $db->prepare(
    "INSERT INTO doc (tid, titre, url, sdate)
     VALUES (?, ?, ?, NOW())"
);

if (!$stmt) {

    unlink($filePath);

    response(
        false,
        'Erreur lors de la préparation de l\'insertion'
    );
}

$stmt->bind_param(
    'iss',
    $typeId,
    $titre,
    $url
);

if (!$stmt->execute()) {

    unlink($filePath);

    $stmt->close();

    response(
        false,
        'Erreur lors de l\'enregistrement du document'
    );
}

$docId = $db->insert_id;

$stmt->close();

response(
    true,
    'Document ajouté avec succès',
    [
        'doc_id' => $docId,
        'titre'  => $titre,
        'url'    => $url
    ]
);

?>