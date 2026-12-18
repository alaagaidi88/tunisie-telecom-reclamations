<?php
require_once __DIR__ . '/includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
session_unset();
session_destroy();
header('Location: ' . BASE_URL . '/login.php');
exit;
