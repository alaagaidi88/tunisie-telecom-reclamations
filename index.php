<?php
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    switch (currentRole()) {
        case 'admin':      header('Location: ' . BASE_URL . '/admin/dashboard.php'); break;
        case 'technicien': header('Location: ' . BASE_URL . '/technicien/dashboard.php'); break;
        default:           header('Location: ' . BASE_URL . '/client/dashboard.php');
    }
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit;
