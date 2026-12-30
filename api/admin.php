<?php
// Active les vérifications strictes des types.
declare(strict_types=1);

// Charge les fonctions communes à l’administration.
require_once __DIR__ . '/../src/App.php';
App::start();
// Protège toute cette API : seul un administrateur connecté peut l’utiliser.
App::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') App::json(['success'=>false,'message'=>'Méthode non autorisée'],405);
if (!App::verifyCsrf()) App::json(['success'=>false,'message'=>'Session expirée'],419);

$action = App::sanitize((string) ($_POST['action'] ?? ''));
$pdo = Database::connection();
$pdo->exec("CREATE TABLE IF NOT EXISTS restaurant_settings (
    id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
    restaurant_name VARCHAR(150) NOT NULL DEFAULT 'La Belle Vue',
    logo VARCHAR(255) NULL,
    whatsapp_number VARCHAR(30) NOT NULL DEFAULT '2290197196984',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB");
$pdo->exec("INSERT IGNORE INTO restaurant_settings (id,restaurant_name,whatsapp_number) VALUES (1,'La Belle Vue','2290197196984')");

function storeImage(array $file, string $folder): string
{
    if (!isset($file['error']) || is_array($file['error'])) throw new InvalidArgumentException('Fichier invalide.');
    if ($file['error'] !== UPLOAD_ERR_OK) throw new InvalidArgumentException('Le téléversement du fichier a échoué.');
    if ($file['size'] > 10 * 1024 * 1024) throw new InvalidArgumentException('Le fichier ne doit pas dépasser 10 Mo.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    if (!in_array($mime,$allowed,true)) throw new InvalidArgumentException('Format d’image non autorisé.');
    $dir = __DIR__.'/../images/'.$folder;
    if (!is_dir($dir) && !mkdir($dir,0775,true)) throw new RuntimeException('Impossible de créer le dossier images.');
    $extension = $mime === 'image/jpeg' ? 'jpg' : ($mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'gif'));
    $name = $folder.'-'.bin2hex(random_bytes(8)).'.'.$extension;
    if (!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)) throw new RuntimeException('Impossible d’enregistrer l’image.');
    return 'images/'.$folder.'/'.$name;
}

try {
    if ($action === 'heartbeat') {
        $_SESSION['admin_last_activity'] = time();
        App::json(['success'=>true]);
    }
    if ($action === 'status') {
        $id = (int) ($_POST['id'] ?? 0);
        $status = App::sanitize((string) ($_POST['status'] ?? ''));
        $allowed=['nouvelle','en_attente','confirme','terminee','annulee'];
        if (!$id || !in_array($status,$allowed,true)) throw new InvalidArgumentException('Statut invalide.');
        $pdo->prepare("UPDATE reservation_requests SET status=? WHERE id=?")->execute([$status,$id]);
        $pdo->prepare("INSERT INTO request_status_history (request_id,status,changed_by) VALUES (?,?,?)")->execute([$id,$status,(int)$_SESSION['admin_id']]);
        App::json(['success'=>true,'message'=>'Statut mis à jour']);
    }
    if ($action === 'capacity') {
        $count = filter_input(INPUT_POST,'available_count',FILTER_VALIDATE_INT);
        if ($count === false || $count === null || $count < 0) throw new InvalidArgumentException('Capacité invalide.');
        $pdo->prepare("INSERT INTO server_capacity (id,available_count) VALUES (1,?) ON DUPLICATE KEY UPDATE available_count=?")->execute([$count,$count]);
        App::json(['success'=>true,'message'=>'Capacité mise à jour']);
    }
    if ($action === 'password') {
        $current=(string)($_POST['current_password']??'');
        $new=(string)($_POST['new_password']??'');
        if (strlen($new)<8) throw new InvalidArgumentException('Le nouveau mot de passe doit contenir au moins 8 caractères.');
        $stmt=$pdo->prepare("SELECT password_hash FROM users WHERE id=?");
        $stmt->execute([(int)$_SESSION['admin_id']]);
        $hash=(string)$stmt->fetchColumn();
        if (!password_verify($current,$hash)) throw new InvalidArgumentException('Mot de passe actuel incorrect.');
        $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),(int)$_SESSION['admin_id']]);
        App::json(['success'=>true,'message'=>'Mot de passe modifié']);
    }
    if ($action === 'settings_save') {
        $name=App::sanitize((string)($_POST['restaurant_name']??''));
        $whatsapp=trim(preg_replace('/[^0-9]/','',(string)($_POST['whatsapp_number']??'')));
        if($name===''||$whatsapp==='') throw new InvalidArgumentException('Le nom et le numéro WhatsApp sont obligatoires.');
        $logo=null;
        if(!empty($_FILES['logo']['name'])) $logo=storeImage($_FILES['logo'],'logo');
        if($logo){
            $old=$pdo->query("SELECT logo FROM restaurant_settings WHERE id=1")->fetchColumn();
            $pdo->prepare("INSERT INTO restaurant_settings (id,restaurant_name,logo,whatsapp_number) VALUES (1,?,?,?) ON DUPLICATE KEY UPDATE restaurant_name=?,logo=?,whatsapp_number=?")->execute([$name,$logo,$whatsapp,$name,$logo,$whatsapp]);
            if(is_string($old)&&str_starts_with($old,'images/')) @unlink(__DIR__.'/../'.$old);
        }else{
            $pdo->prepare("INSERT INTO restaurant_settings (id,restaurant_name,whatsapp_number) VALUES (1,?,?) ON DUPLICATE KEY UPDATE restaurant_name=?,whatsapp_number=?")->execute([$name,$whatsapp,$name,$whatsapp]);
        }
        App::json(['success'=>true,'message'=>'Paramètres du restaurant enregistrés']);
    }
    if ($action === 'category_save') {
        $id=(int)($_POST['id']??0);$name=App::sanitize((string)($_POST['name']??''));$sort=(int)($_POST['sort_order']??0);
        if($name==='') throw new InvalidArgumentException('Le nom de la catégorie est obligatoire.');
        $slug=strtolower(trim(preg_replace('/[^a-z0-9]+/','-',iconv('UTF-8','ASCII//TRANSLIT',$name)),'-'));
        if($id)$pdo->prepare("UPDATE categories SET name=?,slug=?,sort_order=? WHERE id=?")->execute([$name,$slug,$sort,$id]);
        else $pdo->prepare("INSERT INTO categories (name,slug,sort_order) VALUES (?,?,?)")->execute([$name,$slug,$sort]);
        App::json(['success'=>true,'message'=>'Catégorie enregistrée']);
    }
    if ($action === 'category_delete') {
        $id=(int)($_POST['id']??0);$pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
        App::json(['success'=>true,'message'=>'Catégorie supprimée']);
    }
    if ($action === 'dish_save') {
        $id=(int)($_POST['id']??0);
        $name=App::sanitize((string)($_POST['name']??''));
        $category=(int)($_POST['category_id']??0);
        $description=App::sanitize((string)($_POST['description']??''));
        $price=($_POST['price']??'')!==''?(float)$_POST['price']:null;
        $image='';
        if(!empty($_FILES['image']['name'])) $image=storeImage($_FILES['image'],'dishes');
        if($id && $image===''){
            $image=(string)$pdo->query("SELECT image FROM dishes WHERE id=".(int)$id)->fetchColumn();
        }
        $popular=isset($_POST['popular'])?1:0;
        $active=isset($_POST['active'])?1:0;
        if($name==='') throw new InvalidArgumentException('Le nom du plat est obligatoire.');
        if($price !== null && $price < 0) throw new InvalidArgumentException('Le prix ne peut pas être négatif.');
        if($id){$pdo->prepare("UPDATE dishes SET category_id=?,name=?,description=?,price=?,image=?,popular=?,active=? WHERE id=?")->execute([$category?:null,$name,$description,$price,$image ?: null,$popular,$active,$id]);}
        else {$pdo->prepare("INSERT INTO dishes (category_id,name,description,price,image,popular,active) VALUES (?,?,?,?,?,?,?)")->execute([$category?:null,$name,$description,$price,$image ?: null,$popular,$active]);}
        App::json(['success'=>true,'message'=>'Plat enregistré']);
    }
    if ($action === 'dish_get') {
        $id=(int)($_POST['id']??0);
        $stmt=$pdo->prepare("SELECT d.*, c.name AS category_name FROM dishes d LEFT JOIN categories c ON c.id=d.category_id WHERE d.id=?");
        $stmt->execute([$id]);
        $dish=$stmt->fetch();
        if (!$dish) throw new InvalidArgumentException('Plat introuvable.');
        App::json(['success'=>true,'dish'=>$dish]);
    }
    if ($action === 'dish_categories') {
        $categories=$pdo->query("SELECT id,name FROM categories ORDER BY sort_order,name")->fetchAll();
        App::json(['success'=>true,'categories'=>$categories]);
    }
    if ($action === 'dish_toggle') {
        $id=(int)($_POST['id']??0); $field=App::sanitize((string)($_POST['field']??''));
        if(!in_array($field,['popular','active'],true)) throw new InvalidArgumentException('Champ invalide.');
        $value=(int)($_POST['value']??0);
        $pdo->prepare("UPDATE dishes SET $field=? WHERE id=?")->execute([$value,$id]);
        App::json(['success'=>true]);
    }
    if ($action === 'dish_delete') {
        $id=(int)($_POST['id']??0);
        $image=(string)$pdo->query("SELECT image FROM dishes WHERE id=".(int)$id)->fetchColumn();
        $pdo->prepare("DELETE FROM dishes WHERE id=?")->execute([$id]);
        if(str_starts_with($image,'images/')) @unlink(__DIR__.'/../'.$image);
        App::json(['success'=>true,'message'=>'Plat supprimé']);
    }
    if ($action === 'gallery_save') {
        $id=(int)($_POST['id']??0);
        $title=App::sanitize((string)($_POST['title']??''));
        $description=App::sanitize((string)($_POST['description']??''));
        $mediaType=App::sanitize((string)($_POST['media_type']??'image'));
        $mediaUrl='';
        $thumbnailUrl='';
        $sortOrder=(int)($_POST['sort_order']??0);
        $active=isset($_POST['active'])?1:0;
        if($title==='') throw new InvalidArgumentException('Le titre est obligatoire.');
        if(!in_array($mediaType,['image','video'],true)) throw new InvalidArgumentException('Type de média invalide.');

        if (!empty($_FILES['media_file']['name'])) {
            $file=$_FILES['media_file'];
            if (!isset($file['error']) || is_array($file['error'])) throw new InvalidArgumentException('Fichier invalide.');
            if ($file['error']!==UPLOAD_ERR_OK) throw new InvalidArgumentException('Le téléversement du fichier a échoué.');
            if ($file['size']>20*1024*1024) throw new InvalidArgumentException('Le fichier ne doit pas dépasser 20 Mo.');
            $finfo=new finfo(FILEINFO_MIME_TYPE);
            $mime=$finfo->file($file['tmp_name']);
            $allowedImage=['image/jpeg','image/png','image/webp','image/gif'];
            $allowedVideo=['video/mp4','video/webm','video/ogg'];
            $allowed=$mediaType==='video'?$allowedVideo:$allowedImage;
            if(!in_array($mime,$allowed,true)) throw new InvalidArgumentException('Format de fichier non autorisé.');
            $dir=__DIR__.'/../images/gallery';
            if(!is_dir($dir)&&!mkdir($dir,0775,true)) throw new RuntimeException('Impossible de créer le dossier des médias.');
            $extension=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
            $safeName=$mediaType.'-'.bin2hex(random_bytes(8)).($extension?'.'.$extension:'');
            if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$safeName)) throw new RuntimeException('Impossible d’enregistrer le fichier.');
            $mediaUrl='images/gallery/'.$safeName;
        }
        if (!empty($_FILES['thumbnail_file']['name'])) {
            $thumbnailUrl=storeImage($_FILES['thumbnail_file'],'gallery');
        }
        if($id && $mediaUrl===''){
            $mediaUrl=(string)$pdo->query("SELECT media_url FROM gallery_items WHERE id=".(int)$id)->fetchColumn();
        }
        if($id && $thumbnailUrl===''){
            $thumbnailUrl=(string)$pdo->query("SELECT thumbnail_url FROM gallery_items WHERE id=".(int)$id)->fetchColumn();
        }
        if($mediaUrl==='') throw new InvalidArgumentException('Ajoutez une image ou une vidéo.');
        if($id){$pdo->prepare("UPDATE gallery_items SET title=?,description=?,media_type=?,media_url=?,thumbnail_url=?,active=?,sort_order=? WHERE id=?")->execute([$title,$description,$mediaType,$mediaUrl,$thumbnailUrl?:null,$active,$sortOrder,$id]);}
        else{$pdo->prepare("INSERT INTO gallery_items (title,description,media_type,media_url,thumbnail_url,active,sort_order) VALUES (?,?,?,?,?,?,?)")->execute([$title,$description,$mediaType,$mediaUrl,$thumbnailUrl?:null,$active,$sortOrder]);}
        App::json(['success'=>true,'message'=>'Média enregistré']);
    }
    if ($action === 'gallery_get') {
        $id=(int)($_POST['id']??0);
        $stmt=$pdo->prepare("SELECT * FROM gallery_items WHERE id=?");$stmt->execute([$id]);$item=$stmt->fetch();
        if(!$item) throw new InvalidArgumentException('Média introuvable.');
        App::json(['success'=>true,'item'=>$item]);
    }
    if ($action === 'gallery_toggle') {
        $id=(int)($_POST['id']??0);$value=(int)($_POST['value']??0);
        $pdo->prepare("UPDATE gallery_items SET active=? WHERE id=?")->execute([$value,$id]);App::json(['success'=>true]);
    }
    if ($action === 'gallery_delete') {
        $id=(int)($_POST['id']??0);
        $stmt=$pdo->prepare("SELECT media_url,thumbnail_url FROM gallery_items WHERE id=?");$stmt->execute([$id]);$item=$stmt->fetch();
        $pdo->prepare("DELETE FROM gallery_items WHERE id=?")->execute([$id]);
        if($item){foreach([($item['media_url']??null),($item['thumbnail_url']??null)] as $path){        if($path&&str_starts_with($path,'images/')){@unlink(__DIR__.'/../'.$path);}}}
        App::json(['success'=>true,'message'=>'Média supprimé']);
    }
    if ($action === 'testimonial_save') {
        $id=(int)($_POST['id']??0);
        $author=App::sanitize((string)($_POST['author_name']??''));
        $role=App::sanitize((string)($_POST['author_role']??''));
        $message=App::sanitize((string)($_POST['message']??''));
        $rating=(int)($_POST['rating']??5);
        $photo='';
        if(!empty($_FILES['photo']['name'])) $photo=storeImage($_FILES['photo'],'testimonials');
        if($id && $photo==='') $photo=(string)$pdo->query("SELECT photo_url FROM testimonials WHERE id=".(int)$id)->fetchColumn();
        $active=isset($_POST['active'])?1:0;
        if($author===''||$message==='') throw new InvalidArgumentException('Le nom et le témoignage sont obligatoires.');
        if($rating<1||$rating>5) throw new InvalidArgumentException('La note doit être comprise entre 1 et 5.');
        if($id){$pdo->prepare("UPDATE testimonials SET author_name=?,author_role=?,message=?,rating=?,photo_url=?,active=? WHERE id=?")->execute([$author,$role,$message,$rating,$photo?:null,$active,$id]);}
        else{$pdo->prepare("INSERT INTO testimonials (author_name,author_role,message,rating,photo_url,active) VALUES (?,?,?,?,?,?)")->execute([$author,$role,$message,$rating,$photo?:null,$active]);}
        App::json(['success'=>true,'message'=>'Témoignage enregistré']);
    }
    if ($action === 'testimonial_get') {
        $id=(int)($_POST['id']??0);$stmt=$pdo->prepare("SELECT * FROM testimonials WHERE id=?");$stmt->execute([$id]);$item=$stmt->fetch();
        if(!$item) throw new InvalidArgumentException('Témoignage introuvable.');
        App::json(['success'=>true,'item'=>$item]);
    }
    if ($action === 'testimonial_toggle') {
        $id=(int)($_POST['id']??0);$value=(int)($_POST['value']??0);
        $pdo->prepare("UPDATE testimonials SET active=? WHERE id=?")->execute([$value,$id]);App::json(['success'=>true]);
    }
    if ($action === 'testimonial_delete') {
        $id=(int)($_POST['id']??0);
        $photo=(string)$pdo->query("SELECT photo_url FROM testimonials WHERE id=".(int)$id)->fetchColumn();
        $pdo->prepare("DELETE FROM testimonials WHERE id=?")->execute([$id]);
        if(str_starts_with($photo,'images/')) @unlink(__DIR__.'/../'.$photo);
        App::json(['success'=>true,'message'=>'Témoignage supprimé']);
    }
    if ($action === 'menu_save') {
        $id=(int)($_POST['id']??0);
        $name=App::sanitize((string)($_POST['name']??''));
        $occasion=App::sanitize((string)($_POST['occasion']??''));
        $description=App::sanitize((string)($_POST['description']??''));
        $price=($_POST['price']??'')!==''?(float)$_POST['price']:null;
        $guestMin=(int)($_POST['guest_min']??1); $guestMax=(int)($_POST['guest_max']??0);
        $active=isset($_POST['active'])?1:0;
        if($name===''||$occasion==='') throw new InvalidArgumentException('Nom et occasion obligatoires.');
        if($id){$pdo->prepare("UPDATE menu_packages SET name=?,occasion=?,description=?,price=?,guest_min=?,guest_max=?,active=? WHERE id=?")->execute([$name,$occasion,$description,$price,$guestMin,$guestMax?:null,$active,$id]);}
        else{$pdo->prepare("INSERT INTO menu_packages (name,occasion,description,price,guest_min,guest_max,active) VALUES (?,?,?,?,?,?,?)")->execute([$name,$occasion,$description,$price,$guestMin,$guestMax?:null,$active]);}
        App::json(['success'=>true,'message'=>'Menu enregistré']);
    }
    if ($action === 'menu_delete') {
        $id=(int)($_POST['id']??0);
        $pdo->prepare("DELETE FROM menu_packages WHERE id=?")->execute([$id]);
        App::json(['success'=>true,'message'=>'Menu supprimé']);
    }
    App::json(['success'=>false,'message'=>'Action inconnue'],400);
} catch (InvalidArgumentException $e) {
    App::json(['success'=>false,'message'=>$e->getMessage()],422);
} catch (Throwable $e) {
    error_log($e->getMessage());
    App::json(['success'=>false,'message'=>'Erreur lors de l’enregistrement'],500);
}
