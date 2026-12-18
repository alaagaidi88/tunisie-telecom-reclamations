<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');
$pageTitle = 'Historique complet';

$sql = "SELECT h.*, r.reference, r.objet, CONCAT(u.prenom,' ',u.nom) AS auteur
        FROM historique_statuts h
        JOIN reclamations r ON r.id = h.reclamation_id
        JOIN users u ON u.id = h.modifie_par
        ORDER BY h.date_changement DESC
        LIMIT 200";
$historique = $pdo->query($sql)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header"><h3>Historique de tous les mouvements de tickets</h3></div>
    <?php if (empty($historique)): ?>
        <div class="empty-state"><div class="icon">🗂️</div><h4>Aucun historique pour le moment</h4></div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Référence</th><th>Objet</th><th>Ancien statut</th><th>Nouveau statut</th><th>Modifié par</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($historique as $h): ?>
                <tr>
                    <td class="ref-code"><?= e($h['reference']) ?></td>
                    <td><?= e($h['objet']) ?></td>
                    <td><?= $h['ancien_statut'] ? '<span class="badge '.statutClass($h['ancien_statut']).'">'.e($h['ancien_statut']).'</span>' : '—' ?></td>
                    <td><span class="badge <?= statutClass($h['nouveau_statut']) ?>"><?= e($h['nouveau_statut']) ?></span></td>
                    <td><?= e($h['auteur']) ?></td>
                    <td class="text-muted text-sm"><?= formatDate($h['date_changement']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="text-muted text-sm mt-16">Les 200 mouvements les plus récents sont affichés.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
