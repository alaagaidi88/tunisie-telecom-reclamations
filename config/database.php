<?php
/**
 * Connexion à la base de données MySQL (PDO)
 * Environnement : XAMPP (Apache + MySQL local)
 */

$DB_HOST = getenv('TT_DB_HOST') ?: '127.0.0.1';
$DB_PORT = (int)(getenv('TT_DB_PORT') ?: 3306);
$DB_NAME = getenv('TT_DB_NAME') ?: 'tt_reclamations';
$DB_USER = getenv('TT_DB_USER') ?: 'root';
$DB_PASS = getenv('TT_DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(503);
    exit('Connexion indisponible. Vérifiez la configuration de la base de données.');
}
