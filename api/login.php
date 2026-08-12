<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');


if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/db.php';

define('SESSION_KEY', 'documenthub_secure_session_v1');


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return trim(htmlspecialchars(strip_tags($input), ENT_QUOTES, 'UTF-8'));
}

function getDBConnection() {
    global $db;
    
    if (!$db || !($db instanceof mysqli)) {
        throw new Exception("Erreur de connexion à la base de données");
    }
    
    return $db;
}

function verifyCredentials($email, $password) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("
            SELECT rid,email, pwd, lconn FROM user WHERE email = ? LIMIT 1
        ");
        
        if (!$stmt) {
            throw new Exception("Erreur de préparation de la requête: " . $db->error);
        }
        
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        if (!$user) {
            return [
                'success' => false, 
                'message' => 'Email ou mot de passe incorrect'
            ];
        }
        
        // if ($user['status'] !== 'active') {
        //     $statusMessages = [
        //         'inactive' => 'Votre compte est inactif. Veuillez contacter l\'administrateur.',
        //         'suspended' => 'Votre compte a été suspendu. Veuillez contacter l\'administrateur.',
        //     ];
            
        //     return [
        //         'success' => false, 
        //         'message' => $statusMessages[$user['status']] ?? 'Compte non accessible.'
        //     ];
        // }
        
        if (!password_verify($password, $user['pswd'])) {
            return [
                'success' => false, 
                'message' => 'Email ou mot de passe incorrect'
            ];
        }
        
        unset($user['pswd']);
        
        return ['success' => true, 'user' => $user];
        
    } catch (Exception $e) {
        error_log("Erreur de vérification des identifiants: " . $e->getMessage());
        return [
            'success' => false, 
            'message' => 'Un problème est survenu, veuillez réessayer'
        ];
    }
}

function createUserSession($user) {
    session_regenerate_id(true);
    
    $_SESSION['user_id'] = (int) $user['id'];

    try {
        $db = getDBConnection();
        $stmt = $db->prepare("UPDATE user SET lconn = NOW() WHERE id = ?");
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        $stmt->close();
    } catch (Exception $e) {
        error_log("Erreur lors de la mise à jour de last_login: " . $e->getMessage());
    }
}


$response = ['success' => false, 'message' => ''];

try {
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        $response['message'] = 'Méthode HTTP non autorisée';
        echo json_encode($response);
        exit;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !is_array($input)) {
        $input = $_POST;
    }

    if (!isset($input['email']) || !isset($input['password'])) {
        http_response_code(400);
        $response['message'] = 'Email et mot de passe requis';
        echo json_encode($response);
        exit;
    }

    $email = sanitizeInput($input['email']);
    $password = $input['password']; 
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        $response['message'] = 'Format d\'email invalide';
        echo json_encode($response);
        exit;
    }

    if (strlen($password) < 6) {
        http_response_code(400);
        $response['message'] = 'Le mot de passe doit contenir au moins 6 caractères';
        echo json_encode($response);
        exit;
    }
    
    $result = verifyCredentials($email, $password);
    
    if ($result['success']) {

        createUserSession($result['user']);
        logLoginAttempt($email, true, $ip);
        $response = [
            'success' => true,
            'message' => 'Connexion réussie',
            'user' => [
                'id' => $result['user']['id'],
                'email' => $result['user']['email'],
            ],
            'redirect' => 'Dashboard/index.html'
        ];
        
        http_response_code(200);
        
    } else {
        logLoginAttempt($email, false, $ip);
        
        $response = [
            'success' => false,
            'message' => $result['message']
        ];
        
        http_response_code(401);
    }
    
} catch (Exception $e) {
    error_log("Erreur critique login.php: " . $e->getMessage() . " - " . $e->getTraceAsString());
    
    $response = [
        'success' => false,
        'message' => 'Une erreur technique est survenue. Veuillez réessayer.'
    ];
    
    http_response_code(500);
}
echo json_encode($response);
exit;
?>