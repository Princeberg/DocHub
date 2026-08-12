<?php

function getAdminDashboardStats($db) {
    $stats = [
        'total_users' => 0,
        'total_docs' => 0,
        'total_logs' => 0,
        'total_types' => 0,
        'total_stats' => 0,
        'users_7days' => 0,
        'docs_7days' => 0,
        'logs_today' => 0,
        'active_users' => 0
    ];

    try {
        
        $result = $db->query("SELECT COUNT(*) as total FROM user");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total_users'] = $row['total'] ?? 0;
        }

        // Total des documents
        $result = $db->query("SELECT COUNT(*) as total FROM doc");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total_docs'] = $row['total'] ?? 0;
        }

        // Total des logs
        $result = $db->query("SELECT COUNT(*) as total FROM log");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total_logs'] = $row['total'] ?? 0;
        }

        // Total des types
        $result = $db->query("SELECT COUNT(*) as total FROM typ");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total_types'] = $row['total'] ?? 0;
        }

        // Total des statistiques
        $result = $db->query("SELECT COUNT(*) as total FROM stat");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total_stats'] = $row['total'] ?? 0;
        }

        // Utilisateurs inscrits ces 7 derniers jours
        $result = $db->query("
            SELECT COUNT(*) as total 
            FROM user 
            WHERE cdate >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            LIMIT 10
        ");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['users_7days'] = $row['total'] ?? 0;
        }

        // Documents ajoutés ces 7 derniers jours
        $result = $db->query("
            SELECT COUNT(*) as total 
            FROM doc 
            WHERE sdate >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            LIMIT 10
        ");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['docs_7days'] = $row['total'] ?? 0;
        }

        // Logs du jour
        $result = $db->query("
            SELECT COUNT(*) as total 
            FROM log 
            WHERE DATE(ts) = CURDATE()
            LIMIT 10
        ");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['logs_today'] = $row['total'] ?? 0;
        }

        // Utilisateurs actifs (connexions dans les 30 derniers jours)
        $result = $db->query("
            SELECT COUNT(DISTINCT uid) as total 
            FROM log 
            WHERE ts >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            LIMIT 10
        ");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['active_users'] = $row['total'] ?? 0;
        }

    } catch (Exception $e) {
        error_log("Erreur stats admin: " . $e->getMessage());
    }

    return $stats;
}

function getAdminRecentUsers($db, $limit = 10) {
    $users = [];

    try {
        $query = "
            SELECT 
                u.id,
                u.Iname,
                u.fname,
                u.email,
                u.cdate,
                u.lconn,
                r.name as role_name
            FROM user u
            LEFT JOIN role r ON u.rid = r.id
            ORDER BY u.cdate DESC
            LIMIT ?
        ";

        $stmt = $db->prepare($query);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $stmt->close();

    } catch (Exception $e) {
        error_log("Erreur récents utilisateurs: " . $e->getMessage());
    }

    return $users;
}

function getAdminRecentLogs($db, $limit = 15) {
    $logs = [];

    try {
        $query = "
            SELECT 
                l.id,
                l.ts,
                u.Iname,
                u.fname,
                u.email,
                d.titre as doc_title,
                s.name as stat_name
            FROM log l
            LEFT JOIN user u ON l.uid = u.id
            LEFT JOIN doc d ON l.did = d.id
            LEFT JOIN stat s ON l.sid = s.id
            ORDER BY l.ts DESC
            LIMIT ?
        ";

        $stmt = $db->prepare($query);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
        $stmt->close();

    } catch (Exception $e) {
        error_log("Erreur récents logs: " . $e->getMessage());
    }

    return $logs;
}

function getAdminDocumentTypes($db) {
    $types = [];

    try {
        $query = "
            SELECT 
                t.id,
                t.name,
                t.descr,
                COUNT(d.id) as doc_count
            FROM typ t
            LEFT JOIN doc d ON t.id = d.tid
            GROUP BY t.id
            ORDER BY doc_count DESC
        ";

        $result = $db->query($query);
        while ($row = $result->fetch_assoc()) {
            $types[] = $row;
        }
    } catch (Exception $e) {
        error_log("Erreur types: " . $e->getMessage());
    }

    return $types;
}

function getAdminUserRoles($db) {
    $roles = [];

    try {
        $query = "
            SELECT 
                r.id,
                r.name,
                COUNT(u.id) as user_count
            FROM role r
            LEFT JOIN user u ON r.id = u.rid
            GROUP BY r.id
            ORDER BY r.name
        ";

        $result = $db->query($query);
        while ($row = $result->fetch_assoc()) {
            $roles[] = $row;
        }
    } catch (Exception $e) {
        error_log("Erreur rôles: " . $e->getMessage());
    }

    return $roles;
}

function getAdminMonthlyStats($db, $months = 6) {
    $stats = [];

    try {
        $query = "
            SELECT 
                DATE_FORMAT(ts, '%Y-%m') as month,
                COUNT(*) as total_activities
            FROM log
            WHERE ts >= DATE_SUB(NOW(), INTERVAL ? MONTH)
            GROUP BY DATE_FORMAT(ts, '%Y-%m')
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

function getAdminAllUsers($db) {
    $users = [];

    try {
        $query = "
            SELECT 
                u.id,
                u.Iname,
                u.fname,
                u.email,
                u.cdate,
                u.lconn,
                r.name as role_name
            FROM user u
            LEFT JOIN role r ON u.rid = r.id
            ORDER BY u.id
        ";

        $result = $db->query($query);
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
    } catch (Exception $e) {
        error_log("Erreur tous les utilisateurs: " . $e->getMessage());
    }

    return $users;
}

function getAdminAllDocuments($db) {
    $documents = [];

    try {
        $query = "
            SELECT 
                d.id,
                d.titre,
                d.url,
                d.sdate,
                t.name as type_name,
                u.Iname as user_lastname,
                u.fname as user_firstname
            FROM doc d
            LEFT JOIN typ t ON d.tid = t.id
            LEFT JOIN user u ON d.uid = u.id
            ORDER BY d.sdate DESC
        ";

        $result = $db->query($query);
        while ($row = $result->fetch_assoc()) {
            $documents[] = $row;
        }
    } catch (Exception $e) {
        error_log("Erreur tous les documents: " . $e->getMessage());
    }

    return $documents;
}
?>