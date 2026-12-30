<?php
// Active les vérifications strictes des types.
declare(strict_types=1);

// Charge les fonctions communes et la connexion à la base.
require_once __DIR__ . '/../src/App.php';
// Initialise la session et les protections HTTP.
App::start();
$settingsName = App::restaurantName();
// Charge le logo configuré pour l’afficher sur la page de connexion.
$settingsLogo = App::restaurantLogo();

// Redirige immédiatement un administrateur déjà connecté.
if (App::isAdmin()) {
    header('Location: index.php');
    exit;
}
$error = '';
// Détermine si la connexion a été ouverte à cause d’une expiration.
$expired = (($_GET['expired'] ?? '') === '1');
// Affiche un message explicite après sept minutes d’inactivité.
if ($expired) $error = 'Votre session a expiré après 7 minutes d’inactivité.';

// Initialise la connexion comme indisponible jusqu’au premier contrôle.
$pdo = null;
// Identifie la machine ayant tenté la connexion.
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$ip = substr($ip, 0, 45);
try {
    $pdo = Database::connection();
    // Crée la table de sécurité si elle n’existe pas encore.
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        ip VARCHAR(45) PRIMARY KEY,
        failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
        locked_until DATETIME NULL,
        last_attempt DATETIME NULL
    ) ENGINE=InnoDB");
} catch (Throwable) {
    $pdo = null;
}

function loginLockRemaining(?PDO $pdo, string $ip): int
{
    // Sans base de données, aucun blocage ne peut être calculé.
    if (!$pdo) return 0;
    // Recherche la date de déblocage associée à cette adresse IP.
    $stmt = $pdo->prepare("SELECT locked_until FROM login_attempts WHERE ip=?");
    $stmt->execute([$ip]);
    // Récupère la valeur enregistrée dans MySQL.
    $lockedUntil = $stmt->fetchColumn();
    // Sans date de blocage, la connexion reste autorisée.
    if (!$lockedUntil) return 0;
    // Calcule le nombre de secondes restantes avant la nouvelle tentative.
    $remaining = strtotime((string) $lockedUntil) - time();
    // Ne renvoie que des secondes positives.
    return $remaining > 0 ? $remaining : 0;
}

// Traite uniquement les demandes envoyées par la méthode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifie que le jeton CSRF correspond à la session.
    if (!App::verifyCsrf()) {
        $error = 'Jeton de sécurité invalide.';
    } else {
        // Vérifie si cette adresse IP est encore temporairement bloquée.
        $remaining = loginLockRemaining($pdo, $ip);
        // Affiche le temps restant et empêche toute vérification du mot de passe.
        if ($remaining > 0) {
            $error = 'Connexion temporairement bloquée. Réessayez dans ' . $remaining . ' seconde(s).';
        } else {
        // Nettoie l’adresse e-mail avant son utilisation.
        $email = App::sanitize((string) ($_POST['email'] ?? ''));
        // Conserve le mot de passe tel que saisi pour vérification.
        $password = (string) ($_POST['password'] ?? '');
        try {
            // Interrompt la tentative si la base est indisponible.
            if (!$pdo) throw new RuntimeException('Base indisponible');
            // Recherche un administrateur actif avec cette adresse e-mail.
            $user = $pdo->prepare("SELECT * FROM users WHERE email=? AND active=1");
            $user->execute([$email]);
            // Charge les données de l’utilisateur trouvé.
            $row = $user->fetch();
            // Vérifie à la fois l’existence de l’utilisateur et son mot de passe.
            if ($row && password_verify($password, $row['password_hash'])) {
                // Efface le compteur d’échecs après une connexion réussie.
                $pdo->prepare("INSERT INTO login_attempts (ip,failed_attempts,locked_until,last_attempt) VALUES (?,0,NULL,NOW()) ON DUPLICATE KEY UPDATE failed_attempts=0,locked_until=NULL,last_attempt=NOW()")->execute([$ip]);
                // Change l’identifiant de session pour éviter une fixation de session.
                session_regenerate_id(true);
                // Enregistre l’identité administrateur dans la session.
                $_SESSION['admin_id'] = (int) $row['id'];
                // Enregistre le nom affiché dans l’administration.
                $_SESSION['admin_name'] = $row['name'];
                // Initialise la date de dernière activité.
                $_SESSION['admin_last_activity'] = time();
                // Ouvre le tableau de bord administrateur.
                header('Location: index.php');
                // Termine le script après la redirection.
                exit;
            }
            // Incrémente le compteur d’échecs pour cette adresse IP.
            $stmt = $pdo->prepare("INSERT INTO login_attempts (ip,failed_attempts,locked_until,last_attempt) VALUES (?,1,NULL,NOW()) ON DUPLICATE KEY UPDATE failed_attempts=failed_attempts+1,last_attempt=NOW()");
            $stmt->execute([$ip]);
            $stmt = $pdo->prepare("SELECT failed_attempts FROM login_attempts WHERE ip=?");
            $stmt->execute([$ip]);
            // Convertit le nombre d’échecs en entier.
            $failedAttempts = (int) $stmt->fetchColumn();
            // Bloque l’adresse lorsque trois erreurs ont été atteintes.
            if ($failedAttempts >= 3) {
                // Fixe la date de déblocage à trente secondes.
                $pdo->prepare("UPDATE login_attempts SET locked_until=DATE_ADD(NOW(),INTERVAL 30 SECOND) WHERE ip=?")->execute([$ip]);
                // Informe clairement l’utilisateur du blocage.
                $error = 'Connexion temporairement bloquée pendant 30 secondes.';
            } else {
                // Calcule les essais encore possibles avant le blocage.
                $remainingAttempts = 3 - $failedAttempts;
                // Affiche une erreur générale pour ne pas révéler les détails du compte.
                $error = 'Adresse e-mail ou mot de passe incorrect. ' . $remainingAttempts . ' tentative(s) restante(s).';
            }
        } catch (Throwable) {
            $error = 'Base de données indisponible. Vérifiez la configuration.';
        }
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Administration | <?= App::e($settingsName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body{min-height:100vh;background:#172318;font-family:Arial,sans-serif}.login-card{max-width:420px;margin:10vh auto;background:#fff;border-radius:6px;box-shadow:0 20px 60px rgba(0,0,0,.25)}.login-head{background:#f5f0e6;padding:28px;border-radius:6px 6px 0 0}.login-head h1{font-family:Georgia,serif;font-size:28px}.login-body{padding:28px}.btn-gold{background:#d4a72c;font-weight:700;border:0}.brand-mark{width:46px;height:46px;border:1px solid #d4a72c;border-radius:50%;display:inline-grid;place-items:center;color:#d4a72c;margin-right:10px}
    </style>
</head>
<body>
<main class="login-card">
    <div class="login-head"><?php if ($settingsLogo): ?><img src="<?= App::e(App::imageUrl($settingsLogo)) ?>" alt="" style="width:46px;height:46px;object-fit:cover;border-radius:50%;margin-right:10px"><?php else: ?><span class="brand-mark"><?= App::e(strtoupper(substr($settingsName,0,3))) ?></span><?php endif ?><h1 class="d-inline">Administration</h1></div>
    <div class="login-body">
        <?php if ($error): ?><div class="alert alert-danger"><?= App::e($error) ?></div><?php endif ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= App::e(App::csrfToken()) ?>">
            <div class="mb-3"><label class="form-label">Adresse e-mail</label><input class="form-control" type="email" name="email" value="<?= App::e((string) ($_POST['email'] ?? '')) ?>" required></div>
            <div class="mb-4"><label class="form-label">Mot de passe</label><input class="form-control" type="password" name="password" required></div>
            <button class="btn btn-gold w-100 py-2">Se connecter</button>
            <a class="d-block text-center mt-3 small" href="../index.php">Retour au site</a>
        </form>
    </div>
</main>
</body>
</html>
