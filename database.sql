
-- Comptes administrateurs autorisés à accéder au tableau de bord.
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Catégories utilisées pour organiser les plats dans la carte.
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Plats commandables affichés aux clients.
CREATE TABLE IF NOT EXISTS dishes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NULL,
    image VARCHAR(255) NULL,
    popular TINYINT(1) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Identité visible du restaurant et numéro WhatsApp configurables.
CREATE TABLE IF NOT EXISTS restaurant_settings (
    id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
    restaurant_name VARCHAR(150) NOT NULL DEFAULT 'La Belle Vue',
    logo VARCHAR(255) NULL,
    whatsapp_number VARCHAR(30) NOT NULL DEFAULT '2290197196984',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Menus proposés pour les mariages, anniversaires et autres événements.
CREATE TABLE IF NOT EXISTS menu_packages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    occasion VARCHAR(100) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NULL,
    image VARCHAR(255) NULL,
    guest_min INT UNSIGNED NOT NULL DEFAULT 1,
    guest_max INT UNSIGNED NULL,
    active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Demandes de réservation envoyées par les clients.
CREATE TABLE IF NOT EXISTS reservation_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(30) NOT NULL UNIQUE,
    customer_name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(190) NULL,
    reservation_type ENUM('restaurant','servers','menu','combined','quote') NOT NULL,
    event_type VARCHAR(100) NULL,
    event_date DATE NULL,
    event_time TIME NULL,
    location VARCHAR(255) NULL,
    guest_count INT UNSIGNED NULL,
    server_count INT UNSIGNED NULL,
    menu_id INT UNSIGNED NULL,
    menu_ids TEXT NULL,
    dish_ids TEXT NULL,
    menu_details TEXT NULL,
    allergies TEXT NULL,
    travel_fee DECIMAL(10,2) NULL,
    notes TEXT NULL,
    status ENUM('nouvelle','en_attente','confirme','terminee','annulee') NOT NULL DEFAULT 'nouvelle',
    whatsapp_sent TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (menu_id) REFERENCES menu_packages(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Historique des changements de statut d’une demande.
CREATE TABLE IF NOT EXISTS request_status_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    status VARCHAR(30) NOT NULL,
    note TEXT NULL,
    changed_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES reservation_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Nombre de serveurs disponibles pour les prestations.
CREATE TABLE IF NOT EXISTS server_capacity (
    id TINYINT UNSIGNED PRIMARY KEY,
    available_count INT UNSIGNED NOT NULL DEFAULT 20,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Compteur d’échecs de connexion et durée du blocage temporaire.
CREATE TABLE IF NOT EXISTS login_attempts (
    ip VARCHAR(45) PRIMARY KEY,
    failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    last_attempt DATETIME NULL
) ENGINE=InnoDB;

-- Photos et vidéos publiées dans la galerie.
CREATE TABLE IF NOT EXISTS gallery_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    media_type ENUM('image','video') NOT NULL DEFAULT 'image',
    media_url VARCHAR(255) NOT NULL,
    thumbnail_url VARCHAR(255) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Avis clients publiés sur la page publique.
CREATE TABLE IF NOT EXISTS testimonials (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    author_name VARCHAR(150) NOT NULL,
    author_role VARCHAR(150) NULL,
    message TEXT NOT NULL,
    rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
    photo_url VARCHAR(255) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_testimonial_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

INSERT IGNORE INTO restaurant_settings (id,restaurant_name,whatsapp_number)
VALUES (1,'La Belle Vue','2290197196984');

INSERT IGNORE INTO users (name,email,password_hash)
VALUES ('Administrateur','duskaudace@gmail.com','$2y$10$B4.TmjbstCZkGRZgKjmWG.o21wI7F.lgvxzvo3I2IuO4aILAExh8q');

INSERT IGNORE INTO server_capacity (id,available_count) VALUES (1,20);

INSERT IGNORE INTO categories (id,name,slug,sort_order) VALUES
    (1,'Spécialités','specialites',1),
    (2,'Sauces','sauces',2),
    (3,'Riz','riz',3),
    (4,'Grillades','grillades',4);

INSERT IGNORE INTO dishes (id,category_id,name,description,price,popular,active) VALUES
    (1,1,'Michoui','Brochettes fumées au feu de bois, finement assaisonnées.',8500,1,1),
    (2,3,'Riz cantonais','Riz sauté aux légumes, œufs et saveurs maison.',5500,1,1),
    (3,2,'Sauce de mouton','Viande mijotée dans une sauce riche aux épices locales.',9000,1,1),
    (4,4,'Poulet braisé','Poulet mariné et grillé à la perfection.',6500,1,1),
    (5,2,'Sauce gombo','Gombo fondant accompagné de viande au choix.',7000,0,1);
