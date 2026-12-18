<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('client');
$clientId = $_SESSION['user_id'];
$pageTitle = 'Nouvelle réclamation';
$erreur = '';
$succes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type_panne'] ?? '';
    $objet = trim($_POST['objet'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $gouvernorat = $_POST['gouvernorat'] ?? '';
    $numLigne = trim($_POST['numero_ligne'] ?? '');
    $urgence = $_POST['urgence'] ?? 'Moyenne';

    if (!in_array($type, typesPanne()) || !$objet || !$description || !$adresse
        || !in_array($gouvernorat, gouvernorats()) || !$numLigne || !in_array($urgence, niveauxUrgence())) {
        $erreur = "Merci de remplir correctement tous les champs obligatoires.";
    } else {
        $photo = uploadPhoto($_FILES['photo'] ?? [], 'reclamations');
        $reference = genererReference($pdo);

        $stmt = $pdo->prepare("INSERT INTO reclamations
            (reference, client_id, type_panne, objet, description, adresse, gouvernorat, numero_ligne, urgence, priorite, photo, statut)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Nouvelle')");
        $stmt->execute([$reference, $clientId, $type, $objet, $description, $adresse, $gouvernorat, $numLigne, $urgence, $urgence, $photo]);

        $recId = $pdo->lastInsertId();

        $pdo->prepare("INSERT INTO historique_statuts (reclamation_id, ancien_statut, nouveau_statut, modifie_par, commentaire)
                        VALUES (?, NULL, 'Nouvelle', ?, 'Réclamation créée par le client')")
            ->execute([$recId, $clientId]);

        // Notifier tous les administrateurs
        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
        foreach ($admins as $a) {
            creerNotification($pdo, $a['id'], $recId, "Nouvelle réclamation {$reference} — {$type} ({$urgence})");
        }

        header('Location: ' . BASE_URL . '/client/reclamation_detail.php?id=' . $recId . '&cree=1');
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:760px;">
    <?php if ($erreur): ?><div class="alert alert-error"><?= e($erreur) ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data"><?= csrfField() ?>
        <div class="form-group">
            <label>Type de panne *</label>
            <select name="type_panne" required>
                <option value="">-- Choisir --</option>
                <?php foreach (typesPanne() as $t): ?>
                    <option value="<?= e($t) ?>" <?= (($_POST['type_panne'] ?? '') === $t) ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Objet *</label>
            <input type="text" name="objet" required placeholder="Ex. Coupure totale de connexion Internet" value="<?= e($_POST['objet'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label>Description détaillée *</label>
            <textarea name="description" required placeholder="Décrivez le problème rencontré, depuis quand, dans quelles circonstances..."><?= e($_POST['description'] ?? '') ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Adresse *</label>
                <input type="text" name="adresse" required value="<?= e($_POST['adresse'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Gouvernorat *</label>
                <select name="gouvernorat" required>
                    <option value="">-- Choisir --</option>
                    <?php foreach (gouvernorats() as $g): ?>
                        <option value="<?= e($g) ?>" <?= (($_POST['gouvernorat'] ?? '') === $g) ? 'selected' : '' ?>><?= e($g) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>Numéro de ligne / abonnement *</label>
            <input type="text" name="numero_ligne" required placeholder="Ex. 71234567" value="<?= e($_POST['numero_ligne'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label>Niveau d'urgence *</label>
            <div class="urgence-picker">
                <label class="urgence-option sel-faible"><input type="radio" name="urgence" value="Faible">Faible</label>
                <label class="urgence-option sel-moyenne checked"><input type="radio" name="urgence" value="Moyenne" checked>Moyenne</label>
                <label class="urgence-option sel-elevee"><input type="radio" name="urgence" value="Élevée">Élevée</label>
                <label class="urgence-option sel-critique"><input type="radio" name="urgence" value="Critique">Critique</label>
            </div>
        </div>

        <div class="form-group">
            <label>Photo (facultatif)</label>
            <label class="file-drop">
                📷 Cliquez pour joindre une photo (JPG, PNG — 5 Mo max)
                <input type="file" name="photo" accept="image/*" data-preview="previewImg" style="display:none;" onclick="event.stopPropagation()">
            </label>
            <img id="previewImg" class="preview-thumb" style="display:none;">
        </div>

        <button type="submit" class="btn btn-primary">Envoyer la réclamation</button>
    </form>
</div>

<script>
document.querySelector('.file-drop').addEventListener('click', function() {
    this.querySelector('input[type=file]').click();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
