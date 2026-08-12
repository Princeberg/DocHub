<?php
function getDashboardStats($db) {
    $stats = [
        'total_docs' => 0,
        'total_types' => 0,
        'docs_7days' => 0,
        'active_users' => 0
    ];

    try {
        
        $result = $db->query("SELECT COUNT(*) as total FROM doc");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total_docs'] = $row['total'] ?? 0;
        }
        $result = $db->query("SELECT COUNT(*) as total FROM typ");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total_types'] = $row['total'] ?? 0;
        }
        $result = $db->query("
            SELECT COUNT(*) as total 
            FROM doc 
            WHERE sdate >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['docs_7days'] = $row['total'] ?? 0;
        }

    } catch (Exception $e) {
        error_log("Erreur stats: " . $e->getMessage());
    }

    return $stats;
}
function getRecentDocuments($db, $limit = 10) {
    $documents = [];

    try {
        $query = "
            SELECT 
                d.id,
                d.titre,
                d.url,
                d.sdate,
                t.name as type_name
            FROM doc d
            LEFT JOIN typ t ON d.tid = t.id
            ORDER BY d.sdate DESC
            LIMIT ?
        ";

        $stmt = $db->prepare($query);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $documents[] = $row;
        }
        $stmt->close();

    } catch (Exception $e) {
        error_log("Erreur récents docs: " . $e->getMessage());
    }

    return $documents;
}

function getDocumentTypes($db) {
    $types = [];

    try {
        $result = $db->query("SELECT id, name, descr FROM typ ORDER BY name");
        while ($row = $result->fetch_assoc()) {
            $types[] = $row;
        }
    } catch (Exception $e) {
        error_log("Erreur types: " . $e->getMessage());
    }

    return $types;
}

function getStatsByType($db) {
    $stats = [];

    try {
        $query = "
            SELECT 
                t.name as type_name, descr,
                COUNT(d.id) as count
            FROM typ t
            LEFT JOIN doc d ON t.id = d.tid
            GROUP BY t.id
            ORDER BY count DESC
        ";

        $result = $db->query($query);
        while ($row = $result->fetch_assoc()) {
            $stats[] = $row;
        }
    } catch (Exception $e) {
        error_log("Erreur stats type: " . $e->getMessage());
    }

    return $stats;
}

function getMonthlyStats($db, $months = 6) {
    $stats = [];

    try {
        $query = "
            SELECT 
                DATE_FORMAT(sdate, '%Y-%m') as month,
                COUNT(*) as count
            FROM doc
            WHERE sdate >= DATE_SUB(NOW(), INTERVAL ? MONTH)
            GROUP BY DATE_FORMAT(sdate, '%Y-%m')
            ORDER BY month ASC
        ";

        $stmt = $db->prepare($query);
        $stmt->bind_param("i", $months);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $stats[] = $row;
        }
        $stmt->close();

    } catch (Exception $e) {
        error_log("Erreur stats mensuelles: " . $e->getMessage());
    }

    return $stats;
}
?>