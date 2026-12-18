<?php
/**
 * En-tête d'application : sidebar + topbar
 * Variable attendue : $pageTitle (string)
 */
$role = currentRole();
$nbNotif = isLoggedIn() ? nbNotificationsNonLues($pdo, $_SESSION['user_id']) : 0;

$menus = [
    'client' => [
        ['label' => 'Tableau de bord', 'url' => '/client/dashboard.php', 'color' => 'var(--tt-teal)'],
        ['label' => 'Nouvelle réclamation', 'url' => '/client/nouvelle_reclamation.php', 'color' => 'var(--tt-orange)'],
        ['label' => 'Mes réclamations', 'url' => '/client/mes_reclamations.php', 'color' => 'var(--tt-blue)'],
        ['label' => 'Notifications', 'url' => '/client/notifications.php', 'color' => 'var(--tt-magenta)'],
    ],
    'admin' => [
        ['label' => 'Tableau de bord', 'url' => '/admin/dashboard.php', 'color' => 'var(--tt-teal)'],
        ['label' => 'Réclamations', 'url' => '/admin/reclamations.php', 'color' => 'var(--tt-orange)'],
        ['label' => 'Techniciens', 'url' => '/admin/techniciens.php', 'color' => 'var(--tt-green)'],
        ['label' => 'Utilisateurs', 'url' => '/admin/utilisateurs.php', 'color' => 'var(--tt-purple)'],
        ['label' => 'Historique', 'url' => '/admin/historique.php', 'color' => 'var(--tt-blue)'],
    ],
    'technicien' => [
        ['label' => 'Mes interventions', 'url' => '/technicien/dashboard.php', 'color' => 'var(--tt-teal)'],
    ],
];

$currentUri = $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'Tunisie Telecom') ?> — Réclamations & Interventions</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="logo-mark on-dark">
            <img src="<?= BASE_URL ?>/assets/img/logo-tt.png" alt="Tunisie Telecom" class="logo-img" onerror="this.style.display='none'">
            <span>Réclamations</span>
        </div>
        <nav>
            <div class="nav-section-label">Menu</div>
            <?php foreach ($menus[$role] ?? [] as $item): ?>
                <a class="nav-link <?= (strpos($currentUri, $item['url']) !== false) ? 'active' : '' ?>"
                   href="<?= BASE_URL . $item['url'] ?>">
                    <span class="dot" style="background: <?= $item['color'] ?>"></span>
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            Tunisie Telecom<br>Plateforme interne — 2026
        </div>
    </aside>

    <div class="main-col">
        <header class="topbar">
            <h1><?= e($pageTitle ?? '') ?></h1>
            <div class="topbar-right">
                <a class="notif-bell" href="<?= BASE_URL ?>/<?= $role === 'client' ? 'client/notifications.php' : ($role === 'admin' ? 'admin/dashboard.php' : 'technicien/dashboard.php') ?>" title="Notifications">
                    🔔
                    <?php if ($nbNotif > 0): ?><span class="badge-count"><?= $nbNotif ?></span><?php endif; ?>
                </a>
                <div class="user-chip">
                    <div class="avatar"><?= e(strtoupper(substr($_SESSION['prenom'] ?? '?', 0, 1))) ?></div>
                    <div>
                        <div style="font-size:0.86rem;font-weight:600;"><?= e(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')) ?></div>
                        <div class="role-tag"><?= e(ucfirst($role ?? '')) ?></div>
                    </div>
                </div>
                <form method="POST" style="display:inline" action="<?= BASE_URL ?>/logout.php"><?= csrfField() ?><button type="submit" class="btn btn-outline btn-sm" data-confirm="Se déconnecter ?">Déconnexion</button></form>
            </div>
        </header>
        <main class="content">
