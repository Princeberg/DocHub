<?php

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

require_once __DIR__ . '/../../config/db.php';

// Vérification de la session admin
session_start();
// if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
//     echo json_encode(['success' => false, 'message' => 'Non autorisé']);
//     exit;
// }

$data = json_decode(file_get_contents('php://input'), true);

$lastname = $data['lastname'] ?? '';
$firstname = $data['firstname'] ?? '';
$email = $data['email'] ?? '';
$role_id = $data['role_id'] ?? 2; // Par défaut utilisateur
$password = $data['password'] ?? '';

// Validation
if (empty($lastname) || empty($firstname) || empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Tous les champs sont requis']);
    exit;
}

// Vérifier si l'email existe déjà
$check = $db->prepare("SELECT id FROM user WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Cet email est déjà utilisé']);
    exit;
}

// Créer l'utilisateur
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO user (Iname, fname, email, pwd, rid, cdate) VALUES (?, ?, ?, ?, ?, NOW())");
$stmt->bind_param("ssssi", $lastname, $firstname, $email, $hashedPassword, $role_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Compte créé avec succès']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la création du compte']);
}