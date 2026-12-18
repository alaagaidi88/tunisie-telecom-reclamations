<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');
$pageTitle = 'Utilisateurs';

if (isset($_POST['toggle'])) {
    $uid = (int)$_POST['toggle'];
    $stmt = $pdo->prepare("SELECT statut FROM users WHERE id = ? AND role = 'client'");
    $stmt->execute([$uid]);
    $u = $stmt->fetch();
    if ($u) {
        $nouveau = $u['statut'] === 'actif' ? 'inactif' : 'actif';
        $pdo->prepare("UPDATE users SET statut = ? WHERE id = ?")->execute([$nouveau, $uid]);
    }
    header('Location: ' . BASE_URL . '/admin/utilisateurs.php');
    exit;
}

$recherche = trim($_GET['q'] ?? '');
$sql = "SELECT u.*, (SELECT COUNT(*) FROM reclamations r WHERE r.client_id = u.id) AS nb_reclamations
        FROM users u WHERE u.role = 'client'";
$params = [];
if ($recherche) {
    $sql .= " AND (u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)";
    $like = "%{$recherche}%";
    $params = [$like, $like, $like];
}
$sql .= " ORDER BY u.date_creation DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$clients = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="text" name="q" placeholder="Rechercher un client (nom, e-mail)..." value="<?= e($recherche) ?>" style="min-width:280px;">
        <button class="btn btn-outline btn-sm" type="submit">Rechercher</button>
    </form>

    <?php if (empty($clients)): ?>
        <div class="empty-state"><div class="icon">👤</div><h4>Aucun client trouvé</h4></div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Client</th><th>E-mail</th><th>Téléphone</th><th>Réclamations</th><th>Inscrit le</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($clients as $c): ?>
                <tr>
                    <td><?= e($c['prenom'] . ' ' . $c['nom']) ?></td>
                    <td><?= e($c['email']) ?></td>
                    <td><?= e($c['telephone']) ?></td>
                    <td><?= $c['nb_reclamations'] ?></td>
                    <td class="text-muted text-sm"><?= formatDate($c['date_creation']) ?></td>
                    <td><span class="badge <?= $c['statut']==='actif'?'badge-green':'badge-red' ?>"><?= e(ucfirst($c['statut'])) ?></span></td>
                    <td><form method="POST"><?= csrfField() ?><button name="toggle" value="<?= $c['id'] ?>" class="btn btn-outline btn-sm" data-confirm="Confirmer le changement de statut de ce compte ?"><?= $c['statut']==='actif'?'Désactiver':'Activer' ?></button></form></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
