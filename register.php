<?php
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $mdp = $_POST['password'] ?? '';
    $mdp2 = $_POST['password2'] ?? '';

    if (!$nom || !$prenom || !$email || !$telephone || !$mdp) {
        $erreur = "Merci de remplir tous les champs.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = "Adresse e-mail invalide.";
    } elseif (strlen($mdp) < 6) {
        $erreur = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif ($mdp !== $mdp2) {
        $erreur = "Les mots de passe ne correspondent pas.";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $erreur = "Cette adresse e-mail est déjà utilisée.";
        } else {
            $hash = password_hash($mdp, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (nom, prenom, email, password, telephone, role) VALUES (?, ?, ?, ?, ?, 'client')")
                ->execute([$nom, $prenom, $email, $hash, $telephone]);
            header('Location: ' . BASE_URL . '/login.php?inscription=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Créer un compte — Tunisie Telecom</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-visual">
        <div class="logo-mark on-dark">
            <img src="<?= BASE_URL ?>/assets/img/logo-tt.png" alt="Tunisie Telecom" class="logo-img" onerror="this.style.display='none'">
            <span>Tunisie Telecom</span>
        </div>
        <h1>Un compte, toutes vos réclamations centralisées.</h1>
        <p>Créez votre espace client pour signaler une panne et suivre chaque étape de son intervention, avec des notifications à chaque mise à jour.</p>
    </div>
    <div class="auth-form-wrap">
        <form class="auth-form" method="POST" novalidate><?= csrfField() ?>
            <h2>Créer un compte client</h2>
            <p class="sub">Quelques informations suffisent pour commencer.</p>

            <?php if ($erreur): ?><div class="alert alert-error"><?= e($erreur) ?></div><?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" name="prenom" required value="<?= e($_POST['prenom'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" name="nom" required value="<?= e($_POST['nom'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Adresse e-mail</label>
                <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Téléphone</label>
                <input type="text" name="telephone" required value="<?= e($_POST['telephone'] ?? '') ?>" placeholder="98 123 456">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Confirmer</label>
                    <input type="password" name="password2" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
            <p class="link-alt">Déjà inscrit ? <a href="<?= BASE_URL ?>/login.php">Se connecter</a></p>
        </form>
    </div>
</div>
</body>
</html>
