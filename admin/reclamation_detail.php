<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');
$adminId = $_SESSION['user_id'];

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT r.*, CONCAT(u.prenom,' ',u.nom) AS client_nom, u.email AS client_email, u.telephone AS client_tel
                        FROM reclamations r JOIN users u ON u.id = r.client_id WHERE r.id = ?");
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) { header('Location: ' . BASE_URL . '/admin/reclamations.php'); exit; }

$pageTitle = 'Réclamation ' . $r['reference'];
$message = '';

/* --- Actions POST --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'priorite') {
        $nouvellePriorite = $_POST['priorite'] ?? '';
        if (in_array($nouvellePriorite, niveauxUrgence())) {
            $pdo->prepare("UPDATE reclamations SET priorite = ? WHERE id = ?")->execute([$nouvellePriorite, $id]);
            $message = "Priorité mise à jour.";
        }
    }

    if ($action === 'statut') {
        $nouveauStatut = $_POST['statut'] ?? '';
        $commentaire = trim($_POST['commentaire'] ?? '');
        if (in_array($nouveauStatut, statutsPossibles())) {
            changerStatut($pdo, $id, $nouveauStatut, $adminId, $commentaire ?: null);
            $message = "Statut mis à jour vers « {$nouveauStatut} ».";
        }
    }

    if ($action === 'affecter') {
        $technicienId = (int)($_POST['technicien_id'] ?? 0);
        if ($technicienId > 0) {
            $pdo->prepare("UPDATE reclamations SET technicien_id = ? WHERE id = ?")->execute([$technicienId, $id]);

            $pdo->prepare("INSERT INTO interventions (reclamation_id, technicien_id) VALUES (?, ?)")
                ->execute([$id, $technicienId]);

            changerStatut($pdo, $id, 'Affectée', $adminId, "Technicien affecté par l'administrateur");

            $tech = $pdo->prepare("SELECT user_id FROM techniciens WHERE id = ?");
            $tech->execute([$technicienId]);
            $techUserId = $tech->fetch()['user_id'];
            creerNotification($pdo, $techUserId, $id, "Nouvelle intervention qui vous est affectée : {$r['reference']}");

            $message = "Technicien affecté avec succès.";
        }
    }

    // Recharger les données à jour
    $stmt->execute([$id]);
    $r = $stmt->fetch();
}

/* Techniciens disponibles */
$techniciens = $pdo->query("SELECT t.id, t.specialite, t.disponibilite, CONCAT(u.prenom,' ',u.nom) AS nom
                             FROM techniciens t JOIN users u ON u.id = t.user_id
                             WHERE u.statut = 'actif' ORDER BY nom")->fetchAll();

/* Intervention liée */
$intervention = null;
if ($r['technicien_id']) {
    $it = $pdo->prepare("SELECT i.*, CONCAT(u.prenom,' ',u.nom) AS tech_nom FROM interventions i
                          JOIN techniciens t ON t.id = i.technicien_id JOIN users u ON u.id = t.user_id
                          WHERE i.reclamation_id = ? ORDER BY i.id DESC LIMIT 1");
    $it->execute([$id]);
    $intervention = $it->fetch();
}

/* Historique */
$hist = $pdo->prepare("SELECT h.*, CONCAT(u.prenom,' ',u.nom) AS auteur FROM historique_statuts h
                        JOIN users u ON u.id = h.modifie_par WHERE h.reclamation_id = ? ORDER BY h.date_changement ASC");
$hist->execute([$id]);
$historique = $hist->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>

<div class="two-col">
    <div>
        <div class="card">
            <div class="card-header">
                <h3><?= e($r['objet']) ?></h3>
                <span class="badge <?= statutClass($r['statut']) ?>"><?= e($r['statut']) ?></span>
            </div>
            <p class="text-sm text-muted mb-16">Réf. <strong><?= e($r['reference']) ?></strong> · Client : <strong><?= e($r['client_nom']) ?></strong> (<?= e($r['client_email']) ?>, <?= e($r['client_tel']) ?>) · <?= formatDate($r['date_creation']) ?></p>
            <p class="mb-16"><?= nl2br(e($r['description'])) ?></p>

            <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:0;">
                <div><span class="text-muted text-sm">Type</span><br><strong><?= e($r['type_panne']) ?></strong></div>
                <div><span class="text-muted text-sm">Adresse</span><br><strong><?= e($r['adresse']) ?></strong></div>
                <div><span class="text-muted text-sm">Gouvernorat</span><br><strong><?= e($r['gouvernorat']) ?></strong></div>
                <div><span class="text-muted text-sm">N° de ligne</span><br><strong><?= e($r['numero_ligne']) ?></strong></div>
            </div>

            <?php if ($r['photo']): ?>
                <div class="mt-16"><span class="text-muted text-sm">Photo jointe</span><br>
                <img class="preview-thumb" src="<?= BASE_URL ?>/uploads/reclamations/<?= e($r['photo']) ?>"></div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header"><h3>Affectation technicien</h3></div>
            <?php if ($intervention): ?>
                <p class="text-sm mb-16">Technicien affecté : <strong><?= e($intervention['tech_nom']) ?></strong> —
                    statut d'acceptation :
                    <span class="badge <?= $intervention['statut_acceptation'] === 'acceptée' ? 'badge-green' : ($intervention['statut_acceptation'] === 'refusée' ? 'badge-red' : 'badge-yellow') ?>">
                        <?= e(ucfirst($intervention['statut_acceptation'])) ?>
                    </span>
                </p>
            <?php endif; ?>
            <form method="POST" class="flex gap-12" style="flex-wrap:wrap;align-items:flex-end;"><?= csrfField() ?>
                <input type="hidden" name="action" value="affecter">
                <div class="form-group" style="flex:1;min-width:220px;margin-bottom:0;">
                    <label>Réaffecter à un technicien</label>
                    <select name="technicien_id" required>
                        <option value="">-- Choisir un technicien --</option>
                        <?php foreach ($techniciens as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= e($t['nom']) ?> — <?= e($t['specialite']) ?> (<?= e($t['disponibilite']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-teal">Affecter</button>
            </form>
        </div>

        <?php if ($intervention && ($intervention['commentaire'] || $intervention['rapport'] || $intervention['photo_avant'] || $intervention['photo_apres'])): ?>
        <div class="card">
            <div class="card-header"><h3>Rapport d'intervention</h3></div>
            <?php if ($intervention['commentaire']): ?><p class="text-sm mb-8"><strong>Commentaire :</strong> <?= nl2br(e($intervention['commentaire'])) ?></p><?php endif; ?>
            <?php if ($intervention['rapport']): ?><p class="text-sm mb-8"><strong>Rapport :</strong> <?= nl2br(e($intervention['rapport'])) ?></p><?php endif; ?>
            <div class="flex gap-12 mt-16">
                <?php if ($intervention['photo_avant']): ?><div><span class="text-muted text-sm">Avant</span><img class="preview-thumb" src="<?= BASE_URL ?>/uploads/interventions/<?= e($intervention['photo_avant']) ?>"></div><?php endif; ?>
                <?php if ($intervention['photo_apres']): ?><div><span class="text-muted text-sm">Après</span><img class="preview-thumb" src="<?= BASE_URL ?>/uploads/interventions/<?= e($intervention['photo_apres']) ?>"></div><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div>
        <div class="card">
            <div class="card-header"><h3>Priorité</h3></div>
            <form method="POST" class="flex gap-12"><?= csrfField() ?>
                <input type="hidden" name="action" value="priorite">
                <select name="priorite" style="flex:1;">
                    <?php foreach (niveauxUrgence() as $p): ?>
                        <option value="<?= e($p) ?>" <?= $r['priorite'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline btn-sm" type="submit">Mettre à jour</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><h3>Statut du ticket</h3></div>
            <form method="POST"><?= csrfField() ?>
                <input type="hidden" name="action" value="statut">
                <div class="form-group">
                    <select name="statut">
                        <?php foreach (statutsPossibles() as $s): ?>
                            <option value="<?= e($s) ?>" <?= $r['statut'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <textarea name="commentaire" placeholder="Commentaire (facultatif)" style="min-height:70px;"></textarea>
                </div>
                <button class="btn btn-primary btn-block" type="submit">Mettre à jour le statut</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><h3>Historique</h3></div>
            <div class="timeline">
                <?php foreach (array_reverse($historique) as $h): ?>
                    <div class="timeline-item">
                        <div class="t-title"><?= e($h['nouveau_statut']) ?></div>
                        <div class="t-meta"><?= formatDate($h['date_changement']) ?> — <?= e($h['auteur']) ?></div>
                        <?php if ($h['commentaire']): ?><div class="t-comment"><?= e($h['commentaire']) ?></div><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
