<?php
// Charge les outils communs de l’application.
require_once __DIR__ . '/../src/App.php';
// Initialise la session avec le nom configuré.
App::start();
// Vide toutes les variables de la session administrateur.
$_SESSION = [];
// Vérifie que les sessions utilisent des cookies.
if (ini_get('session.use_cookies')) {
    // Récupère les paramètres du cookie de session.
    $params = session_get_cookie_params();
    // Crée un cookie expiré pour supprimer la session côté navigateur.
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
// Supprime les données de la session côté serveur.
session_destroy();
// Redirige vers la connexion avec ou sans message d’expiration.
header('Location: login.php?expired=' . (($_GET['expired'] ?? '') === '1' ? '1' : '0'));
// Termine immédiatement l’exécution du script.
exit;
