<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');
$pageTitle = 'Réclamations';

/* --- Filtres --- */
$statutFiltre = $_GET['statut'] ?? '';
$typeFiltre = $_GET['type'] ?? '';
$prioriteFiltre = $_GET['priorite'] ?? '';
$gouvFiltre = $_GET['gouvernorat'] ?? '';

$sql = "SELECT r.*, CONCAT(u.prenom,' ',u.nom) AS client_nom FROM reclamations r
        JOIN users u ON u.id = r.client_id WHERE 1=1";
$params = [];

if ($statutFiltre && in_array($statutFiltre, statutsPossibles())) { $sql .= " AND r.statut = ?"; $params[] = $statutFiltre; }
if ($typeFiltre && in_array($typeFiltre, typesPanne())) { $sql .= " AND r.type_panne = ?"; $params[] = $typeFiltre; }
if ($prioriteFiltre && in_array($prioriteFiltre, niveauxUrgence())) { $sql .= " AND r.priorite = ?"; $params[] = $prioriteFiltre; }
if ($gouvFiltre && in_array($gouvFiltre, gouvernorats())) { $sql .= " AND r.gouvernorat = ?"; $params[] = $gouvFiltre; }

$sql .= " ORDER BY FIELD(r.priorite,'Critique','Élevée','Moyenne','Faible'), r.date_creation DESC";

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
        <select name="priorite" onchange="this.form.submit()">
            <option value="">Toutes priorités</option>
            <?php foreach (niveauxUrgence() as $p): ?>
                <option value="<?= e($p) ?>" <?= $prioriteFiltre === $p ? 'selected' : '' ?>><?= e($p) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="type" onchange="this.form.submit()">
            <option value="">Tous les types</option>
            <?php foreach (typesPanne() as $t): ?>
                <option value="<?= e($t) ?>" <?= $typeFiltre === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="gouvernorat" onchange="this.form.submit()">
            <option value="">Tous les gouvernorats</option>
            <?php foreach (gouvernorats() as $g): ?>
                <option value="<?= e($g) ?>" <?= $gouvFiltre === $g ? 'selected' : '' ?>><?= e($g) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($statutFiltre || $typeFiltre || $prioriteFiltre || $gouvFiltre): ?>
            <a href="<?= BASE_URL ?>/admin/reclamations.php" class="btn btn-outline btn-sm">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <?php if (empty($reclamations)): ?>
        <div class="empty-state"><div class="icon">🔍</div><h4>Aucun résultat</h4></div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Référence</th><th>Client</th><th>Type</th><th>Gouvernorat</th><th>Priorité</th><th>Statut</th><th>Créée le</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($reclamations as $r): ?>
                <tr>
                    <td class="ref-code"><?= e($r['reference']) ?></td>
                    <td><?= e($r['client_nom']) ?></td>
                    <td><?= e($r['type_panne']) ?></td>
                    <td><?= e($r['gouvernorat']) ?></td>
                    <td><span class="badge <?= prioriteClass($r['priorite']) ?>"><?= e($r['priorite']) ?></span></td>
                    <td><span class="badge <?= statutClass($r['statut']) ?>"><?= e($r['statut']) ?></span></td>
                    <td class="text-muted text-sm"><?= formatDate($r['date_creation']) ?></td>
                    <td><a href="<?= BASE_URL ?>/admin/reclamation_detail.php?id=<?= $r['id'] ?>" class="btn btn-outline btn-sm">Gérer</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
