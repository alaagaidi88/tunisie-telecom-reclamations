<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');
$pageTitle = 'Techniciens';
$erreur = ''; $message = '';

/* --- Ajout d'un technicien --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajouter') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $specialite = $_POST['specialite'] ?? '';
    $zone = $_POST['gouvernorat_zone'] ?? '';
    $mdp = $_POST['password'] ?? '';

    if (!$nom || !$prenom || !$email || !$telephone || !$mdp || !in_array($zone, gouvernorats())) {
        $erreur = "Merci de remplir correctement tous les champs.";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $erreur = "Cette adresse e-mail est déjà utilisée.";
        } else {
            $pdo->beginTransaction();
            $hash = password_hash($mdp, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (nom, prenom, email, password, telephone, role) VALUES (?, ?, ?, ?, ?, 'technicien')")
                ->execute([$nom, $prenom, $email, $hash, $telephone]);
            $userId = $pdo->lastInsertId();
            $matricule = 'TECH-' . str_pad($userId, 4, '0', STR_PAD_LEFT);
            $pdo->prepare("INSERT INTO techniciens (user_id, matricule, specialite, gouvernorat_zone) VALUES (?, ?, ?, ?)")
                ->execute([$userId, $matricule, $specialite, $zone]);
            $pdo->commit();
            $message = "Technicien {$prenom} {$nom} ajouté avec succès (matricule {$matricule}).";
        }
    }
}

/* --- Changer disponibilité --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'disponibilite') {
    $tid = (int)($_POST['technicien_id'] ?? 0);
    $dispo = $_POST['disponibilite'] ?? '';
    if (in_array($dispo, ['disponible','occupé','indisponible'])) {
        $pdo->prepare("UPDATE techniciens SET disponibilite = ? WHERE id = ?")->execute([$dispo, $tid]);
    }
}

/* --- Activer / désactiver un compte technicien --- */
if (isset($_POST['toggle'])) {
    $tid = (int)$_POST['toggle'];
    $stmt = $pdo->prepare("SELECT u.id, u.statut FROM techniciens t JOIN users u ON u.id = t.user_id WHERE t.id = ?");
    $stmt->execute([$tid]);
    $u = $stmt->fetch();
    if ($u) {
        $nouveau = $u['statut'] === 'actif' ? 'inactif' : 'actif';
        $pdo->prepare("UPDATE users SET statut = ? WHERE id = ?")->execute([$nouveau, $u['id']]);
    }
    header('Location: ' . BASE_URL . '/admin/techniciens.php');
    exit;
}

$techniciens = $pdo->query("SELECT t.*, u.nom, u.prenom, u.email, u.telephone, u.statut,
                             (SELECT COUNT(*) FROM reclamations r WHERE r.technicien_id = t.id) AS nb_interventions
                             FROM techniciens t JOIN users u ON u.id = t.user_id ORDER BY u.nom")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="two-col">
    <div class="card">
        <div class="card-header"><h3>Liste des techniciens</h3></div>
        <?php if (empty($techniciens)): ?>
            <div class="empty-state"><div class="icon">🧑‍🔧</div><h4>Aucun technicien enregistré</h4></div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Matricule</th><th>Nom</th><th>Spécialité</th><th>Zone</th><th>Disponibilité</th><th>Interventions</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($techniciens as $t): ?>
                    <tr>
                        <td class="ref-code"><?= e($t['matricule']) ?></td>
                        <td><?= e($t['prenom'] . ' ' . $t['nom']) ?><br><span class="text-muted text-sm"><?= e($t['email']) ?></span></td>
                        <td><?= e($t['specialite']) ?></td>
                        <td><?= e($t['gouvernorat_zone']) ?></td>
                        <td>
                            <form method="POST" style="display:inline;"><?= csrfField() ?>
                                <input type="hidden" name="action" value="disponibilite">
                                <input type="hidden" name="technicien_id" value="<?= $t['id'] ?>">
                                <select name="disponibilite" onchange="this.form.submit()" style="width:auto;padding:4px 8px;font-size:0.78rem;">
                                    <option value="disponible" <?= $t['disponibilite']==='disponible'?'selected':'' ?>>Disponible</option>
                                    <option value="occupé" <?= $t['disponibilite']==='occupé'?'selected':'' ?>>Occupé</option>
                                    <option value="indisponible" <?= $t['disponibilite']==='indisponible'?'selected':'' ?>>Indisponible</option>
                                </select>
                            </form>
                        </td>
                        <td><?= $t['nb_interventions'] ?></td>
                        <td><span class="badge <?= $t['statut']==='actif'?'badge-green':'badge-red' ?>"><?= e(ucfirst($t['statut'])) ?></span></td>
                        <td><form method="POST"><?= csrfField() ?><button name="toggle" value="<?= $t['id'] ?>" class="btn btn-outline btn-sm" data-confirm="Confirmer le changement de statut de ce compte ?"><?= $t['statut']==='actif'?'Désactiver':'Activer' ?></button></form></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header"><h3>Ajouter un technicien</h3></div>
        <?php if ($erreur): ?><div class="alert alert-error"><?= e($erreur) ?></div><?php endif; ?>
        <?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
        <form method="POST"><?= csrfField() ?>
            <input type="hidden" name="action" value="ajouter">
            <div class="form-row">
                <div class="form-group"><label>Prénom</label><input type="text" name="prenom" required></div>
                <div class="form-group"><label>Nom</label><input type="text" name="nom" required></div>
            </div>
            <div class="form-group"><label>E-mail</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Téléphone</label><input type="text" name="telephone" required></div>
            <div class="form-group">
                <label>Spécialité</label>
                <select name="specialite" required>
                    <option value="Polyvalent">Polyvalent</option>
                    <option value="Internet">Internet</option>
                    <option value="Fibre optique">Fibre optique</option>
                    <option value="Réseau">Réseau</option>
                    <option value="Téléphonie">Téléphonie</option>
                </select>
            </div>
            <div class="form-group">
                <label>Zone d'intervention (gouvernorat)</label>
                <select name="gouvernorat_zone" required>
                    <option value="">-- Choisir --</option>
                    <?php foreach (gouvernorats() as $g): ?><option value="<?= e($g) ?>"><?= e($g) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Mot de passe temporaire</label><input type="password" name="password" required></div>
            <button type="submit" class="btn btn-primary btn-block">Ajouter le technicien</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
