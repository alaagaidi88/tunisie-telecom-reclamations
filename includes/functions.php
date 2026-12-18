<?php
session_name('tt_support');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'use_strict_mode' => true]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf']))) {
    http_response_code(403);
    exit('Formulaire expiré. Actualisez la page.');
}

function csrfField() {
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

require_once __DIR__ . '/../config/database.php';

/* Adaptez ce chemin si le projet est placé dans un autre sous-dossier de htdocs */
define('BASE_URL', rtrim(getenv('TT_BASE_URL') ?: '/', '/'));

/* ============================================================
   SÉCURITÉ / SESSION
   ============================================================ */

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function currentRole() {
    return $_SESSION['role'] ?? null;
}

function requireRole($role) {
    if (!isLoggedIn() || currentRole() !== $role) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/* ============================================================
   RÉFÉRENTIELS
   ============================================================ */

function gouvernorats() {
    return [
        'Ariana','Béja','Ben Arous','Bizerte','Gabès','Gafsa','Jendouba','Kairouan',
        'Kasserine','Kébili','Le Kef','Mahdia','La Manouba','Médenine','Monastir',
        'Nabeul','Sfax','Sidi Bouzid','Siliana','Sousse','Tataouine','Tozeur','Tunis','Zaghouan'
    ];
}

function typesPanne() {
    return ['Internet', 'Fibre optique', 'Réseau', 'Téléphonie'];
}

function niveauxUrgence() {
    return ['Faible', 'Moyenne', 'Élevée', 'Critique'];
}

function statutsPossibles() {
    return ['Nouvelle', 'En attente', 'Affectée', 'En cours', 'Résolue', 'Fermée', 'Rejetée'];
}

/* Classe CSS associée à chaque statut (couleurs inspirées du logo TT) */
function statutClass($statut) {
    $map = [
        'Nouvelle'    => 'badge-blue',
        'En attente'  => 'badge-yellow',
        'Affectée'    => 'badge-teal',
        'En cours'    => 'badge-orange',
        'Résolue'     => 'badge-green',
        'Fermée'      => 'badge-purple',
        'Rejetée'     => 'badge-red',
    ];
    return $map[$statut] ?? 'badge-blue';
}

/* Classe CSS associée à chaque priorité */
function prioriteClass($priorite) {
    $map = [
        'Faible'   => 'badge-green',
        'Moyenne'  => 'badge-yellow',
        'Élevée'   => 'badge-orange',
        'Critique' => 'badge-red',
    ];
    return $map[$priorite] ?? 'badge-yellow';
}

/* ============================================================
   TICKETS
   ============================================================ */

function genererReference($pdo) {
    $annee = date('Y');
    $stmt = $pdo->query("SELECT COUNT(*) AS n FROM reclamations WHERE YEAR(date_creation) = $annee");
    $n = $stmt->fetch()['n'] + 1;
    return 'TT-' . $annee . '-' . str_pad($n, 6, '0', STR_PAD_LEFT);
}

function changerStatut($pdo, $reclamationId, $nouveauStatut, $modifiePar, $commentaire = null) {
    $stmt = $pdo->prepare("SELECT statut, client_id FROM reclamations WHERE id = ?");
    $stmt->execute([$reclamationId]);
    $rec = $stmt->fetch();
    if (!$rec) return false;

    $pdo->prepare("UPDATE reclamations SET statut = ?, date_modification = NOW() WHERE id = ?")
        ->execute([$nouveauStatut, $reclamationId]);

    $pdo->prepare("INSERT INTO historique_statuts (reclamation_id, ancien_statut, nouveau_statut, modifie_par, commentaire)
                    VALUES (?, ?, ?, ?, ?)")
        ->execute([$reclamationId, $rec['statut'], $nouveauStatut, $modifiePar, $commentaire]);

    creerNotification($pdo, $rec['client_id'], $reclamationId,
        "Votre réclamation a changé de statut : {$nouveauStatut}");

    return true;
}

/* ============================================================
   NOTIFICATIONS
   ============================================================ */

function creerNotification($pdo, $userId, $reclamationId, $message) {
    $pdo->prepare("INSERT INTO notifications (user_id, reclamation_id, message) VALUES (?, ?, ?)")
        ->execute([$userId, $reclamationId, $message]);
}

function nbNotificationsNonLues($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS n FROM notifications WHERE user_id = ? AND lu = 0");
    $stmt->execute([$userId]);
    return $stmt->fetch()['n'];
}

/* ============================================================
   UPLOAD DE FICHIERS
   ============================================================ */

function uploadPhoto($fichier, $dossier) {
    if (empty($fichier['name'])) return null;

    $extensionsAutorisees = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $extensionsAutorisees)) return null;
    if ($fichier['size'] > 5 * 1024 * 1024) return null; // 5 Mo max

    if ($fichier['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])) return null;
    $image = @getimagesize($fichier['tmp_name']);
    $types = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
    if (!$image || $image['mime'] !== $types[$ext]) return null;

    $nomFichier = bin2hex(random_bytes(16)) . '.' . $ext;
    $cheminComplet = __DIR__ . '/../uploads/' . $dossier . '/' . $nomFichier;

    if (move_uploaded_file($fichier['tmp_name'], $cheminComplet)) {
        return $nomFichier;
    }
    return null;
}

/* ============================================================
   FORMAT
   ============================================================ */

function formatDate($date) {
    if (!$date) return '-';
    $d = new DateTime($date);
    return $d->format('d/m/Y à H:i');
}
