<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('client');
$clientId = $_SESSION['user_id'];

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM reclamations WHERE id = ? AND client_id = ?");
$stmt->execute([$id, $clientId]);
$r = $stmt->fetch();
if (!$r) { header('Location: ' . BASE_URL . '/client/mes_reclamations.php'); exit; }

$pageTitle = 'Réclamation ' . $r['reference'];

/* Clôture par le client avec note de satisfaction */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cloturer') {
    $note = (int)($_POST['satisfaction'] ?? 0);
    if ($note >= 1 && $note <= 5 && $r['statut'] === 'Résolue') {
        $pdo->prepare("UPDATE reclamations SET satisfaction = ? WHERE id = ?")->execute([$note, $id]);
        changerStatut($pdo, $id, 'Fermée', $clientId, "Ticket clôturé par le client — satisfaction : {$note}/5");
        header('Location: ' . BASE_URL . '/client/reclamation_detail.php?id=' . $id);
        exit;
    }
}

// Intervention associée (si affectée)
$intervention = null;
if ($r['technicien_id']) {
    $it = $pdo->prepare("SELECT i.*, u.nom AS tech_nom, u.prenom AS tech_prenom FROM interventions i
                          JOIN techniciens t ON t.id = i.technicien_id
                          JOIN users u ON u.id = t.user_id
                          WHERE i.reclamation_id = ? ORDER BY i.id DESC LIMIT 1");
    $it->execute([$id]);
    $intervention = $it->fetch();
}

// Historique
$hist = $pdo->prepare("SELECT h.*, u.nom, u.prenom FROM historique_statuts h
                        JOIN users u ON u.id = h.modifie_par
                        WHERE h.reclamation_id = ? ORDER BY h.date_changement ASC");
$hist->execute([$id]);
$historique = $hist->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<?php if (isset($_GET['cree'])): ?>
    <div class="alert alert-success">Votre réclamation a bien été enregistrée sous la référence <strong><?= e($r['reference']) ?></strong>. Vous recevrez une notification à chaque étape.</div>
<?php endif; ?>

<div class="two-col">
    <div>
        <div class="card">
            <div class="card-header">
                <h3><?= e($r['objet']) ?></h3>
                <span class="badge <?= statutClass($r['statut']) ?>"><?= e($r['statut']) ?></span>
            </div>
            <p class="text-sm text-muted mb-16">Référence <strong><?= e($r['reference']) ?></strong> · Créée le <?= formatDate($r['date_creation']) ?></p>

            <p class="mb-16"><?= nl2br(e($r['description'])) ?></p>

            <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:0;">
                <div><span class="text-muted text-sm">Type</span><br><strong><?= e($r['type_panne']) ?></strong></div>
                <div><span class="text-muted text-sm">Priorité</span><br><span class="badge <?= prioriteClass($r['priorite']) ?>"><?= e($r['priorite']) ?></span></div>
                <div><span class="text-muted text-sm">Gouvernorat</span><br><strong><?= e($r['gouvernorat']) ?></strong></div>
                <div><span class="text-muted text-sm">N° de ligne</span><br><strong><?= e($r['numero_ligne']) ?></strong></div>
            </div>

            <?php if ($r['photo']): ?>
                <div class="mt-16">
                    <span class="text-muted text-sm">Photo jointe</span><br>
                    <img class="preview-thumb" src="<?= BASE_URL ?>/uploads/reclamations/<?= e($r['photo']) ?>">
                </div>
            <?php endif; ?>
        </div>

        <?php if ($intervention): ?>
        <div class="card">
            <div class="card-header"><h3>Intervention technique</h3></div>
            <p class="text-sm mb-8">Technicien assigné : <strong><?= e($intervention['tech_prenom'] . ' ' . $intervention['tech_nom']) ?></strong></p>
            <?php if ($intervention['commentaire']): ?><p class="text-sm mb-8"><strong>Commentaire :</strong> <?= nl2br(e($intervention['commentaire'])) ?></p><?php endif; ?>
            <?php if ($intervention['rapport']): ?><p class="text-sm mb-8"><strong>Rapport d'intervention :</strong> <?= nl2br(e($intervention['rapport'])) ?></p><?php endif; ?>

            <div class="flex gap-12 mt-16">
                <?php if ($intervention['photo_avant']): ?>
                    <div><span class="text-muted text-sm">Avant</span><img class="preview-thumb" src="<?= BASE_URL ?>/uploads/interventions/<?= e($intervention['photo_avant']) ?>"></div>
                <?php endif; ?>
                <?php if ($intervention['photo_apres']): ?>
                    <div><span class="text-muted text-sm">Après</span><img class="preview-thumb" src="<?= BASE_URL ?>/uploads/interventions/<?= e($intervention['photo_apres']) ?>"></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($r['statut'] === 'Résolue'): ?>
        <div class="card">
            <div class="card-header"><h3>Confirmer la résolution</h3></div>
            <p class="text-sm text-muted mb-16">Votre panne a été marquée comme résolue par le technicien. Merci de confirmer et d'évaluer l'intervention pour clôturer le ticket.</p>
            <form method="POST"><?= csrfField() ?>
                <input type="hidden" name="action" value="cloturer">
                <div class="form-group">
                    <label>Note de satisfaction</label>
                    <select name="satisfaction" required>
                        <option value="5">★★★★★ Excellent</option>
                        <option value="4">★★★★ Très bien</option>
                        <option value="3">★★★ Correct</option>
                        <option value="2">★★ Insuffisant</option>
                        <option value="1">★ Mauvais</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Confirmer et clôturer le ticket</button>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header"><h3>Suivi du ticket</h3></div>
        <div class="timeline">
            <?php foreach (array_reverse($historique) as $h): ?>
                <div class="timeline-item">
                    <div class="t-title"><?= e($h['nouveau_statut']) ?></div>
                    <div class="t-meta"><?= formatDate($h['date_changement']) ?> — <?= e($h['prenom'] . ' ' . $h['nom']) ?></div>
                    <?php if ($h['commentaire']): ?><div class="t-comment"><?= e($h['commentaire']) ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
