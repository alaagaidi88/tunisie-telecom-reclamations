<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');
$pageTitle = 'Tableau de bord';

/* --- Compteurs globaux --- */
$total = $pdo->query("SELECT COUNT(*) n FROM reclamations")->fetch()['n'];
$today = $pdo->query("SELECT COUNT(*) n FROM reclamations WHERE DATE(date_creation) = CURDATE()")->fetch()['n'];
$thisMonth = $pdo->query("SELECT COUNT(*) n FROM reclamations WHERE MONTH(date_creation) = MONTH(CURDATE()) AND YEAR(date_creation) = YEAR(CURDATE())")->fetch()['n'];
$ouverts = $pdo->query("SELECT COUNT(*) n FROM reclamations WHERE statut NOT IN ('Fermée','Rejetée')")->fetch()['n'];
$fermes = $pdo->query("SELECT COUNT(*) n FROM reclamations WHERE statut = 'Fermée'")->fetch()['n'];

/* --- Taux de résolution : résolues+fermées / total --- */
$resoluesOuFermees = $pdo->query("SELECT COUNT(*) n FROM reclamations WHERE statut IN ('Résolue','Fermée')")->fetch()['n'];
$tauxResolution = $total > 0 ? round(($resoluesOuFermees / $total) * 100) : 0;

/* --- Temps moyen de résolution (création -> Fermée), en heures --- */
$tmr = $pdo->query("SELECT AVG(TIMESTAMPDIFF(HOUR, date_creation, date_modification)) t
                     FROM reclamations WHERE statut = 'Fermée' AND date_modification IS NOT NULL")->fetch()['t'];
$tempsMoyen = $tmr ? round($tmr, 1) : 0;

/* --- Taux de satisfaction --- */
$satisf = $pdo->query("SELECT AVG(satisfaction) s, COUNT(*) n FROM reclamations WHERE satisfaction IS NOT NULL")->fetch();
$tauxSatisfaction = $satisf['n'] > 0 ? round(($satisf['s'] / 5) * 100) : 0;

/* --- Réclamations par type --- */
$parType = $pdo->query("SELECT type_panne, COUNT(*) n FROM reclamations GROUP BY type_panne ORDER BY n DESC")->fetchAll();
$maxType = max(array_column($parType, 'n') ?: [1]);

/* --- Réclamations par gouvernorat (top 8) --- */
$parGouv = $pdo->query("SELECT gouvernorat, COUNT(*) n FROM reclamations GROUP BY gouvernorat ORDER BY n DESC LIMIT 8")->fetchAll();
$maxGouv = max(array_column($parGouv, 'n') ?: [1]);

/* --- Interventions par technicien --- */
$parTech = $pdo->query("SELECT CONCAT(u.prenom,' ',u.nom) AS nom, COUNT(r.id) n
                         FROM techniciens t JOIN users u ON u.id = t.user_id
                         LEFT JOIN reclamations r ON r.technicien_id = t.id
                         GROUP BY t.id ORDER BY n DESC LIMIT 8")->fetchAll();
$maxTech = max(array_column($parTech, 'n') ?: [1]);

/* --- Dernières réclamations non traitées --- */
$recentes = $pdo->query("SELECT * FROM reclamations WHERE statut = 'Nouvelle' ORDER BY date_creation DESC LIMIT 6")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card spectrum-top"><div class="stat-label">Total réclamations</div><div class="stat-value"><?= $total ?></div></div>
    <div class="stat-card spectrum-top"><div class="stat-label">Aujourd'hui</div><div class="stat-value"><?= $today ?></div></div>
    <div class="stat-card spectrum-top"><div class="stat-label">Ce mois-ci</div><div class="stat-value"><?= $thisMonth ?></div></div>
    <div class="stat-card spectrum-top"><div class="stat-label">Tickets ouverts</div><div class="stat-value"><?= $ouverts ?></div></div>
    <div class="stat-card spectrum-top"><div class="stat-label">Tickets fermés</div><div class="stat-value"><?= $fermes ?></div></div>
    <div class="stat-card spectrum-top"><div class="stat-label">Taux de résolution</div><div class="stat-value"><?= $tauxResolution ?>%</div></div>
    <div class="stat-card spectrum-top"><div class="stat-label">Temps moyen résolution</div><div class="stat-value"><?= $tempsMoyen ?>h</div></div>
    <div class="stat-card spectrum-top"><div class="stat-label">Satisfaction client</div><div class="stat-value"><?= $tauxSatisfaction ?>%</div><div class="stat-sub"><?= $satisf['n'] ?> avis reçus</div></div>
</div>

<div class="two-col">
    <div>
        <div class="card">
            <div class="card-header"><h3>Réclamations par type de panne</h3></div>
            <?php foreach ($parType as $t): ?>
                <div class="bar-row">
                    <div class="bar-label"><?= e($t['type_panne']) ?></div>
                    <div class="bar-track"><div class="bar-fill" style="width:<?= ($t['n'] / $maxType) * 100 ?>%"></div></div>
                    <div class="bar-value"><?= $t['n'] ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-header"><h3>Réclamations par gouvernorat</h3></div>
            <?php foreach ($parGouv as $g): ?>
                <div class="bar-row">
                    <div class="bar-label"><?= e($g['gouvernorat']) ?></div>
                    <div class="bar-track"><div class="bar-fill" style="width:<?= ($g['n'] / $maxGouv) * 100 ?>%"></div></div>
                    <div class="bar-value"><?= $g['n'] ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-header"><h3>Interventions par technicien</h3></div>
            <?php if (empty($parTech)): ?><p class="text-muted text-sm">Aucun technicien enregistré.</p><?php endif; ?>
            <?php foreach ($parTech as $t): ?>
                <div class="bar-row">
                    <div class="bar-label"><?= e($t['nom']) ?></div>
                    <div class="bar-track"><div class="bar-fill" style="width:<?= ($t['n'] / $maxTech) * 100 ?>%"></div></div>
                    <div class="bar-value"><?= $t['n'] ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Nouvelles réclamations</h3></div>
        <?php if (empty($recentes)): ?>
            <div class="empty-state"><div class="icon">✅</div><p>Aucune réclamation en attente de traitement.</p></div>
        <?php endif; ?>
        <?php foreach ($recentes as $r): ?>
            <a href="<?= BASE_URL ?>/admin/reclamation_detail.php?id=<?= $r['id'] ?>" class="notif-item">
                <div class="notif-dot"></div>
                <div>
                    <div class="notif-text"><strong><?= e($r['reference']) ?></strong> — <?= e($r['objet']) ?></div>
                    <div class="notif-time"><?= e($r['type_panne']) ?> · <?= e($r['gouvernorat']) ?> · <?= formatDate($r['date_creation']) ?></div>
                </div>
            </a>
        <?php endforeach; ?>
        <a href="<?= BASE_URL ?>/admin/reclamations.php" class="btn btn-outline btn-sm w-full mt-16">Voir toutes les réclamations</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
