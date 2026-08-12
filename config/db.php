<?php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'digi');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
   
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}
?>