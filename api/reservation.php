<?php
// Active les vérifications strictes des types.
declare(strict_types=1);

// Charge les fonctions communes et initialise la session.
require_once __DIR__ . '/../src/App.php';
App::start();
// Définit une réponse JSON pour tous les résultats de cette API.
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    App::json(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}
if (!App::verifyCsrf()) {
    App::json(['success' => false, 'message' => 'Session expirée. Rechargez la page.'], 419);
}

$allowedTypes = ['restaurant', 'servers', 'menu', 'combined', 'quote'];
$type = App::sanitize((string) ($_POST['reservation_type'] ?? ''));
$name = App::sanitize((string) ($_POST['customer_name'] ?? ''));
$phone = App::sanitize((string) ($_POST['phone'] ?? ''));
$email = App::sanitize((string) ($_POST['email'] ?? ''));
$eventType = App::sanitize((string) ($_POST['event_type'] ?? ''));
$eventDate = App::sanitize((string) ($_POST['event_date'] ?? ''));
$eventTime = App::sanitize((string) ($_POST['event_time'] ?? ''));
$location = App::sanitize((string) ($_POST['location'] ?? ''));
$dishLocation = App::sanitize((string) ($_POST['dish_location'] ?? ''));
if ($type === 'restaurant' && $dishLocation !== '') $location = $dishLocation;
$rawDishIds = $_POST['dish_ids'] ?? [];
$dishIds = [];
if (is_array($rawDishIds)) {
    foreach ($rawDishIds as $rawDishId) {
        $dishId = filter_var($rawDishId, FILTER_VALIDATE_INT);
        if ($dishId !== false && $dishId > 0) $dishIds[(int)$dishId]=(int)$dishId;
    }
}
$dishIds=array_values($dishIds);
$guestCount = filter_input(INPUT_POST, 'guest_count', FILTER_VALIDATE_INT);
$serverCount = filter_input(INPUT_POST, 'server_count', FILTER_VALIDATE_INT);
$rawMenuIds = $_POST['menu_ids'] ?? [];
$menuIds = [];
if (is_array($rawMenuIds)) {
    foreach ($rawMenuIds as $rawMenuId) {
        $menuId = filter_var($rawMenuId, FILTER_VALIDATE_INT);
        if ($menuId !== false && $menuId > 0) {
            $menuIds[(int) $menuId] = (int) $menuId;
        }
    }
}
$menuIds = array_values($menuIds);
$primaryMenuId = $menuIds[0] ?? null;
$allergies = App::sanitize((string) ($_POST['allergies'] ?? ''));
$notes = App::sanitize((string) ($_POST['notes'] ?? ''));

if (!in_array($type, $allowedTypes, true) || $name === '' || $phone === '' || $eventDate === '') {
    App::json(['success' => false, 'message' => 'Veuillez renseigner les champs obligatoires.'], 422);
}
if ($type === 'restaurant' && (!$dishIds || $location === '')) {
    App::json(['success' => false, 'message' => 'Sélectionnez au moins un repas et indiquez votre emplacement.'], 422);
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)) {
    App::json(['success' => false, 'message' => 'Date invalide.'], 422);
}
if (in_array($type, ['servers', 'combined'], true) && (!$serverCount || $serverCount < 1)) {
    App::json(['success' => false, 'message' => 'Indiquez le nombre de serveurs.'], 422);
}
if (in_array($type, ['menu', 'combined'], true) && !$menuIds) {
    App::json(['success' => false, 'message' => 'Sélectionnez au moins un menu.'], 422);
}

try {
    $pdo = Database::connection();
    $dishColumn = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='reservation_requests' AND COLUMN_NAME='dish_ids'")->fetchColumn();
    if (!(int) $dishColumn) $pdo->exec("ALTER TABLE reservation_requests ADD COLUMN dish_ids TEXT NULL AFTER menu_ids");
    $capacity = (int) $pdo->query("SELECT available_count FROM server_capacity WHERE id=1")->fetchColumn();
    if ($serverCount && $serverCount > $capacity) {
        App::json(['success' => false, 'message' => "Seulement {$capacity} serveurs sont actuellement disponibles."], 422);
    }

    $reference = 'LBV-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    $stmt = $pdo->prepare("INSERT INTO reservation_requests
        (reference,customer_name,phone,email,reservation_type,event_type,event_date,event_time,location,guest_count,server_count,menu_id,menu_ids,dish_ids,allergies,notes)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $reference, $name, $phone, $email ?: null, $type, $eventType ?: null,
        $eventDate, $eventTime ?: null, $location ?: null,
        $guestCount ?: null, $serverCount ?: null, $primaryMenuId, $menuIds ? json_encode($menuIds) : null, $dishIds ? json_encode($dishIds) : null, $allergies ?: null, $notes ?: null,
    ]);
    $id = (int) $pdo->lastInsertId();

    $labels = [
        'restaurant' => 'Table au restaurant',
        'servers' => 'Réservation de serveurs',
        'menu' => 'Réservation de menu',
        'combined' => 'Réservation combinée menu + serveurs',
        'quote' => 'Demande de devis',
    ];
    $lines = [
        'Bonjour La Belle Vue !',
        "Je souhaite une {$labels[$type]}.",
        "Référence : {$reference}",
        "Nom : {$name}",
        "Téléphone : {$phone}",
    ];
    if ($email) $lines[] = "E-mail : {$email}";
    if ($eventType) $lines[] = "Événement : {$eventType}";
    $lines[] = "Date : {$eventDate}";
    if ($eventTime) $lines[] = "Heure : {$eventTime}";
    if ($location) $lines[] = "Lieu : {$location}";
    if ($guestCount) $lines[] = "Convives : {$guestCount}";
    if ($serverCount) $lines[] = "Serveurs : {$serverCount}";
    if ($menuIds) {
        $placeholders = implode(',', array_fill(0, count($menuIds), '?'));
        $menuNamesStmt = $pdo->prepare("SELECT name FROM menu_packages WHERE id IN ($placeholders) ORDER BY FIELD(id," . implode(',', $menuIds) . ")");
        $menuNamesStmt->execute($menuIds);
        $menuNames = $menuNamesStmt->fetchAll(PDO::FETCH_COLUMN);
        if ($menuNames) $lines[] = 'Menus : ' . implode(', ', $menuNames);
    }
    if ($dishIds) {
        $placeholders = implode(',', array_fill(0, count($dishIds), '?'));
        $dishNamesStmt = $pdo->prepare("SELECT name FROM dishes WHERE id IN ($placeholders)");
        $dishNamesStmt->execute($dishIds);
        $dishNames = $dishNamesStmt->fetchAll(PDO::FETCH_COLUMN);
        if ($dishNames) $lines[] = 'Repas : ' . implode(', ', $dishNames);
    }
    if ($allergies) $lines[] = "Allergies / restrictions : {$allergies}";
    if ($notes) $lines[] = "Informations : {$notes}";

    $stmt = $pdo->prepare("UPDATE reservation_requests SET whatsapp_sent=1 WHERE id=?");
    $stmt->execute([$id]);

    App::json([
        'success' => true,
        'reference' => $reference,
        'whatsapp_url' => App::whatsappUrl(implode("\n", $lines)),
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    App::json(['success' => false, 'message' => 'La demande n’a pas pu être enregistrée.'], 500);
}
