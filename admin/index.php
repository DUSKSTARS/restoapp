<?php
// Active les vérifications strictes des types.
declare(strict_types=1);

// Charge les fonctions communes à l’administration.
require_once __DIR__ . '/../src/App.php';
App::start();
App::requireAdmin();

$pdo = Database::connection();
$pdo->exec("CREATE TABLE IF NOT EXISTS restaurant_settings (
    id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
    restaurant_name VARCHAR(150) NOT NULL DEFAULT 'La Belle Vue',
    logo VARCHAR(255) NULL,
    whatsapp_number VARCHAR(30) NOT NULL DEFAULT '2290197196984',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB");
$pdo->exec("INSERT IGNORE INTO restaurant_settings (id,restaurant_name,whatsapp_number) VALUES (1,'La Belle Vue','2290197196984')");
$stats = [
    'nouvelle' => (int) $pdo->query("SELECT COUNT(*) FROM reservation_requests WHERE status='nouvelle'")->fetchColumn(),
    'all' => (int) $pdo->query("SELECT COUNT(*) FROM reservation_requests")->fetchColumn(),
    'dishes' => (int) $pdo->query("SELECT COUNT(*) FROM dishes")->fetchColumn(),
    'menus' => (int) $pdo->query("SELECT COUNT(*) FROM menu_packages")->fetchColumn(),
];
$requests = $pdo->query("SELECT r.*, m.name AS menu_name FROM reservation_requests r LEFT JOIN menu_packages m ON m.id=r.menu_id ORDER BY r.created_at DESC LIMIT 100")->fetchAll();
$dishes = $pdo->query("SELECT d.*, c.name AS category_name FROM dishes d LEFT JOIN categories c ON c.id=d.category_id ORDER BY d.id")->fetchAll();
$menus = $pdo->query("SELECT * FROM menu_packages ORDER BY id")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();
$settings = $pdo->query("SELECT * FROM restaurant_settings WHERE id=1")->fetch();
if (!$settings) $settings=['restaurant_name'=>'La Belle Vue','logo'=>null,'whatsapp_number'=>'2290197196984'];
$gallery = $pdo->query("SELECT * FROM gallery_items ORDER BY sort_order ASC, id DESC")->fetchAll();
$testimonials = $pdo->query("SELECT * FROM testimonials ORDER BY id DESC")->fetchAll();
$capacityRow = $pdo->query("SELECT available_count FROM server_capacity WHERE id=1")->fetch();
$capacity = (int) ($capacityRow['available_count'] ?? 20);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Administration | <?= App::e((string)$settings['restaurant_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
</head>
<body>
<aside class="sidebar">
    <div class="brand"><?php if (!empty($settings['logo'])): ?><img src="<?= App::e(App::imageUrl($settings['logo'])) ?>" alt="" style="width:46px;height:46px;object-fit:cover;border-radius:50%"><?php else: ?><span><?= App::e(strtoupper(substr((string)$settings['restaurant_name'],0,3))) ?></span><?php endif ?><strong><?= App::e((string)$settings['restaurant_name']) ?></strong></div>
    <nav>
        <button class="side-link active" data-tab="dashboard"><i class="bi bi-grid"></i> Tableau de bord</button>
        <button class="side-link" data-tab="requests"><i class="bi bi-calendar-check"></i> Réservations</button>
        <button class="side-link" data-tab="dishes"><i class="bi bi-egg-fried"></i> Carte du restaurant</button>
        <button class="side-link" data-tab="menus"><i class="bi bi-journal-richtext"></i> Menus événementiels</button>
        <button class="side-link" data-tab="gallery"><i class="bi bi-images"></i> Galerie & vidéos</button>
        <button class="side-link" data-tab="testimonials"><i class="bi bi-chat-heart"></i> Témoignages</button>
        <button class="side-link" data-tab="settings"><i class="bi bi-gear"></i> Paramètres</button>
    </nav>
    <a class="logout" href="logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
</aside>

<main class="main">
    <header class="topbar"><div><small>Administration</small><h1>Bonjour, <?= App::e((string) ($_SESSION['admin_name'] ?? 'Administrateur')) ?></h1></div><a class="btn btn-outline-dark" href="../index.php" target="_blank">Voir le site</a></header>

    <section class="tab-panel active" id="dashboard">
        <div class="row g-3 mb-4">
            <div class="col-md-3"><article class="stat-card gold"><i class="bi bi-bell"></i><strong><?= $stats['nouvelle'] ?></strong><span>Nouvelles demandes</span></article></div>
            <div class="col-md-3"><article class="stat-card"><i class="bi bi-calendar2-event"></i><strong><?= $stats['all'] ?></strong><span>Demandes totales</span></article></div>
            <div class="col-md-3"><article class="stat-card"><i class="bi bi-egg-fried"></i><strong><?= $stats['dishes'] ?></strong><span>Plats</span></article></div>
            <div class="col-md-3"><article class="stat-card"><i class="bi bi-book"></i><strong><?= $stats['menus'] ?></strong><span>Menus</span></article></div>
        </div>
        <article class="panel"><div class="panel-head"><h2>Dernières demandes</h2><button class="btn btn-sm btn-dark" data-tab-action="requests">Voir tout</button></div>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Référence</th><th>Client</th><th>Type</th><th>Date</th><th>Statut</th></tr></thead><tbody>
            <?php foreach (array_slice($requests,0,8) as $r): ?><tr><td><strong><?= App::e($r['reference']) ?></strong></td><td><?= App::e($r['customer_name']) ?><small class="d-block text-muted"><?= App::e($r['phone']) ?></small></td><td><?= App::e($r['reservation_type']) ?></td><td><?= $r['event_date'] ? date('d/m/Y', strtotime($r['event_date'])) : '—' ?></td><td><?= statusBadge($r['status']) ?></td></tr><?php endforeach ?>
            </tbody></table></div>
        </article>
    </section>

    <section class="tab-panel" id="requests">
        <article class="panel"><div class="panel-head"><h2>Demandes de réservation</h2></div>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Référence</th><th>Client</th><th>Prestation</th><th>Événement</th><th>Convives</th><th>Statut</th><th></th></tr></thead><tbody>
            <?php foreach ($requests as $r): ?><tr data-request="<?= (int) $r['id'] ?>"><td><strong><?= App::e($r['reference']) ?></strong><small class="d-block text-muted"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></small></td><td><?= App::e($r['customer_name']) ?><small class="d-block text-muted"><?= App::e($r['phone']) ?></small></td><td><?= App::e($r['reservation_type']) ?><?= $r['menu_name'] ? '<small class="d-block">'.App::e($r['menu_name']).'</small>' : '' ?></td><td><?= App::e((string) ($r['event_type'] ?: '—')) ?><small class="d-block"><?= $r['event_date'] ? date('d/m/Y', strtotime($r['event_date'])) : '' ?></small></td><td><?= $r['guest_count'] ?: '—' ?><?= $r['server_count'] ? '<small class="d-block">'.$r['server_count'].' serveur(s)</small>' : '' ?></td><td><select class="form-select form-select-sm status-select"><?= statusOptions($r['status']) ?></select></td><td><button class="btn btn-sm btn-outline-dark request-details" title="Voir les détails"><i class="bi bi-eye"></i></button></td></tr><?php endforeach ?>
            </tbody></table></div>
        </article>
    </section>

    <section class="tab-panel" id="dishes">
        <article class="panel mb-4"><div class="panel-head"><h2>Catégories des repas</h2><button class="btn btn-gold" id="addCategory">Ajouter une catégorie</button></div>
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nom</th><th>Ordre</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($categories as $category): ?><tr data-category="<?= (int)$category['id'] ?>"><td><?= App::e($category['name']) ?></td><td><?= (int)$category['sort_order'] ?></td><td class="text-end"><button class="btn btn-sm btn-outline-dark edit-category"><i class="bi bi-pencil"></i></button> <button class="btn btn-sm btn-outline-danger delete-category"><i class="bi bi-trash"></i></button></td></tr><?php endforeach ?>
        </tbody></table></div></article>
        <article class="panel"><div class="panel-head"><h2>Carte du restaurant</h2><button class="btn btn-gold" id="addDish">Ajouter un plat</button></div>
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Plat</th><th>Catégorie</th><th>Prix</th><th>Populaire</th><th>Actif</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($dishes as $d): ?><tr data-dish="<?= (int) $d['id'] ?>"><td><strong><?= App::e($d['name']) ?></strong></td><td><?= App::e((string) ($d['category_name'] ?: '—')) ?></td><td><?= $d['price'] !== null ? number_format((float)$d['price'],0,',',' ').' FCFA' : '—' ?></td><td><input type="checkbox" class="dish-popular" <?= $d['popular']?'checked':'' ?>></td><td><input type="checkbox" class="dish-active" <?= $d['active']?'checked':'' ?>></td><td class="text-end"><div class="btn-group"><button class="btn btn-sm btn-outline-dark view-dish" title="Voir"><i class="bi bi-eye"></i></button><button class="btn btn-sm btn-outline-dark edit-dish" title="Modifier"><i class="bi bi-pencil"></i></button><button class="btn btn-sm btn-outline-danger delete-dish" title="Supprimer"><i class="bi bi-trash"></i></button></div></td></tr><?php endforeach ?>
        </tbody></table></div></article>
    </section>

    <section class="tab-panel" id="menus">
        <article class="panel"><div class="panel-head"><h2>Menus événementiels</h2><button class="btn btn-gold" id="addMenu">Ajouter un menu</button></div>
        <div class="row g-3"><?php foreach ($menus as $m): ?><div class="col-lg-4"><article class="menu-admin-card" data-menu="<?= (int)$m['id'] ?>"><span><?= App::e($m['occasion']) ?></span><h3><?= App::e($m['name']) ?></h3><p><?= App::e((string)$m['description']) ?></p><strong><?= $m['price'] !== null ? number_format((float)$m['price'],0,',',' ').' FCFA' : 'Sur devis' ?></strong><div class="mt-3 d-flex gap-2"><button class="btn btn-sm btn-outline-dark edit-menu">Modifier</button><button class="btn btn-sm btn-outline-danger delete-menu"><i class="bi bi-trash"></i></button></div></article></div><?php endforeach ?></div>
        </article>
    </section>

    <section class="tab-panel" id="gallery">
        <article class="panel">
            <div class="panel-head"><h2>Galerie photos & vidéos</h2><button class="btn btn-gold" id="addGallery">Ajouter un média</button></div>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Aperçu</th><th>Titre</th><th>Type</th><th>Ordre</th><th>Publication</th><th class="text-end">Actions</th></tr></thead><tbody>
            <?php foreach ($gallery as $item): ?><tr data-gallery="<?= (int)$item['id'] ?>">
                <td><?php if ($item['media_type'] === 'image'): ?><img src="<?= App::e($item['media_url']) ?>" alt="" style="width:70px;height:48px;object-fit:cover;border-radius:3px"><?php else: ?><span class="badge text-bg-dark"><i class="bi bi-play-btn"></i> Vidéo</span><?php endif ?></td>
                <td><strong><?= App::e($item['title']) ?></strong></td><td><?= $item['media_type'] === 'video' ? 'Vidéo' : 'Image' ?></td><td><?= (int)$item['sort_order'] ?></td>
                <td><input type="checkbox" class="gallery-active" <?= $item['active']?'checked':'' ?>></td>
                <td class="text-end"><div class="btn-group"><button class="btn btn-sm btn-outline-dark edit-gallery"><i class="bi bi-pencil"></i></button><button class="btn btn-sm btn-outline-danger delete-gallery"><i class="bi bi-trash"></i></button></div></td>
            </tr><?php endforeach ?>
            </tbody></table></div>
        </article>
    </section>

    <section class="tab-panel" id="testimonials">
        <article class="panel">
            <div class="panel-head"><h2>Témoignages clients</h2><button class="btn btn-gold" id="addTestimonial">Ajouter un témoignage</button></div>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Client</th><th>Avis</th><th>Note</th><th>Publication</th><th class="text-end">Actions</th></tr></thead><tbody>
            <?php foreach ($testimonials as $testimonial): ?><tr data-testimonial="<?= (int)$testimonial['id'] ?>">
                <td><strong><?= App::e($testimonial['author_name']) ?></strong><small class="d-block text-muted"><?= App::e((string)$testimonial['author_role']) ?></small></td>
                <td style="max-width:420px"><?= App::e($testimonial['message']) ?></td><td><?= (int)$testimonial['rating'] ?>/5</td>
                <td><input type="checkbox" class="testimonial-active" <?= $testimonial['active']?'checked':'' ?>></td>
                <td class="text-end"><div class="btn-group"><button class="btn btn-sm btn-outline-dark edit-testimonial"><i class="bi bi-pencil"></i></button><button class="btn btn-sm btn-outline-danger delete-testimonial"><i class="bi bi-trash"></i></button></div></td>
            </tr><?php endforeach ?>
            </tbody></table></div>
        </article>
    </section>

    <section class="tab-panel" id="settings">
        <article class="panel mb-4"><h2>Identité du restaurant</h2><form id="settingsForm" enctype="multipart/form-data"><input type="hidden" name="action" value="settings_save"><input type="hidden" name="csrf" value="<?= App::e(App::csrfToken()) ?>"><div class="row g-3"><div class="col-md-5"><label class="form-label">Nom du restaurant</label><input class="form-control" name="restaurant_name" value="<?= App::e((string)$settings['restaurant_name']) ?>" required></div><div class="col-md-5"><label class="form-label">Numéro WhatsApp</label><input class="form-control" name="whatsapp_number" value="<?= App::e((string)$settings['whatsapp_number']) ?>" required></div><div class="col-md-2 d-flex align-items-end"><button class="btn btn-dark w-100">Enregistrer</button></div><div class="col-md-6"><label class="form-label">Logo depuis la galerie</label><input class="form-control" type="file" name="logo" accept="image/*"></div><div class="col-md-6"><?php if (!empty($settings['logo'])): ?><img src="<?= App::e(App::imageUrl($settings['logo'])) ?>" alt="Logo" style="height:70px;width:70px;object-fit:cover;border-radius:8px"><?php endif ?></div></div></form></article>
        <div class="row g-4"><div class="col-lg-6"><article class="panel"><h2>Capacité de service</h2><p>Nombre maximum de serveurs disponibles simultanément.</p><form id="capacityForm"><input type="hidden" name="action" value="capacity"><div class="input-group"><input class="form-control" type="number" min="0" name="available_count" value="<?= $capacity ?>" required><button class="btn btn-dark">Enregistrer</button></div></form></article></div>
        <div class="col-lg-6"><article class="panel"><h2>Modifier le mot de passe</h2><form id="passwordForm"><input type="hidden" name="action" value="password"><div class="mb-3"><label class="form-label">Mot de passe actuel</label><input class="form-control" type="password" name="current_password" required></div><div class="mb-3"><label class="form-label">Nouveau mot de passe</label><input class="form-control" type="password" minlength="8" name="new_password" required></div><button class="btn btn-dark">Changer</button></form></article></div></div>
    </section>
</main>

<div class="modal fade" id="crudModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="crudTitle"></h2><button class="btn-close" data-bs-dismiss="modal"></button></div><form id="crudForm" class="d-flex flex-column overflow-hidden" enctype="multipart/form-data"><input type="hidden" name="action" id="crudAction"><input type="hidden" name="id" id="crudId"><input type="hidden" name="csrf" value="<?= App::e(App::csrfToken()) ?>"><div class="modal-body" id="crudBody"></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button class="btn btn-gold" type="submit">Enregistrer</button></div></form></div></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="../assets/js/admin.js"></script>
</body>
</html>
<?php
function statusBadge(string $status): string {
    $labels=['nouvelle'=>'Nouvelle','en_attente'=>'En attente','confirme'=>'Confirmée','terminee'=>'Terminée','annulee'=>'Annulée'];
    $classes=['nouvelle'=>'warning','en_attente'=>'secondary','confirme'=>'success','terminee'=>'dark','annulee'=>'danger'];
    return '<span class="badge text-bg-'.$classes[$status].'">'.App::e($labels[$status] ?? $status).'</span>';
}
function statusOptions(string $current): string {
    $options=['nouvelle'=>'Nouvelle','en_attente'=>'En attente','confirme'=>'Confirmée','terminee'=>'Terminée','annulee'=>'Annulée'];
    $html='';
    foreach($options as $value=>$label){$html.='<option value="'.$value.'"'.($value==$current?' selected':'').'>'.$label.'</option>';}
    return $html;
}
