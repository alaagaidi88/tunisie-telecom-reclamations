<?php
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $motdepasse = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($motdepasse, $user['password'])) {
        if ($user['statut'] === 'inactif') {
            $erreur = "Votre compte a été désactivé. Contactez l'administration.";
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'technicien') {
                $t = $pdo->prepare("SELECT id FROM techniciens WHERE user_id = ?");
                $t->execute([$user['id']]);
                $_SESSION['technicien_id'] = $t->fetch()['id'] ?? null;
            }

            switch ($user['role']) {
                case 'admin':      header('Location: ' . BASE_URL . '/admin/dashboard.php'); break;
                case 'technicien': header('Location: ' . BASE_URL . '/technicien/dashboard.php'); break;
                default:           header('Location: ' . BASE_URL . '/client/dashboard.php');
            }
            exit;
        }
    } else {
        $erreur = "Adresse e-mail ou mot de passe incorrect.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — Tunisie Telecom</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-visual">
        <div class="logo-mark on-dark">
            <img src="<?= BASE_URL ?>/assets/img/logo-tt.png" alt="Tunisie Telecom" class="logo-img" onerror="this.style.display='none'">
            <span>Tunisie Telecom</span>
        </div>
        <h1>Suivez vos réclamations techniques en toute simplicité.</h1>
        <p>Signalez une panne Internet, Fibre, Réseau ou Téléphonie et suivez son traitement en temps réel, du signalement jusqu'à la résolution.</p>
    </div>
    <div class="auth-form-wrap">
        <form class="auth-form" method="POST" novalidate><?= csrfField() ?>
            <h2>Connexion</h2>
            <p class="sub">Accédez à votre espace client, technicien ou administrateur.</p>

            <?php if ($erreur): ?><div class="alert alert-error"><?= e($erreur) ?></div><?php endif; ?>
            <?php if (isset($_GET['inscription']) ): ?><div class="alert alert-success">Compte créé avec succès. Vous pouvez vous connecter.</div><?php endif; ?>

            <div class="form-group">
                <label>Adresse e-mail</label>
                <input type="email" name="email" required placeholder="vous@exemple.tn">
            </div>
            <div class="form-group">
                <label>Mot de passe</label>
                <input type="password" name="password" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
            <p class="link-alt">Pas encore de compte ? <a href="<?= BASE_URL ?>/register.php">Créer un compte client</a></p>
        </form>
    </div>
</div>
</body>
</html>
