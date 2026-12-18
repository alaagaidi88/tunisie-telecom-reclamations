<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('client');
$clientId = $_SESSION['user_id'];
$pageTitle = 'Notifications';

// Marquer tout comme lu à l'ouverture de la page
$pdo->prepare("UPDATE notifications SET lu = 1 WHERE user_id = ?")->execute([$clientId]);

$stmt = $pdo->prepare("SELECT n.*, r.reference FROM notifications n
                        LEFT JOIN reclamations r ON r.id = n.reclamation_id
                        WHERE n.user_id = ? ORDER BY n.date_creation DESC");
$stmt->execute([$clientId]);
$notifications = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <?php if (empty($notifications)): ?>
        <div class="empty-state">
            <div class="icon">🔔</div>
            <h4>Aucune notification</h4>
            <p>Vous serez averti ici à chaque mise à jour de vos réclamations.</p>
        </div>
    <?php else: ?>
        <?php foreach ($notifications as $n): ?>
            <a href="<?= $n['reclamation_id'] ? BASE_URL . '/client/reclamation_detail.php?id=' . $n['reclamation_id'] : '#' ?>" class="notif-item">
                <div class="notif-dot read"></div>
                <div>
                    <div class="notif-text"><?= e($n['message']) ?> <?php if ($n['reference']): ?><span class="ref-code"><?= e($n['reference']) ?></span><?php endif; ?></div>
                    <div class="notif-time"><?= formatDate($n['date_creation']) ?></div>
                </div>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
