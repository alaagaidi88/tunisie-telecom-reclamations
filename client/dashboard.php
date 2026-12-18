<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('client');
$clientId = $_SESSION['user_id'];
$pageTitle = 'Tableau de bord';

$stmt = $pdo->prepare("SELECT * FROM reclamations WHERE client_id = ? ORDER BY date_creation DESC");
$stmt->execute([$clientId]);
$reclamations = $stmt->fetchAll();

$total = count($reclamations);
$ouverts = count(array_filter($reclamations, fn($r) => !in_array($r['statut'], ['Fermée', 'Rejetée'])));
$resolus = count(array_filter($reclamations, fn($r) => $r['statut'] === 'Résolue'));
$fermes = count(array_filter($reclamations, fn($r) => $r['statut'] === 'Fermée'));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card spectrum-top">
        <div class="stat-label">Total réclamations</div>
        <div class="stat-value"><?= $total ?></div>
        <div class="stat-sub">Depuis la création du compte</div>
    </div>
    <div class="stat-card spectrum-top">
        <div class="stat-label">En cours de traitement</div>
        <div class="stat-value"><?= $ouverts ?></div>
        <div class="stat-sub">Tickets non clôturés</div>
    </div>
    <div class="stat-card spectrum-top">
        <div class="stat-label">Résolues</div>
        <div class="stat-value"><?= $resolus ?></div>
        <div class="stat-sub">En attente de clôture</div>
    </div>
    <div class="stat-card spectrum-top">
        <div class="stat-label">Fermées</div>
        <div class="stat-value"><?= $fermes ?></div>
        <div class="stat-sub">Tickets clôturés</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Dernières réclamations</h3>
        <a href="<?= BASE_URL ?>/client/nouvelle_reclamation.php" class="btn btn-primary btn-sm">+ Nouvelle réclamation</a>
    </div>

    <?php if (empty($reclamations)): ?>
        <div class="empty-state">
            <div class="icon">📭</div>
            <h4>Aucune réclamation pour le moment</h4>
            <p>Signalez votre première panne en quelques clics.</p>
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Référence</th><th>Type</th><th>Objet</th><th>Priorité</th><th>Statut</th><th>Créée le</th><th></th></tr></thead>
            <tbody>
            <?php foreach (array_slice($reclamations, 0, 8) as $r): ?>
                <tr>
                    <td class="ref-code"><?= e($r['reference']) ?></td>
                    <td><?= e($r['type_panne']) ?></td>
                    <td><?= e($r['objet']) ?></td>
                    <td><span class="badge <?= prioriteClass($r['priorite']) ?>"><?= e($r['priorite']) ?></span></td>
                    <td><span class="badge <?= statutClass($r['statut']) ?>"><?= e($r['statut']) ?></span></td>
                    <td class="text-muted text-sm"><?= formatDate($r['date_creation']) ?></td>
                    <td><a href="<?= BASE_URL ?>/client/reclamation_detail.php?id=<?= $r['id'] ?>" class="btn btn-outline btn-sm">Détails</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
