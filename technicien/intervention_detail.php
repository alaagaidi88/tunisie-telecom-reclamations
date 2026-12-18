<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('technicien');
$technicienId = $_SESSION['technicien_id'];
$userId = $_SESSION['user_id'];

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT i.*, r.* , i.id AS intervention_id, r.id AS reclamation_id
                        FROM interventions i JOIN reclamations r ON r.id = i.reclamation_id
                        WHERE i.id = ? AND i.technicien_id = ?");
$stmt->execute([$id, $technicienId]);
$data = $stmt->fetch();
if (!$data) { header('Location: ' . BASE_URL . '/technicien/dashboard.php'); exit; }

$pageTitle = 'Intervention ' . $data['reference'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* --- Accepter --- */
    if ($action === 'accepter') {
        $pdo->prepare("UPDATE interventions SET statut_acceptation = 'acceptée', date_acceptation = NOW() WHERE id = ?")->execute([$id]);
        changerStatut($pdo, $data['reclamation_id'], 'En cours', $userId, "Intervention acceptée par le technicien");
        $message = "Intervention acceptée. Le statut du ticket est passé à « En cours ».";
    }

    /* --- Refuser --- */
    if ($action === 'refuser') {
        $motif = trim($_POST['motif_refus'] ?? '');
        $pdo->prepare("UPDATE interventions SET statut_acceptation = 'refusée', motif_refus = ? WHERE id = ?")->execute([$motif, $id]);
        changerStatut($pdo, $data['reclamation_id'], 'En attente', $userId, "Intervention refusée par le technicien : {$motif}");
        // Notifier les admins pour réaffectation
        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
        foreach ($admins as $a) {
            creerNotification($pdo, $a['id'], $data['reclamation_id'], "Intervention refusée sur {$data['reference']} — réaffectation nécessaire");
        }
        $message = "Intervention refusée. L'administrateur a été notifié pour réaffectation.";
    }

    /* --- Ajouter commentaire / photos / rapport --- */
    if ($action === 'maj') {
        $commentaire = trim($_POST['commentaire'] ?? '');
        $rapport = trim($_POST['rapport'] ?? '');

        $champs = [];
        $valeurs = [];
        if ($commentaire !== '') { $champs[] = 'commentaire = ?'; $valeurs[] = $commentaire; }
        if ($rapport !== '') { $champs[] = 'rapport = ?'; $valeurs[] = $rapport; }

        $photoAvant = uploadPhoto($_FILES['photo_avant'] ?? [], 'interventions');
        if ($photoAvant) { $champs[] = 'photo_avant = ?'; $valeurs[] = $photoAvant; }
        $photoApres = uploadPhoto($_FILES['photo_apres'] ?? [], 'interventions');
        if ($photoApres) { $champs[] = 'photo_apres = ?'; $valeurs[] = $photoApres; }

        if (!empty($champs)) {
            $valeurs[] = $id;
            $pdo->prepare("UPDATE interventions SET " . implode(', ', $champs) . " WHERE id = ?")->execute($valeurs);
            $message = "Informations de l'intervention mises à jour.";
        }
    }

    /* --- Clôturer (marquer résolue) --- */
    if ($action === 'cloturer') {
        $pdo->prepare("UPDATE interventions SET date_cloture = NOW() WHERE id = ?")->execute([$id]);
        changerStatut($pdo, $data['reclamation_id'], 'Résolue', $userId, "Intervention clôturée par le technicien — en attente de confirmation du client");
        $message = "Intervention marquée comme résolue. Le client va recevoir une notification pour confirmer.";
    }

    // recharger
    $stmt->execute([$id, $technicienId]);
    $data = $stmt->fetch();
}

require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>

<div class="two-col">
    <div>
        <div class="card">
            <div class="card-header">
                <h3><?= e($data['objet']) ?></h3>
                <span class="badge <?= statutClass($data['statut']) ?>"><?= e($data['statut']) ?></span>
            </div>
            <p class="text-sm text-muted mb-16">Réf. <strong><?= e($data['reference']) ?></strong> · <?= formatDate($data['date_creation']) ?></p>
            <p class="mb-16"><?= nl2br(e($data['description'])) ?></p>

            <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:0;">
                <div><span class="text-muted text-sm">Type</span><br><strong><?= e($data['type_panne']) ?></strong></div>
                <div><span class="text-muted text-sm">Priorité</span><br><span class="badge <?= prioriteClass($data['priorite']) ?>"><?= e($data['priorite']) ?></span></div>
                <div><span class="text-muted text-sm">Adresse</span><br><strong><?= e($data['adresse']) ?>, <?= e($data['gouvernorat']) ?></strong></div>
                <div><span class="text-muted text-sm">N° de ligne</span><br><strong><?= e($data['numero_ligne']) ?></strong></div>
            </div>

            <?php if ($data['photo']): ?>
                <div class="mt-16"><span class="text-muted text-sm">Photo du client</span><br>
                <img class="preview-thumb" src="<?= BASE_URL ?>/uploads/reclamations/<?= e($data['photo']) ?>"></div>
            <?php endif; ?>
        </div>

        <?php if ($data['statut_acceptation'] === 'en_attente'): ?>
        <div class="card">
            <div class="card-header"><h3>Acceptation de l'intervention</h3></div>
            <div class="flex gap-12">
                <form method="POST"><?= csrfField() ?><input type="hidden" name="action" value="accepter">
                    <button class="btn btn-green" type="submit">✓ Accepter l'intervention</button>
                </form>
                <button class="btn btn-outline" data-open-modal="modalRefus" type="button">✕ Refuser</button>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($data['statut_acceptation'] === 'acceptée' && !$data['date_cloture']): ?>
        <div class="card">
            <div class="card-header"><h3>Suivi de l'intervention</h3></div>
            <form method="POST" enctype="multipart/form-data"><?= csrfField() ?>
                <input type="hidden" name="action" value="maj">
                <div class="form-group">
                    <label>Commentaire</label>
                    <textarea name="commentaire" placeholder="Notes sur l'intervention en cours..."><?= e($data['commentaire']) ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Photo avant réparation</label>
                        <label class="file-drop">📷 Ajouter une photo<input type="file" name="photo_avant" accept="image/*" data-preview="prevAvant" style="display:none;"></label>
                        <img id="prevAvant" class="preview-thumb" style="display:<?= $data['photo_avant'] ? 'block' : 'none' ?>" src="<?= $data['photo_avant'] ? BASE_URL.'/uploads/interventions/'.e($data['photo_avant']) : '' ?>">
                    </div>
                    <div class="form-group">
                        <label>Photo après réparation</label>
                        <label class="file-drop">📷 Ajouter une photo<input type="file" name="photo_apres" accept="image/*" data-preview="prevApres" style="display:none;"></label>
                        <img id="prevApres" class="preview-thumb" style="display:<?= $data['photo_apres'] ? 'block' : 'none' ?>" src="<?= $data['photo_apres'] ? BASE_URL.'/uploads/interventions/'.e($data['photo_apres']) : '' ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Rapport d'intervention</label>
                    <textarea name="rapport" placeholder="Diagnostic, actions réalisées, pièces remplacées..."><?= e($data['rapport']) ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><h3>Clôturer l'intervention</h3></div>
            <p class="text-sm text-muted mb-16">Une fois la réparation terminée et le rapport rédigé, clôturez l'intervention. Le ticket passera au statut « Résolue » et le client sera invité à confirmer.</p>
            <form method="POST"><?= csrfField() ?><input type="hidden" name="action" value="cloturer">
                <button class="btn btn-teal" type="submit" data-confirm="Confirmer la clôture de cette intervention ?">Marquer comme résolue et clôturer</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($data['date_cloture']): ?>
        <div class="card"><div class="alert alert-success" style="margin-bottom:0;">Intervention clôturée le <?= formatDate($data['date_cloture']) ?>. En attente de confirmation du client.</div></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header"><h3>Fiche technique</h3></div>
        <p class="text-sm mb-8"><strong>Type de panne :</strong> <?= e($data['type_panne']) ?></p>
        <p class="text-sm mb-8"><strong>Urgence déclarée :</strong> <?= e($data['urgence']) ?></p>
        <p class="text-sm mb-8"><strong>Affecté le :</strong> <?= formatDate($data['date_affectation']) ?></p>
        <?php if ($data['date_acceptation']): ?><p class="text-sm mb-8"><strong>Accepté le :</strong> <?= formatDate($data['date_acceptation']) ?></p><?php endif; ?>
        <?php if ($data['motif_refus']): ?><p class="text-sm mb-8"><strong>Motif de refus :</strong> <?= e($data['motif_refus']) ?></p><?php endif; ?>
    </div>
</div>

<div class="modal-overlay" id="modalRefus">
    <div class="modal-box">
        <h3>Refuser cette intervention</h3>
        <form method="POST"><?= csrfField() ?>
            <input type="hidden" name="action" value="refuser">
            <div class="form-group">
                <label>Motif du refus *</label>
                <textarea name="motif_refus" required placeholder="Ex. hors zone de compétence, indisponibilité..."></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-close-modal style="flex:1;">Annuler</button>
                <button type="submit" class="btn btn-red" style="flex:1;">Confirmer le refus</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
