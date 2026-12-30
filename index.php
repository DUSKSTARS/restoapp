<?php
// Active les vérifications strictes des types.
declare(strict_types=1);

// Charge les fonctions communes et la base de données.
require_once __DIR__ . '/src/App.php';
// Initialise la session publique et les protections HTTP.
App::start();

$dishes = [];
$menus = [];
$gallery = [];
$testimonials = [];
$capacity = 20;
if (Database::tryConnection()) {
    $pdo = Database::connection();
    $pdo->exec("CREATE TABLE IF NOT EXISTS restaurant_settings (
        id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
        restaurant_name VARCHAR(150) NOT NULL DEFAULT 'La Belle Vue',
        logo VARCHAR(255) NULL,
        whatsapp_number VARCHAR(30) NOT NULL DEFAULT '2290197196984',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    $pdo->exec("INSERT IGNORE INTO restaurant_settings (id,restaurant_name,whatsapp_number) VALUES (1,'La Belle Vue','2290197196984')");
    $dishColumn = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='reservation_requests' AND COLUMN_NAME='dish_ids'")->fetchColumn();
    if (!(int) $dishColumn) {
        $pdo->exec("ALTER TABLE reservation_requests ADD COLUMN dish_ids TEXT NULL AFTER menu_ids");
    }
    $dishes = $pdo->query("SELECT d.*, c.name AS category_name FROM dishes d LEFT JOIN categories c ON c.id=d.category_id WHERE d.active=1 ORDER BY d.popular DESC, d.name")->fetchAll();
    $menus = $pdo->query("SELECT * FROM menu_packages WHERE active=1 ORDER BY id")->fetchAll();
    $gallery = $pdo->query("SELECT * FROM gallery_items WHERE active=1 ORDER BY sort_order ASC, id DESC")->fetchAll();
    $testimonials = $pdo->query("SELECT * FROM testimonials WHERE active=1 ORDER BY id DESC")->fetchAll();
    $capacityRow = $pdo->query("SELECT available_count FROM server_capacity WHERE id=1")->fetch();
    $capacity = (int) ($capacityRow['available_count'] ?? 20);
}
$restaurantName = App::restaurantName();
$restaurantLogo = App::restaurantLogo();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= App::e($restaurantName) ?> | Restaurant & Traiteur</title>
    <meta name="description" content="Restaurant et service traiteur pour mariages, anniversaires, baptêmes et cérémonies.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg fixed-top" id="mainNav">
    <div class="container">
        <a class="navbar-brand" href="#accueil"><?php if ($restaurantLogo): ?><img src="<?= App::e(App::imageUrl($restaurantLogo)) ?>" alt="" style="height:42px;width:42px;object-fit:cover;border-radius:50%;margin-right:8px"><?php else: ?><span><?= App::e(strtoupper(substr($restaurantName,0,3))) ?></span><?php endif ?><?= App::e($restaurantName) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="#carte">La carte</a></li>
                <li class="nav-item"><a class="nav-link" href="#menus">Menus événements</a></li>
                <li class="nav-item"><a class="nav-link" href="#traiteur">Traiteur</a></li>
                <li class="nav-item"><a class="nav-link" href="#galerie">Nos réalisations</a></li>
                <li class="nav-item"><a class="nav-link" href="#temoignages">Avis</a></li>
                <li class="nav-item"><a class="nav-link" href="#reservation">Réservation</a></li>
                <li class="nav-item ms-lg-3"><button class="btn btn-gold" data-reservation="restaurant">Réserver</button></li>
            </ul>
        </div>
    </div>
</nav>

<header id="accueil" class="hero">
    <div class="hero-overlay"></div>
    <div class="container hero-content">
        <p class="eyebrow">Cuisine locale & service d’exception</p>
        <h1>Chaque service,<br><em>une belle vue.</em></h1>
        <p class="hero-lead">Des saveurs généreuses, des grillades fumées et un accueil chaleureux pour vos moments les plus précieux.</p>
        <div class="hero-actions">
            <button class="btn btn-gold btn-lg" data-reservation="restaurant">Réserver une table</button>
            <a class="btn btn-outline-light btn-lg" href="#traiteur">Organiser un événement</a>
        </div>
    </div>
</header>

<section class="trust-strip">
    <div class="container">
        <div class="row g-3 text-center">
            <div class="col-md-4"><strong>Fait maison</strong><span>Produits frais</span></div>
            <div class="col-md-4"><strong>Service traiteur</strong><span>Jusqu’à 300 convives</span></div>
            <div class="col-md-4"><strong>Réponse WhatsApp</strong><span>Demande rapide</span></div>
        </div>
    </div>
</section>

<main>
<section id="carte" class="section-space">
    <div class="container">
        <div class="section-heading">
            <p class="eyebrow">À déguster chez nous</p>
            <h2>Nos spécialités</h2>
            <p>Des recettes généreuses préparées à la minute.</p>
        </div>
        <?php if (!$dishes): ?>
        <div class="empty-state"><i class="bi bi-egg-fried"></i><p>Les plats seront bientôt disponibles.</p></div>
        <?php endif ?>
        <div class="row g-4">
        <?php foreach ($dishes as $dish): ?>
            <div class="col-md-6 col-lg-4">
                <article class="dish-card">
                    <div class="dish-art dish-art-<?= (int) $dish['id'] % 5 ?>"<?php if (!empty($dish['image'])): ?> style="background-image:linear-gradient(rgba(20,30,21,.18),rgba(20,30,21,.18)),url('<?= App::e($dish['image']) ?>');background-size:cover;background-position:center"<?php endif ?>>
                        <?php if ($dish['popular']): ?><span class="popular-badge">Populaire</span><?php endif ?>
                        <i class="bi bi-fire"></i>
                    </div>
                    <div class="dish-body">
                        <small><?= App::e($dish['category_name'] ?? 'Spécialité') ?></small>
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <h3><?= App::e($dish['name']) ?></h3>
                            <?php if ($dish['price'] !== null): ?><strong><?= number_format((float) $dish['price'], 0, ',', ' ') ?> FCFA</strong><?php endif ?>
                        </div>
                        <p><?= App::e($dish['description'] ?? '') ?></p>
                        <button class="btn btn-sm btn-outline-dark mt-2" data-reservation="restaurant" data-dish-id="<?= (int) $dish['id'] ?>">Commander</button>
                    </div>
                </article>
            </div>
        <?php endforeach ?>
        </div>
    </div>
</section>

<section id="menus" class="section-space section-dark">
    <div class="container">
        <div class="section-heading light">
            <p class="eyebrow">Pour vos événements</p>
            <h2>Menus sur mesure</h2>
        </div>
        <div class="row g-4">
        <?php foreach ($menus as $menu): ?>
            <div class="col-md-4">
                <article class="event-card">
                    <span class="event-occasion"><?= App::e($menu['occasion']) ?></span>
                    <h3><?= App::e($menu['name']) ?></h3>
                    <p><?= App::e($menu['description'] ?? '') ?></p>
                    <div class="event-meta">
                        <span><i class="bi bi-person"></i> <?= (int) $menu['guest_min'] ?>–<?= (int) ($menu['guest_max'] ?: 300) ?> convives</span>
                        <?php if ($menu['price'] !== null): ?><strong>À partir de <?= number_format((float) $menu['price'], 0, ',', ' ') ?> FCFA</strong><?php endif ?>
                    </div>
                    <button class="btn btn-gold w-100" data-reservation="menu" data-menu-id="<?= (int) $menu['id'] ?>">Choisir ce menu</button>
                </article>
            </div>
        <?php endforeach ?>
        </div>
    </div>
</section>

<section id="traiteur" class="section-space">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="traiteur-photo"><i class="bi bi-cup-hot"></i></div>
            </div>
            <div class="col-lg-6">
                <p class="eyebrow">Service complet</p>
                <h2>Notre service traiteur vient à vous</h2>
                <p class="lead">Mariages, baptêmes, anniversaires ou cérémonies : nous prenons en charge votre réception du menu à la mise en place.</p>
                <div class="service-list">
                    <div><i class="bi bi-check2-circle"></i><span><strong>Équipe disponible</strong><small><?= $capacity ?> serveurs maximum selon les disponibilités</small></span></div>
                    <div><i class="bi bi-check2-circle"></i><span><strong>Menu personnalisé</strong><small>Adapté aux goûts et au nombre de convives</small></span></div>
                    <div><i class="bi bi-check2-circle"></i><span><strong>Devis transparent</strong><small>Déplacement et prestations détaillés</small></span></div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button class="btn btn-dark btn-lg" data-reservation="servers">Réserver des serveurs</button>
                    <button class="btn btn-outline-dark btn-lg" data-reservation="combined">Menu + serveurs</button>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="galerie" class="section-space">
    <div class="container">
        <div class="section-heading">
            <p class="eyebrow">Nos prestations en images</p>
            <h2>La preuve de notre savoir-faire</h2>
            <p>Découvrez nos équipes, nos réalisations et nos événements traiteur.</p>
        </div>
        <?php if (!$gallery): ?>
        <div class="empty-state"><i class="bi bi-images"></i><p>Les réalisations seront bientôt disponibles.</p></div>
        <?php endif ?>
        <div class="row g-3">
        <?php foreach ($gallery as $item): ?>
            <div class="col-md-6 col-lg-4">
                <article class="gallery-card">
                    <?php if ($item['media_type'] === 'video'): ?>
                        <video controls preload="metadata"<?php if (!empty($item['thumbnail_url'])): ?> poster="<?= App::e($item['thumbnail_url']) ?>"<?php endif ?>>
                            <source src="<?= App::e($item['media_url']) ?>">
                        </video>
                    <?php else: ?>
                        <img src="<?= App::e($item['media_url']) ?>" alt="<?= App::e($item['title']) ?>">
                    <?php endif ?>
                    <div class="gallery-caption">
                        <h3><?= App::e($item['title']) ?></h3>
                        <?php if (!empty($item['description'])): ?><p><?= App::e($item['description']) ?></p><?php endif ?>
                    </div>
                </article>
            </div>
        <?php endforeach ?>
        </div>
    </div>
</section>

<section id="temoignages" class="section-space testimonial-section">
    <div class="container">
        <div class="section-heading">
            <p class="eyebrow">Ils nous font confiance</p>
            <h2>Vos mots, notre plus belle récompense</h2>
        </div>
        <?php if (!$testimonials): ?>
        <div class="empty-state"><i class="bi bi-chat-heart"></i><p>Les témoignages clients seront bientôt publiés.</p></div>
        <?php endif ?>
        <div class="row g-4">
        <?php foreach ($testimonials as $testimonial): ?>
            <div class="col-md-6 col-lg-4">
                <article class="testimonial-card">
                    <div class="stars" aria-label="<?= (int) $testimonial['rating'] ?> étoiles"><?= str_repeat('<i class="bi bi-star-fill"></i>', (int) $testimonial['rating']) ?></div>
                    <blockquote>“<?= App::e($testimonial['message']) ?>”</blockquote>
                    <div class="testimonial-author">
                        <?php if (!empty($testimonial['photo_url'])): ?><img src="<?= App::e($testimonial['photo_url']) ?>" alt="<?= App::e($testimonial['author_name']) ?>"><?php else: ?><span class="avatar-fallback"><i class="bi bi-person"></i></span><?php endif ?>
                        <div><strong><?= App::e($testimonial['author_name']) ?></strong><?php if (!empty($testimonial['author_role'])): ?><small><?= App::e($testimonial['author_role']) ?></small><?php endif ?></div>
                    </div>
                </article>
            </div>
        <?php endforeach ?>
        </div>
    </div>
</section>

<section id="reservation" class="reservation-section">
    <div class="container">
        <div class="reservation-panel">
            <div>
                <p class="eyebrow">Une occasion à célébrer ?</p>
                <h2>Envoyez-nous votre demande</h2>
                <p>Nous vous répondrons directement sur WhatsApp.</p>
            </div>
            <button class="btn btn-gold btn-lg" data-reservation="quote">Demander un devis</button>
        </div>
    </div>
</section>
</main>

<footer>
    <div class="container">
        <div class="row gy-4">
            <div class="col-md-5"><h3><?= App::e($restaurantName) ?></h3><p>Restaurant, grillades et service traiteur pour vos plus beaux moments.</p></div>
            <div class="col-md-3"><h4>Liens</h4><a href="#carte">La carte</a><a href="#menus">Menus événements</a><a href="admin/login.php">Administration</a></div>
            <div class="col-md-4"><h4>Réservation</h4><a href="<?= App::whatsappUrl('Bonjour La Belle Vue, je souhaite faire une réservation.') ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> +229 01 97 19 69 84</a></div>
        </div>
        <div class="footer-bottom">© <?= date('Y') ?> <?= App::e($restaurantName) ?></div>
    </div>
</footer>

<div class="modal fade" id="reservationModal" tabindex="-1" aria-labelledby="reservationTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div><p class="eyebrow mb-1">Votre demande</p><h2 class="modal-title fs-4" id="reservationTitle">Réservation</h2></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="reservationForm" class="d-flex flex-column overflow-hidden">
                <div class="modal-body flex-grow-1">
                    <input type="hidden" name="csrf" value="<?= App::e(App::csrfToken()) ?>">
                    <input type="hidden" name="reservation_type" id="reservationType" value="restaurant">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nom complet *</label><input class="form-control" name="customer_name" required></div>
                        <div class="col-md-6"><label class="form-label">Téléphone / WhatsApp *</label><input class="form-control" name="phone" required></div>
                        <div class="col-md-6"><label class="form-label">Adresse e-mail</label><input class="form-control" type="email" name="email"></div>
                        <div class="col-md-6"><label class="form-label">Type d’événement</label><select class="form-select" name="event_type"><option>Restaurant</option><option>Mariage</option><option>Anniversaire</option><option>Baptême</option><option>Cérémonie</option><option>Entreprise</option><option>Autre</option></select></div>
                        <div class="col-md-6"><label class="form-label">Date *</label><input class="form-control" type="date" name="event_date" required></div>
                        <div class="col-md-6"><label class="form-label">Heure</label><input class="form-control" type="time" name="event_time"></div>
                        <div class="col-12 event-fields"><label class="form-label">Lieu de l’événement</label><input class="form-control" name="location" placeholder="Adresse ou commune"></div>
                        <div class="col-12 dish-fields"><label class="form-label">Lieu de livraison / emplacement *</label><input class="form-control" name="dish_location" id="dishLocation" placeholder="Adresse, table ou quartier"></div>
                        <div class="col-12 dish-fields"><label class="form-label">Repas à commander *</label><select class="form-select" name="dish_ids[]" multiple size="6"><?php foreach ($dishes as $dish): ?><option value="<?= (int) $dish['id'] ?>"><?= App::e($dish['name']) ?> - <?= number_format((float)$dish['price'],0,',',' ') ?> FCFA</option><?php endforeach ?></select></div>
                        <div class="col-md-4 event-fields"><label class="form-label">Nombre de convives *</label><input class="form-control" type="number" min="1" name="guest_count"></div>
                        <div class="col-md-4 server-fields"><label class="form-label">Nombre de serveurs</label><input class="form-control" type="number" min="1" max="<?= $capacity ?>" name="server_count"></div>
                        <div class="col-md-4 menu-fields"><label class="form-label">Menu(s)</label><select class="form-select" name="menu_ids[]" multiple size="4" aria-describedby="menuSelectionHelp"><?php foreach ($menus as $menu): ?><option value="<?= (int) $menu['id'] ?>"><?= App::e($menu['name']) ?></option><?php endforeach ?></select><small id="menuSelectionHelp" class="text-muted">Maintenez Ctrl (Windows) ou Cmd (Mac) pour choisir plusieurs menus.</small></div>
                        <div class="col-12"><label class="form-label">Allergies ou restrictions alimentaires</label><textarea class="form-control" name="allergies" rows="2" placeholder="Arachide, fruits de mer, régime..."></textarea></div>
                        <div class="col-12"><label class="form-label">Informations complémentaires</label><textarea class="form-control" name="notes" rows="3" placeholder="Décoration, heure de service, besoins particuliers..."></textarea></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                    <button class="btn btn-whatsapp" type="submit"><i class="bi bi-whatsapp"></i> Envoyer sur WhatsApp</button>
                </div>
            </form>
        </div>
    </div>
</div>

<a class="floating-whatsapp" href="<?= App::whatsappUrl('Bonjour La Belle Vue, je souhaite obtenir des informations.') ?>" target="_blank" rel="noopener" aria-label="Contacter sur WhatsApp"><i class="bi bi-whatsapp"></i></a>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
