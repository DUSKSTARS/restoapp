# La Belle Vue

Plateforme PHP/MySQL pour restaurant et service traiteur.

## Installation locale

1. Déposez le dossier dans `htdocs/dashboard/mes_travaux/resto`.
2. Démarrez Apache et MySQL dans XAMPP.
3. Importez directement `database.sql` dans phpMyAdmin.
4. Ouvrez `http://localhost/dashboard/mes_travaux/resto/`.

## Accès administrateur initial

- E-mail : `duskaudace@gmail.com`
- Mot de passe : `PassWord`

Le mot de passe est stocké sous forme de hash sécurisé. Changez-le depuis **Paramètres** avant la mise en production.

## Configuration

Modifiez les paramètres MySQL et WhatsApp dans `config.php`.

## Structure

- `index.php` : site public
- `admin/login.php` : connexion administrateur
- `admin/index.php` : tableau de bord
- `api/reservation.php` : réception AJAX des demandes
- `api/admin.php` : opérations administrateur AJAX
- `database.sql` : schéma complet

## Galerie et témoignages

- Dans l’administration, utilisez **Galerie & vidéos** pour ajouter des photos ou vidéos locales ou via URL.
- Les images sont enregistrées localement dans `images/` et utilisées depuis la galerie locale de l’administration.
- Utilisez **Témoignements** pour publier les avis clients sur la page publique.
