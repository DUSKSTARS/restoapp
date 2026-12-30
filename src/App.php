<?php
// Active les vérifications strictes des types.
declare(strict_types=1);

// Charge la classe responsable de la base de données.
require_once __DIR__ . '/Database.php';

// Regroupe les fonctions communes utilisées par les pages publiques et administrateur.
final class App
{
    // Mémorise les paramètres du restaurant pour éviter plusieurs lectures SQL.
    private static ?array $settings = null;

    // Initialise la session et les protections HTTP communes.
    public static function start(): void
    {
        // Vérifie qu’aucune session PHP n’est déjà active.
        if (session_status() !== PHP_SESSION_ACTIVE) {
            // Utilise le nom de session défini dans config.php.
            session_name(SESSION_NAME);
            // Ouvre ou reprend la session PHP.
            session_start();
        }
        // Interdit aux navigateurs de deviner le type des réponses.
        header('X-Content-Type-Options: nosniff');
        // Autorise uniquement l’affichage dans le même site.
        header('X-Frame-Options: SAMEORIGIN');
        // Limite les informations envoyées dans l’en-tête Referer.
        header('Referrer-Policy: strict-origin-when-cross-origin');
        // Empêche la mise en cache des pages sensibles.
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        // Conserve l’interdiction de cache pour les anciens navigateurs.
        header('Pragma: no-cache');
    }

    // Génère ou retourne le jeton CSRF de l’utilisateur.
    public static function csrfToken(): string
    {
        // Crée un jeton aléatoire s’il n’en existe pas encore.
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        // Renvoie le jeton enregistré dans la session.
        return $_SESSION['csrf'];
    }

    public static function verifyCsrf(): bool
    {
        // Recherche le jeton envoyé par formulaire ou par requête AJAX.
        $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        // Compare le jeton en temps constant pour éviter les attaques temporelles.
        return is_string($token) && hash_equals((string) ($_SESSION['csrf'] ?? ''), $token);
    }

    // Formate une réponse JSON puis termine l’exécution.
    public static function json(array $payload, int $status = 200): never
    {
        // Définit le code HTTP demandé.
        http_response_code($status);
        // Indique que la réponse contient du JSON encodé en UTF-8.
        header('Content-Type: application/json; charset=utf-8');
        // Convertit les données PHP en JSON sans échappement Unicode.
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        // Empêche toute exécution supplémentaire après la réponse.
        exit;
    }

    // Nettoie une chaîne avant son affichage ou son enregistrement.
    public static function sanitize(string $value): string
    {
        // Supprime les espaces externes et toutes les balises HTML.
        return trim(strip_tags($value));
    }

    // Indique si la session contient une identité administrateur.
    public static function isAdmin(): bool
    {
        // Une variable admin_id non vide confirme la connexion.
        return !empty($_SESSION['admin_id']);
    }

    // Protège les pages administrateur et les API internes.
    public static function requireAdmin(): void
    {
        // Récupère l’heure actuelle.
        $now = time();
        // Récupère la dernière activité enregistrée pour l’administrateur.
        $lastActivity = (int) ($_SESSION['admin_last_activity'] ?? 0);
        // Vérifie si sept minutes se sont écoulées depuis la dernière action.
        if (self::isAdmin() && $lastActivity > 0 && ($now - $lastActivity) >= 420) {
            // Vide toutes les variables de session.
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                // Récupère les options du cookie de session.
                $params = session_get_cookie_params();
                // Expire immédiatement le cookie côté navigateur.
                setcookie(session_name(), '', $now - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            // Détruit la session côté serveur.
            session_destroy();
            // Redirige les API ou les pages vers la page de connexion.
            header('Location: ' . (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/') ? '../admin/login.php?expired=1' : 'login.php?expired=1'));
            // Stoppe l’exécution après la redirection.
            exit;
        }
        // Si l’administrateur est actif, actualise sa date d’activité.
        if (self::isAdmin()) {
            $_SESSION['admin_last_activity'] = $now;
        }
        // Si aucune session administrateur valide n’existe.
        if (!self::isAdmin()) {
            // Renvoie une réponse JSON aux appels API non autorisés.
            if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                self::json(['success' => false, 'message' => 'Session expirée. Reconnectez-vous.'], 401);
            }
            // Redirige les requêtes de page vers la connexion.
            header('Location: login.php');
            // Stoppe l’exécution après la redirection.
            exit;
        }
    }

    // Échappe une chaîne avant de l’insérer dans du HTML.
    public static function e(string $value): string
    {
        // Convertit les caractères spéciaux en entités HTML.
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    // Construit un lien WhatsApp prérempli.
    public static function whatsappUrl(string $message): string
    {
        // Combine le numéro configuré avec le message encodé pour une URL.
        return 'https://wa.me/' . self::restaurantSettings()['whatsapp_number'] . '?text=' . rawurlencode($message);
    }

    // Charge les paramètres d’identité du restaurant.
    public static function restaurantSettings(): array
    {
        // Réutilise les paramètres déjà lus pendant cette requête.
        if (self::$settings !== null) return self::$settings;
        // Définit les valeurs de secours provenant de config.php.
        self::$settings = [
            'restaurant_name' => defined('APP_NAME') ? APP_NAME : 'La Belle Vue',
            'logo' => null,
            'whatsapp_number' => defined('WHATSAPP_NUMBER') ? WHATSAPP_NUMBER : '',
        ];
        try {
            // Tente de lire l’identité enregistrée dans la base.
            $row = Database::connection()->query("SELECT restaurant_name,logo,whatsapp_number FROM restaurant_settings WHERE id=1")->fetch();
            // Remplace les valeurs de secours par celles de la base.
            if ($row) self::$settings = array_merge(self::$settings, $row);
        } catch (Throwable) {
            // Conserve les valeurs de secours si la table n’existe pas encore.
        }
        // Renvoie les paramètres complets.
        return self::$settings;
    }

    // Retourne uniquement le nom du restaurant.
    public static function restaurantName(): string
    {
        // Convertit explicitement le nom en chaîne de caractères.
        return (string) self::restaurantSettings()['restaurant_name'];
    }

    // Retourne uniquement le chemin du logo configuré.
    public static function restaurantLogo(): ?string
    {
        // Lit la valeur du logo depuis les paramètres.
        $logo = self::restaurantSettings()['logo'] ?? null;
        // N’accepte que les chemins texte non vides.
        return is_string($logo) && $logo !== '' ? $logo : null;
    }

    // Transforme un chemin local ou une URL en adresse utilisable dans le navigateur.
    public static function imageUrl(string $path): string
    {
        // Les chemins vides ne produisent aucune adresse.
        if ($path === '') return '';
        // Conserve les URL externes déjà valides.
        if (preg_match('#^https?://#i', $path)) return $path;
        // Préfixe les chemins locaux avec l’adresse publique du projet.
        return rtrim(defined('APP_URL') ? APP_URL : '', '/') . '/' . ltrim($path, '/');
    }
}
