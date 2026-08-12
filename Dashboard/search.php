<?php
// if (session_status() === PHP_SESSION_NONE) {
//     session_start();
// }

// if (!isset($_SESSION['user_id'])) {
//     http_response_code(401);
//     echo json_encode(['success' => false, 'message' => 'Non autorisé']);
//     exit;
// }

// header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode(['success' => true, 'results' => []]);
    exit;
}

try {
    $searchTerm = '%' . $query . '%';
    
    $stmt = $db->prepare("
        SELECT 
            d.id,
            d.titre,
            d.url,
            d.sdate,
            t.name as type_name,
        FROM doc d
        LEFT JOIN typ t ON d.tid = t.id
        WHERE d.titre LIKE ? 
           OR t.name LIKE ? 
        ORDER BY d.sdate DESC 
        LIMIT 10
    ");
    
    $stmt->bind_param("ssss", $searchTerm, $searchTerm, $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $results = [];
    while ($row = $result->fetch_assoc()) {
        $results[] = $row;
    }
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'results' => $results,
        'count' => count($results),
        'query' => $query
    ]);
    
} catch (Exception $e) {
    error_log("Erreur de recherche: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la recherche'
    ]);
}
exit;
?>