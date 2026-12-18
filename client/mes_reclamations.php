<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('client');
$clientId = $_SESSION['user_id'];
$pageTitle = 'Mes réclamations';

$statutFiltre = $_GET['statut'] ?? '';
$typeFiltre = $_GET['type'] ?? '';

$sql = "SELECT * FROM reclamations WHERE client_id = ?";
$params = [$clientId];

if ($statutFiltre && in_array($statutFiltre, statutsPossibles())) {
    $sql .= " AND statut = ?";
    $params[] = $statutFiltre;
}
if ($typeFiltre && in_array($typeFiltre, typesPanne())) {
    $sql .= " AND type_panne = ?";
    $params[] = $typeFiltre;
}
$sql .= " ORDER BY date_creation DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reclamations = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <form method="GET" class="filter-bar">
        <select name="statut" onchange="this.form.submit()">
            <option value="">Tous les statuts</option>
            <?php foreach (statutsPossibles() as $s): ?>
                <option value="<?= e($s) ?>" <?= $statutFiltre === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="type" onchange="this.form.submit()">
            <option value="">Tous les types</option>
            <?php foreach (typesPanne() as $t): ?>
                <option value="<?= e($t) ?>" <?= $typeFiltre === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
        <a href="<?= BASE_URL ?>/client/nouvelle_reclamation.php" class="btn btn-primary btn-sm" style="margin-left:auto;">+ Nouvelle réclamation</a>
    </form>

    <?php if (empty($reclamations)): ?>
        <div class="empty-state">
            <div class="icon">🔍</div>
            <h4>Aucun résultat</h4>
            <p>Aucune réclamation ne correspond à ces filtres.</p>
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Référence</th><th>Type</th><th>Objet</th><th>Gouvernorat</th><th>Priorité</th><th>Statut</th><th>Créée le</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($reclamations as $r): ?>
                <tr>
                    <td class="ref-code"><?= e($r['reference']) ?></td>
                    <td><?= e($r['type_panne']) ?></td>
                    <td><?= e($r['objet']) ?></td>
                    <td><?= e($r['gouvernorat']) ?></td>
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
