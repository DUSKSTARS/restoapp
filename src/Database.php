<?php
// Active le mode strict pour vérifier les types utilisés dans ce fichier.
declare(strict_types=1);

// Charge les paramètres de connexion définis dans config.php.
require_once __DIR__ . '/../config.php';

// Cette classe centralise toute la connexion à la base de données.
final class Database
{
    // Conserve une seule instance de connexion PDO pour toute l'exécution.
    private static ?PDO $connection = null;

    // Retourne la connexion PDO existante ou en crée une nouvelle.
    public static function connection(): PDO
    {
        // Vérifie si aucune connexion n'a encore été créée.
        if (self::$connection === null) {
            // Crée une connexion MySQL avec l'encodage UTF-8 complet.
            self::$connection = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    // Transforme les erreurs SQL en exceptions PHP.
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    // Retourne les résultats sous forme de tableaux associatifs.
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Force PDO à utiliser les requêtes préparées natives.
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }
        // Renvoie la connexion PDO prête à être utilisée.
        return self::$connection;
    }

    // Vérifie si la base de données peut être jointe.
    public static function tryConnection(): bool
    {
        try {
            // Tente d'obtenir une connexion à la base.
            self::connection();
            // Confirme que la connexion a réussi.
            return true;
        } catch (Throwable) {
            // Retourne faux au lieu de permettre une erreur visible.
            return false;
        }
    }
}
