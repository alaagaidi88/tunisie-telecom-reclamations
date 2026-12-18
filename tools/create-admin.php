<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../config/database.php';
$email = $argv[1] ?? '';
$password = getenv('TT_ADMIN_PASSWORD') ?: '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
    fwrite(STDERR, "Pass a valid email and set TT_ADMIN_PASSWORD (12+ characters).\n");
    exit(1);
}
$pdo->prepare("INSERT INTO users (nom, prenom, email, password, telephone, role)
    VALUES ('Admin', 'Support', ?, ?, '00000000', 'admin')")
    ->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
echo "Administrator created.\n";
