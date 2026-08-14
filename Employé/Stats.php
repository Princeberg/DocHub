<?php

function getDashboardStats($db) {
    $stats = [
        'total_docs' => 0,
        'total_societe' => 0,
        'total_dossier' => 0,
    ];

    try {
        $sql = "SELECT 
                    (SELECT COUNT(*) FROM doc) as total_docs,
                    (SELECT COUNT(*) FROM societe) as total_societe,
                    (SELECT COUNT(*) FROM dossiers) as total_dossier";

        $result = $db->query($sql);

        if ($result && $row = $result->fetch_assoc()) {
            $stats['total_docs']    = (int)($row['total_docs'] ?? 0);
            $stats['total_societe'] = (int)($row['total_societe'] ?? 0);
            $stats['total_dossier'] = (int)($row['total_dossier'] ?? 0);
            
            $result->free(); 
        }

    } catch (Exception $e) {
        error_log("Erreur stats: " . $e->getMessage());
    }

    return $stats;
}

function getFolderTypes($db) {
    $types = [];

    try {
        $query = "SELECT id, name FROM types ORDER BY name ASC";
        $result = $db->query($query);

        while ($row = $result->fetch_assoc()) {
            $types[] = $row;
        }

    } catch (Exception $e) {
        error_log("Erreur récupération types: " . $e->getMessage());
    }

    return $types;
}
?>