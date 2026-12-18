<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('technicien');
$technicienId = $_SESSION['technicien_id'];
$pageTitle = 'Mes interventions';

// Marquer les notifications comme lues
$pdo->prepare("UPDATE notifications SET lu = 1 WHERE user_id = ?")->execute([$_SESSION['user_id']]);

$statutFiltre = $_GET['acceptation'] ?? '';

$sql = "SELECT i.*, r.reference, r.objet, r.type_panne, r.priorite, r.statut AS statut_reclamation,
               r.adresse, r.gouvernorat, r.description, r.numero_ligne, r.photo, r.date_creation
        FROM interventions i JOIN reclamations r ON r.id = i.reclamation_id
        WHERE i.technicien_id = ?";
$params = [$technicienId];

if ($statutFiltre && in_array($statutFiltre, ['en_attente','acceptée','refusée'])) {
    $sql .= " AND i.statut_acceptation = ?";
    $params[] = $statutFiltre;
}
$sql .= " ORDER BY FIELD(r.priorite,'Critique','Élevée','Moyenne','Faible'), i.date_affectation DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$interventions = $stmt->fetchAll();

$totalActives = count(array_filter($interventions, fn($i) => $i['statut_acceptation'] !== 'refusée' && !in_array($i['statut_reclamation'], ['Fermée','Rejetée'])));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);">
    <div class="stat-card spectrum-top"><div class="stat-label">Interventions actives</div><div class="stat-value"><?= $totalActives ?></div></div>
    <div class="stat-card spectrum-top"><div class="stat-label">En attente d'acceptation</div><div class="stat-value"><?= count(array_filter($interventions, fn($i)=>$i['statut_acceptation']==='en_attente')) ?></div></div>
    <div class="stat-card spectrum-top"><div class="stat-label">Total assignées</div><div class="stat-value"><?= count($interventions) ?></div></div>
</div>

<div class="card">
    <form method="GET" class="filter-bar">
        <select name="acceptation" onchange="this.form.submit()">
            <option value="">Toutes</option>
            <option value="en_attente" <?= $statutFiltre==='en_attente'?'selected':'' ?>>En attente d'acceptation</option>
            <option value="acceptée" <?= $statutFiltre==='acceptée'?'selected':'' ?>>Acceptées</option>
            <option value="refusée" <?= $statutFiltre==='refusée'?'selected':'' ?>>Refusées</option>
        </select>
    </form>

    <?php if (empty($interventions)): ?>
        <div class="empty-state"><div class="icon">🧰</div><h4>Aucune intervention</h4><p>Vous n'avez pas encore d'intervention affectée.</p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Référence</th><th>Type</th><th>Objet</th><th>Priorité</th><th>Acceptation</th><th>Statut ticket</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($interventions as $i): ?>
                <tr>
                    <td class="ref-code"><?= e($i['reference']) ?></td>
                    <td><?= e($i['type_panne']) ?></td>
                    <td><?= e($i['objet']) ?></td>
                    <td><span class="badge <?= prioriteClass($i['priorite']) ?>"><?= e($i['priorite']) ?></span></td>
                    <td><span class="badge <?= $i['statut_acceptation']==='acceptée'?'badge-green':($i['statut_acceptation']==='refusée'?'badge-red':'badge-yellow') ?>"><?= e(ucfirst($i['statut_acceptation'])) ?></span></td>
                    <td><span class="badge <?= statutClass($i['statut_reclamation']) ?>"><?= e($i['statut_reclamation']) ?></span></td>
                    <td><a href="<?= BASE_URL ?>/technicien/intervention_detail.php?id=<?= $i['id'] ?>" class="btn btn-outline btn-sm">Ouvrir</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
