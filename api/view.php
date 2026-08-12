<?php

require_once __DIR__ . '/../config/db.php';

const UPLOAD_BASE_DIR = 'C:/Users/princ/Downloads/Documents/';

/*
|--------------------------------------------------------------------------
| Types de fichiers autorisés
|--------------------------------------------------------------------------
*/

const MIME_TYPES = [

    // PDF
    'pdf' => 'application/pdf',

    // Word
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',

    // Excel
    'xls'  => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',

    // PowerPoint
    'ppt'  => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',

    // Images
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'gif'  => 'image/gif',
    'webp' => 'image/webp',
    'svg'  => 'image/svg+xml',

    // Texte
    'txt'  => 'text/plain',

    // Web
    'html' => 'text/html',
    'css'  => 'text/css',
    'js'   => 'application/javascript',

    // JSON
    'json' => 'application/json'
];

/*
|--------------------------------------------------------------------------
| Extensions pouvant être affichées directement dans le navigateur
|--------------------------------------------------------------------------
*/

const INLINE_EXTENSIONS = [
    'pdf',
    'jpg',
    'jpeg',
    'png',
    'gif',
    'webp',
    'svg',
    'txt',
    'html',
    'css',
    'js',
    'json'
];

/*
|--------------------------------------------------------------------------
| Réponse erreur
|--------------------------------------------------------------------------
*/

function errorResponse(
    string $message,
    int $code = 404,
    string $log = ''
): never {

    http_response_code($code);

    if ($log !== '') {
        error_log('Document View: ' . $log);
    }

    header('Content-Type: text/plain; charset=utf-8');

    exit($message);
}

/*
|--------------------------------------------------------------------------
| ID document
|--------------------------------------------------------------------------
*/

$docId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$docId || $docId <= 0) {
    errorResponse(
        'ID du document invalide.',
        400
    );
}

/*
|--------------------------------------------------------------------------
| Récupération du document
|--------------------------------------------------------------------------
*/

$stmt = $db->prepare(
    'SELECT id, titre, url
     FROM doc
     WHERE id = ?
     LIMIT 1'
);

if (!$stmt) {

    errorResponse(
        'Erreur lors de la préparation de la requête.',
        500,
        $db->error
    );
}

$stmt->bind_param('i', $docId);

if (!$stmt->execute()) {

    $error = $stmt->error;

    $stmt->close();

    errorResponse(
        'Impossible de récupérer le document.',
        500,
        $error
    );
}

$result = $stmt->get_result();

$document = $result->fetch_assoc();

$stmt->close();

if (!$document) {

    errorResponse(
        'Document introuvable.',
        404
    );
}

/*
|--------------------------------------------------------------------------
| Nom du fichier
|--------------------------------------------------------------------------
*/

$url = trim($document['url']);

if ($url === '') {

    errorResponse(
        'Le document ne possède aucun fichier.',
        404
    );
}

/*
|--------------------------------------------------------------------------
| Sécurisation du chemin
|--------------------------------------------------------------------------
*/

/*
 * Dans ta BDD tu stockes par exemple :
 *
 * uploads/rapport_20260810_201530.pdf
 *
 * On récupère uniquement le nom du fichier.
 */

$fileName = basename(str_replace('\\', '/', $url));

if ($fileName === '' || $fileName === '.' || $fileName === '..') {

    errorResponse(
        'Nom de fichier invalide.',
        403
    );
}

/*
|--------------------------------------------------------------------------
| Vérification extension
|--------------------------------------------------------------------------
*/

$extension = strtolower(
    pathinfo($fileName, PATHINFO_EXTENSION)
);

if (!isset(MIME_TYPES[$extension])) {

    errorResponse(
        'Ce type de fichier n\'est pas autorisé.',
        403,
        'Extension : ' . $extension
    );
}

/*
|--------------------------------------------------------------------------
| Chemin physique
|--------------------------------------------------------------------------
*/

$filePath = UPLOAD_BASE_DIR . $fileName;

if (!file_exists($filePath)) {

    errorResponse(
        'Le fichier demandé n\'existe pas.',
        404,
        $filePath
    );
}

if (!is_file($filePath)) {

    errorResponse(
        'La ressource demandée n\'est pas un fichier.',
        403
    );
}

if (!is_readable($filePath)) {

    errorResponse(
        'Le fichier ne peut pas être lu.',
        403
    );
}

/*
|--------------------------------------------------------------------------
| Vérification MIME réel
|--------------------------------------------------------------------------
*/

$mimeType = MIME_TYPES[$extension];

if (function_exists('finfo_open')) {

    $finfo = finfo_open(FILEINFO_MIME_TYPE);

    if ($finfo !== false) {

        $detectedMime = finfo_file(
            $finfo,
            $filePath
        );

        finfo_close($finfo);

        if ($detectedMime !== false) {
            $mimeType = $detectedMime;
        }
    }
}

/*
|--------------------------------------------------------------------------
| Taille du fichier
|--------------------------------------------------------------------------
*/

$fileSize = filesize($filePath);

if ($fileSize === false) {

    errorResponse(
        'Impossible de déterminer la taille du fichier.',
        500
    );
}

/*
|--------------------------------------------------------------------------
| Déterminer le mode d'affichage
|--------------------------------------------------------------------------
*/

$isInline = in_array(
    $extension,
    INLINE_EXTENSIONS,
    true
);

/*
|--------------------------------------------------------------------------
| Nettoyage des buffers
|--------------------------------------------------------------------------
*/

while (ob_get_level()) {
    ob_end_clean();
}

/*
|--------------------------------------------------------------------------
| Headers
|--------------------------------------------------------------------------
*/

header('Content-Type: ' . $mimeType);

header(
    'Content-Disposition: ' .
    ($isInline ? 'inline' : 'attachment') .
    '; filename="' .
    rawurlencode($fileName) .
    '"'
);

header('Content-Length: ' . $fileSize);

header('Accept-Ranges: bytes');

header('X-Content-Type-Options: nosniff');

header('Cache-Control: private, max-age=3600');

/*
|--------------------------------------------------------------------------
| Envoi du fichier
|--------------------------------------------------------------------------
*/

$handle = fopen($filePath, 'rb');

if ($handle === false) {

    errorResponse(
        'Impossible d\'ouvrir le fichier.',
        500,
        $filePath
    );
}

set_time_limit(0);

while (!feof($handle)) {

    echo fread($handle, 8192);

    flush();

    if (connection_aborted()) {
        break;
    }
}

fclose($handle);

exit;