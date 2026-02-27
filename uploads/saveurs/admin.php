<?php
session_start();
require_once '../includes/db.php';

// Activer le mode d'erreur PDO
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Vérifier si l'utilisateur est connecté et est un administrateur
if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Fonction pour nettoyer les entrées
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Fonction pour valider le prix
function validatePrice($price) {
    return is_numeric($price) && $price > 0 && $price <= 999999 && preg_match('/^\d+(\.\d{1,2})?$/', $price);
}

// Fonction pour valider le nom
function validateName($name) {
    $name = trim($name);
    return !empty($name) && strlen($name) <= 100 && strlen($name) >= 2;
}

// Fonction pour gérer l'upload d'images
function handleImageUpload($file, $subfolder, $prefix = '') {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    // Vérifier la taille du fichier
    if ($file['size'] > $maxSize) {
        throw new Exception("Le fichier est trop volumineux (maximum 5MB)");
    }

    // Vérifier le type MIME
    $fileType = mime_content_type($file['tmp_name']);
    if (!in_array($fileType, $allowedTypes)) {
        throw new Exception("Type de fichier non autorisé. Seuls JPG, PNG et WEBP sont acceptés.");
    }

    // Vérifier l'extension
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExtension, $allowedExtensions)) {
        throw new Exception("Extension de fichier non autorisée.");
    }

    // Chemin du répertoire de destination (à partir de la racine du site)
    $directory = __DIR__ . '/../../uploads/' . $subfolder . '/';

    // Créer le dossier si nécessaire
    if (!is_dir($directory)) {
        if (!mkdir($directory, 0755, true)) {
            throw new Exception("Impossible de créer le dossier de destination");
        }
    }

    // Générer un nom de fichier unique
    $fileName = uniqid($prefix) . '.' . $fileExtension;
    $filePath = $directory . $fileName;

    // Déplacer le fichier
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        throw new Exception("Erreur lors du téléchargement de l'image");
    }

    // Retourner le chemin relatif pour la base de données
    return 'uploads/' . $subfolder . '/' . $fileName;
}

// Fonction pour supprimer une image
function deleteImage($imagePath) {
    if ($imagePath) {
        $absolutePath = realpath(__DIR__ . '/../../' . $imagePath);
        if ($absolutePath && file_exists($absolutePath)) {
            unlink($absolutePath);
        }
    }
}

// Vérification stocks
$alertes = [];
$sql = "SELECT 
            p.id_produit, 
            p.nom, 
            COALESCE(st.quantite, 0) AS stock,
            COALESCE(st.seuil_alerte, 10) AS seuil_alerte
        FROM produits p
        LEFT JOIN stock st ON p.id_produit = st.id_produit
        WHERE st.quantite <= st.seuil_alerte OR st.quantite IS NULL";
$produits = $pdo->query($sql)->fetchAll();

foreach ($produits as $p) {
    $alertes[] = [
        'type' => 'warning',
        'message' => "Stock faible: {$p['nom']} (reste {$p['stock']} unités)"
    ];
}

// Générer un token CSRF si nécessaire
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifier le token CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['message'] = "Token de sécurité invalide. Veuillez réessayer.";
        $_SESSION['message_type'] = "error";
        header('Location: gestion_saveurs.php');
        exit;
    }
    
    try {
        if (isset($_POST['ajouter_saveur']) || isset($_POST['modifier_saveur'])) {
            $id = isset($_POST['id']) ? intval($_POST['id']) : null;
            $nom = sanitizeInput($_POST['nom']);
            $description = sanitizeInput($_POST['description']);
            $type = sanitizeInput($_POST['type']);
            $prix_base = floatval($_POST['prix_base']);
            $popular = isset($_POST['popular']) ? 1 : 0;
            $date_jour = date('Y-m-d');
            
            // Validation des entrées
            if (!validateName($nom) || empty($description) || !validatePrice($prix_base)) {
                throw new Exception("Veuillez remplir tous les champs correctement");
            }
            
            if (!in_array($type, ['cream', 'sorbet', 'nouveau'])) {
                throw new Exception("Type de saveur invalide");
            }
            
            // Gestion de l'image
            $image_url = null;
            $imageChanged = false;
            
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $image_url = handleImageUpload($_FILES['image'], 'saveurs', 'saveur_');
                $imageChanged = true;
            }
            
            // Modification ou ajout
            if (isset($_POST['modifier_saveur']) && $id) {
                // Récupérer l'ancienne image si elle existe
                $stmt = $pdo->prepare("SELECT image_url FROM saveurs WHERE id_saveur = ?");
                $stmt->execute([$id]);
                $ancienne_image = $stmt->fetchColumn();
                
                // Si nouvelle image n'a pas été téléchargée, conserver l'ancienne
                if (!$imageChanged && $ancienne_image) {
                    $image_url = $ancienne_image;
                }
                
                // Supprimer l'ancienne image si elle a été remplacée
                if ($imageChanged && $ancienne_image) {
                    deleteImage($ancienne_image);
                }
                
                $stmt = $pdo->prepare("UPDATE saveurs 
                                       SET nom = ?, description = ?, image_url = ?, prix_base = ?, popular = ?, type = ?, date_jour = ?
                                       WHERE id_saveur = ?");
                $stmt->execute([$nom, $description, $image_url, $prix_base, $popular, $type, $date_jour, $id]);
                
                $_SESSION['message'] = "Saveur modifiée avec succès!";
                $_SESSION['message_type'] = "success";
            } else {
                $stmt = $pdo->prepare("INSERT INTO saveurs (nom, description, image_url, prix_base, popular, type, date_jour) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nom, $description, $image_url, $prix_base, $popular, $type, $date_jour]);
                
                $_SESSION['message'] = "Saveur ajoutée avec succès!";
                $_SESSION['message_type'] = "success";
            }
        }
        elseif (isset($_POST['ajouter_pot']) || isset($_POST['modifier_pot'])) {
            $id = isset($_POST['id']) ? intval($_POST['id']) : null;
            $nom = sanitizeInput($_POST['nom']);
            $description = sanitizeInput($_POST['description']);
            $prix = floatval($_POST['prix']);
            $limite = intval($_POST['limite']);
            
            // Validation des entrées
            if (!validateName($nom) || !validatePrice($prix) || $limite <= 0 || $limite > 10) {
                throw new Exception("Veuillez remplir tous les champs correctement");
            }
            
            // Gestion de l'image
            $image_url = null;
            $imageChanged = false;
            
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $image_url = handleImageUpload($_FILES['image'], 'pots', 'pot_');
                $imageChanged = true;
            }
            
            // Récupérer l'ID de la catégorie "Pots"
            $stmt = $pdo->prepare("SELECT id_categorie FROM categories WHERE nom_categorie = 'Pots'");
                $stmt->execute();
                $id_categorie = $stmt->fetchColumn();
                
                if (!$id_categorie) {
                    // Créer la catégorie si elle n'existe pas
                    $stmt = $pdo->prepare("INSERT INTO categories (nom_categorie) VALUES ('Pots')");
                    $stmt->execute();
                    $id_categorie = $pdo->lastInsertId();
                }
                
                // Modification ou ajout
                if (isset($_POST['modifier_pot']) && $id) {
                    // Récupérer l'ancienne image
                    $stmt = $pdo->prepare("SELECT image_url FROM produits WHERE id_produit = ?");
                    $stmt->execute([$id]);
                    $ancienne_image = $stmt->fetchColumn();
                    
                    // Si nouvelle image n'a pas été téléchargée, conserver l'ancienne
                    if (!$imageChanged && $ancienne_image) {
                        $image_url = $ancienne_image;
                    }
                    
                    // Supprimer l'ancienne image si elle a été remplacée
                    if ($imageChanged && $ancienne_image) {
                        deleteImage($ancienne_image);
                    }
                    
                    $stmt = $pdo->prepare("UPDATE produits 
                                           SET nom = ?, description = ?, prix = ?, image_url = ?, limite_saveurs = ?, id_categorie = ?
                                           WHERE id_produit = ?");
                    $stmt->execute([$nom, $description, $prix, $image_url, $limite, $id_categorie, $id]);
                    
                    $_SESSION['message'] = "Pot modifié avec succès!";
                    $_SESSION['message_type'] = "success";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO produits (id_categorie, nom, description, prix, image_url, limite_saveurs) 
                                           VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$id_categorie, $nom, $description, $prix, $image_url, $limite]);
                    
                    // Ajouter une entrée dans la table stock avec 10 unités par défaut
                    $id_produit = $pdo->lastInsertId();
                    $stmt_stock = $pdo->prepare("INSERT INTO stock (id_produit, quantite, seuil_alerte) 
                                                VALUES (?, 10, 10)");
                    $stmt_stock->execute([$id_produit]);

                    $_SESSION['message'] = "Pot ajouté avec succès!";
                    $_SESSION['message_type'] = "success";
                }
            }
            
            // Traitement des accompagnements
            elseif (isset($_POST['ajouter_accompagnement']) || isset($_POST['modifier_accompagnement'])) {
                $id = isset($_POST['id']) ? intval($_POST['id']) : null;
                $nom = sanitizeInput($_POST['nom']);
                $type = sanitizeInput($_POST['type']);
                $prix = floatval($_POST['prix']);
                $description = sanitizeInput($_POST['description']);
                
                // Validation des entrées
                if (!validateName($nom) || !validatePrice($prix)) {
                    throw new Exception("Veuillez remplir tous les champs correctement");
                }
                
                // Gestion de l'image
                $image_url = null;
                $imageChanged = false;
                
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $image_url = handleImageUpload($_FILES['image'], 'accompagnements', 'accompagnement_');
                    $imageChanged = true;
                }
                
                // Modification ou ajout
                if (isset($_POST['modifier_accompagnement']) && $id) {
                    // Récupérer l'ancienne image
                    $stmt = $pdo->prepare("SELECT image_url FROM accompagnements WHERE id = ?");
                    $stmt->execute([$id]);
                    $ancienne_image = $stmt->fetchColumn();
                    
                    // Si nouvelle image n'a pas été téléchargée, conserver l'ancienne
                    if (!$imageChanged && $ancienne_image) {
                        $image_url = $ancienne_image;
                    }
                    
                    // Supprimer l'ancienne image si elle a été remplacée
                    if ($imageChanged && $ancienne_image) {
                        deleteImage($ancienne_image);
                    }
                    
                    $stmt = $pdo->prepare("UPDATE accompagnements 
                                           SET nom = ?, type = ?, prix = ?, description = ?, image_url = ?
                                           WHERE id = ?");
                    $stmt->execute([$nom, $type, $prix, $description, $image_url, $id]);
                    
                    $_SESSION['message'] = "Accompagnement modifié avec succès!";
                    $_SESSION['message_type'] = "success";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO accompagnements (nom, type, prix, description, image_url) 
                                           VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$nom, $type, $prix, $description, $image_url]);
                    
                    $_SESSION['message'] = "Accompagnement ajouté avec succès!";
                    $_SESSION['message_type'] = "success";
                }
            }
            
        } catch (Exception $e) {
            error_log("Erreur dans gestion_saveurs.php: " . $e->getMessage());
            $_SESSION['message'] = $e->getMessage();
            $_SESSION['message_type'] = "error";
        } catch (PDOException $e) {
            error_log("Erreur DB dans gestion_saveurs.php: " . $e->getMessage());
            $_SESSION['message'] = "Une erreur de base de données est survenue. Veuillez réessayer.";
            $_SESSION['message_type'] = "error";
        }
        
        header('Location: gestion_saveurs.php');
        exit;
    }
    
    // Récupérer les données
    try {
        // Récupérer les saveurs
        $saveurs = $pdo->query("SELECT * FROM saveurs ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer les pots
        $pots = $pdo->query("SELECT p.* 
                            FROM produits p
                            JOIN categories c ON p.id_categorie = c.id_categorie
                            WHERE c.nom_categorie = 'Pots'
                            ORDER BY p.prix")->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer les accompagnements
        $accompagnements = $pdo->query("SELECT * FROM accompagnements ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des données: " . $e->getMessage());
        $saveurs = [];
        $pots = [];
        $accompagnements = [];
    }
    ?>

    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Administration - MOVEMENTO Crèmerie</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            .savour-tag.cream {
                background-color: #FFF8F0;
                color: #FF6B6B;
                border: 1px solid #FFD166;
            }
            
            .savour-tag.sorbet {
                background-color: #E8F7F6;
                color: #4ECDC4;
                border: 1px solid #4ECDC4;
            }
            
            .savour-tag.nouveau {
                background-color: #FFEBEE;
                color: #E55A5A;
                border: 1px solid #E55A5A;
            }

            .savour-tag.accompagnement {
                background-color: #f3e5f5;
                color: #9c27b0;
                border: 1px solid #ba68c8;
            }
            
            .tab-link {
                padding: 12px 24px;
                border-radius: 8px 8px 0 0;
                background: #f1f5f9;
                cursor: pointer;
                transition: all 0.3s ease;
            }
            
            .tab-link.active {
                background: #4ECDC4;
                color: white;
            }
            
            .tab-content {
                display: none;
            }
            
            .tab-content.active {
                display: block;
            }
            
            .action-buttons {
                display: flex;
                gap: 12px;
                margin-top: 20px;
            }
            
            .btn-primary {
                background-color: #FF6B6B;
                color: white;
                padding: 12px 24px;
                border-radius: 8px;
                font-weight: 600;
                transition: all 0.3s ease;
            }
            
            .btn-primary:hover {
                background-color: #E55A5A;
                transform: translateY(-2px);
            }
            
            .btn-secondary {
                background-color: #4ECDC4;
                color: white;
                padding: 12px 24px;
                border-radius: 8px;
                font-weight: 600;
                transition: all 0.3s ease;
            }
            
            .btn-secondary:hover {
                background-color: #3BA89E;
                transform: translateY(-2px);
            }
            
            .btn-outline {
                background-color: transparent;
                border: 2px solid #4ECDC4;
                color: #4ECDC4;
                padding: 12px 24px;
                border-radius: 8px;
                font-weight: 600;
                transition: all 0.3s ease;
            }
            
            .btn-outline:hover {
                background-color: #4ECDC4;
                color: white;
            }
            
            .form-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 24px;
            }
            
            .form-title {
                font-size: 24px;
                font-weight: 700;
                color: #1a202c;
            }
            
            /* Nouveaux styles */
            .dashboard-card {
                transition: transform 0.3s ease, box-shadow 0.3s ease;
                border-left: 4px solid #4ECDC4;
            }
            
            .dashboard-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            }
            
            .stat-number {
                font-size: 2.5rem;
                font-weight: 700;
                color: #1a202c;
            }
            
            .stat-label {
                color: #4a5568;
                font-weight: 500;
            }
            
            .settings-panel {
                background: #f8fafc;
                border-radius: 12px;
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            }
            
            .activity-item {
                border-left: 3px solid #4ECDC4;
                padding-left: 1rem;
                margin-bottom: 1.25rem;
            }
            
            .notification-badge {
                position: absolute;
                top: -8px;
                right: -8px;
                background: #FF6B6B;
                color: white;
                border-radius: 50%;
                width: 24px;
                height: 24px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 0.75rem;
                font-weight: bold;
            }
        </style>
    </head>
    <body class="bg-gray-50">
        <!-- Header Admin -->
        <header class="bg-white shadow-sm py-3">
            <div class="container mx-auto px-4 flex justify-between items-center">
                <a href="dashboard.php" class="flex items-center gap-2 text-xl font-bold text-gray-800">
                    <div class="w-9 h-9 bg-primary rounded-lg flex items-center justify-center text-white">
                        <i class="fas fa-ice-cream"></i>
                    </div>
                    <span>Movemento Admin</span>
                </a>
                
                <div class="flex items-center gap-6">
                    <div class="relative">
                        <button id="notifications-btn" class="text-gray-600 hover:text-primary">
                            <i class="fas fa-bell text-xl"></i>
                            <span class="notification-badge">3</span>
                        </button>
                    </div>
                    
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-gray-200 border-2 border-dashed"></div>
                        <div>
                            <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($_SESSION['prenom'] ?? '') ?> <?= htmlspecialchars($_SESSION['nom'] ?? '') ?></p>
                            <p class="text-xs text-gray-500">Administrateur</p>
                        </div>
                        <a href="logout.php" class="ml-4 text-gray-600 hover:text-primary transition-colors">
                            <i class="fas fa-sign-out-alt text-lg"></i>
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Navigation Admin -->
        <nav class="bg-white shadow-sm py-2">
            <div class="container mx-auto px-4">
                <ul class="flex flex-wrap gap-4">
                    <li>
                        <a href="dashboard.php" class="py-2 px-3 rounded-lg hover:bg-gray-100 text-gray-700 flex items-center gap-2">
                            <i class="fas fa-tachometer-alt"></i> Tableau de bord
                        </a>
                    </li>
                    <li>
                        <a href="gestion_saveurs.php" class="py-2 px-3 rounded-lg bg-primary-50 text-primary font-medium flex items-center gap-2">
                            <i class="fas fa-ice-cream"></i> Saveurs
                        </a>
                    </li>
                    <li>
                        <a href="gestion_pots.php" class="py-2 px-3 rounded-lg hover:bg-gray-100 text-gray-700 flex items-center gap-2">
                            <i class="fas fa-utensils"></i> Pots
                        </a>
                    </li>
                    <li>
                        <a href="commandes.php" class="py-2 px-3 rounded-lg hover:bg-gray-100 text-gray-700 flex items-center gap-2">
                            <i class="fas fa-shopping-cart"></i> Commandes
                        </a>
                    </li>
                    <li>
                        <a href="statistiques.php" class="py-2 px-3 rounded-lg hover:bg-gray-100 text-gray-700 flex items-center gap-2">
                            <i class="fas fa-chart-bar"></i> Statistiques
                        </a>
                    </li>
                    <li>
                        <a href="parametres.php" class="py-2 px-3 rounded-lg hover:bg-gray-100 text-gray-700 flex items-center gap-2">
                            <i class="fas fa-cog"></i> Paramètres
                        </a>
                    </li>
                    <li>
                        <a href="support.php" class="py-2 px-3 rounded-lg hover:bg-gray-100 text-gray-700 flex items-center gap-2">
                            <i class="fas fa-headset"></i> Support
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="container mx-auto px-4 py-8">
            <!-- Barre d'outils supérieure -->
            <div class="flex flex-wrap justify-between items-center mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Administration des produits</h1>
                    <p class="text-gray-600">Gestion complète de votre catalogue de produits</p>
                </div>
                <div class="flex items-center gap-4 mt-4 md:mt-0">
                    <div class="relative">
                        <input type="text" placeholder="Rechercher un produit..." class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    </div>
                    <button class="btn-primary flex items-center gap-2">
                        <i class="fas fa-file-export"></i> Exporter
                    </button>
                </div>
            </div>

            <!-- Cartes de statistiques -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="dashboard-card bg-white p-6 rounded-xl shadow">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="stat-label">Saveurs actives</p>
                            <p class="stat-number"><?= count($saveurs) ?></p>
                        </div>
                        <div class="p-3 bg-blue-50 rounded-lg">
                            <i class="fas fa-ice-cream text-blue-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="flex items-center text-sm text-green-600">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span>12% depuis le mois dernier</span>
                        </div>
                    </div>
                </div>
                
                <div class="dashboard-card bg-white p-6 rounded-xl shadow">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="stat-label">Pots disponibles</p>
                            <p class="stat-number"><?= count($pots) ?></p>
                        </div>
                        <div class="p-3 bg-orange-50 rounded-lg">
                            <i class="fas fa-utensils text-orange-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="flex items-center text-sm text-blue-600">
                            <i class="fas fa-info-circle mr-1"></i>
                            <span>2 nouveaux ce mois</span>
                        </div>
                    </div>
                </div>
                
                <div class="dashboard-card bg-white p-6 rounded-xl shadow">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="stat-label">Accompagnements</p>
                            <p class="stat-number"><?= count($accompagnements) ?></p>
                        </div>
                        <div class="p-3 bg-purple-50 rounded-lg">
                            <i class="fas fa-cookie text-purple-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-clock mr-1"></i>
                            <span>Mise à jour: Aujourd'hui</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Messages de notification -->
            <?php if (isset($_SESSION['message'])): ?>
                <div class="mb-6 p-4 bg-<?= $_SESSION['message_type'] === 'success' ? 'green' : 'red' ?>-100 text-<?= $_SESSION['message_type'] === 'success' ? 'green' : 'red' ?>-700 rounded-lg">
                    <?= htmlspecialchars($_SESSION['message']) ?>
                </div>
                <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
            <?php endif; ?>
            
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="flex border-b">
                    <div class="tab-link active" data-tab="saveurs">Gestion des Saveurs</div>
                    <div class="tab-link" data-tab="pots">Gestion des Pots</div>
                    <div class="tab-link" data-tab="accompagnements">Gestion des Accompagnements</div>
                </div>
                
                <!-- Section Saveurs -->
                <div id="tab-saveurs" class="tab-content active p-6">
                    <div class="form-header">
                        <h2 class="form-title">Gestion des Saveurs</h2>
                        <button type="button" id="nouvelle-saveur-btn" class="btn-secondary">
                            <i class="fas fa-plus mr-2"></i> Nouvelle Saveur
                        </button>
                    </div>
                    
                    <!-- Formulaire Ajout/Modification Saveur -->
                    <form id="saveur-form" method="POST" enctype="multipart/form-data" class="mb-8 p-6 bg-gray-50 rounded-xl">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="id" id="saveur-id">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Nom de la saveur</label>
                                <input type="text" name="nom" id="saveur-nom" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required maxlength="100">
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Type</label>
                                <select name="type" id="saveur-type" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                                    <option value="cream">Crème glacée</option>
                                    <option value="sorbet">Sorbet</option>
                                    <option value="nouveau">Nouvelle saveur</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-gray-700 font-medium mb-2">Description</label>
                            <textarea name="description" id="saveur-description" rows="3" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required maxlength="500"></textarea>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Prix de base (CFA)</label>
                                <input type="number" name="prix_base" id="saveur-prix" min="100" max="999999" step="100" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                            </div>
                            
                            <div class="flex items-center">
                                <input type="checkbox" name="popular" id="saveur-popular" class="w-5 h-5 text-primary rounded focus:ring-primary">
                                <label for="saveur-popular" class="ml-2 text-gray-700">Marquer comme populaire</label>
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Image (max 5MB)</label>
                                <input type="file" name="image" id="saveur-image" class="w-full" accept="image/jpeg,image/png,image/webp">
                                <div id="saveur-image-preview" class="mt-2 w-32 h-32 bg-gray-200 border border-dashed rounded-lg flex items-center justify-center hidden">
                                    <img src="" alt="Preview" class="max-w-full max-h-full rounded">
                                </div>
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <button type="submit" name="ajouter_saveur" id="saveur-ajouter-btn" class="btn-primary">
                                <i class="fas fa-plus mr-2"></i> Ajouter la saveur
                            </button>
                            <button type="submit" name="modifier_saveur" id="saveur-modifier-btn" class="btn-secondary hidden">
                                <i class="fas fa-save mr-2"></i> Enregistrer les modifications
                            </button>
                            <button type="button" id="saveur-annuler-btn" class="btn-outline hidden">
                                Annuler
                            </button>
                        </div>
                    </form>
                    
                    <!-- Liste des saveurs -->
                    <h3 class="text-xl font-bold text-dark mb-4">Liste des saveurs disponibles</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white">
                            <thead>
                                <tr class="bg-gray-200 text-gray-700">
                                    <th class="py-3 px-4 text-left">Image</th>
                                    <th class="py-3 px-4 text-left">Nom</th>
                                    <th class="py-3 px-4 text-left">Type</th>
                                    <th class="py-3 px-4 text-left">Prix</th>
                                    <th class="py-3 px-4 text-left">Populaire</th>
                                    <th class="py-3 px-4 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($saveurs as $saveur): ?>
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="py-3 px-4">
                                            <?php if ($saveur['image_url']): ?>
                                                <img src="../<?= htmlspecialchars($saveur['image_url']) ?>" alt="<?= htmlspecialchars($saveur['nom']) ?>" class="w-16 h-16 object-cover rounded">
                                            <?php else: ?>
                                                <div class="w-16 h-16 bg-gray-200 rounded flex items-center justify-center">
                                                    <i class="fas fa-ice-cream text-gray-400"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 font-medium"><?= htmlspecialchars($saveur['nom']) ?></td>
                                        <td class="py-3 px-4">
                                            <span class="savour-tag <?= htmlspecialchars($saveur['type']) ?>">
                                                <?= 
                                                    $saveur['type'] === 'cream' ? 'Crème glacée' : 
                                                    ($saveur['type'] === 'sorbet' ? 'Sorbet' : 'Nouveau')
                                                ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4"><?= number_format($saveur['prix_base'], 0, ',', ' ') ?> CFA</td>
                                        <td class="py-3 px-4">
                                            <?= isset($saveur['popular']) && $saveur['popular'] ? '<span class="text-green-600"><i class="fas fa-check"></i></span>' : '<span class="text-gray-400"><i class="fas fa-times"></i></span>' ?>
                                        </td>
                                        <td class="py-3 px-4">
                                            <button class="text-primary hover:text-primaryDark mr-3 modifier-saveur" 
                                                    data-id="<?= $saveur['id_saveur'] ?>"
                                                    data-nom="<?= htmlspecialchars($saveur['nom']) ?>"
                                                    data-description="<?= htmlspecialchars($saveur['description']) ?>"
                                                    data-type="<?= htmlspecialchars($saveur['type']) ?>"
                                                    data-prix="<?= $saveur['prix_base'] ?>"
                                                    data-popular="<?= isset($saveur['popular']) ? $saveur['popular'] : 0 ?>"
                                                    data-image="<?= htmlspecialchars($saveur['image_url']) ?>">
                                                <i class="fas fa-edit"></i> Modifier
                                            </button>
                                            <a href="supprimer_saveur.php?id=<?= $saveur['id_saveur'] ?>&csrf=<?= $_SESSION['csrf_token'] ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette saveur ?')">
                                                <i class="fas fa-trash"></i> Supprimer
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Section Pots -->
                <div id="tab-pots" class="tab-content p-6">
                    <div class="form-header">
                        <h2 class="form-title">Gestion des Pots</h2>
                        <button type="button" id="nouveau-pot-btn" class="btn-secondary">
                            <i class="fas fa-plus mr-2"></i> Nouveau Pot
                        </button>
                    </div>
                    
                    <!-- Formulaire Ajout/Modification Pot -->
                    <form id="pot-form" method="POST" enctype="multipart/form-data" class="mb-8 p-6 bg-gray-50 rounded-xl">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="id" id="pot-id">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Nom du pot</label>
                                <input type="text" name="nom" id="pot-nom" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required maxlength="100">
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Prix (CFA)</label>
                                <input type="number" name="prix" id="pot-prix" min="100" max="999999" step="100" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Description</label>
                                <textarea name="description" id="pot-description" rows="2" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" maxlength="500"></textarea>
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Limite de saveurs</label>
                                <input type="number" name="limite" id="pot-limite" min="1" max="10" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-gray-700 font-medium mb-2">Image (max 5MB)</label>
                            <input type="file" name="image" id="pot-image" class="w-full" accept="image/jpeg,image/png,image/webp">
                            <div id="pot-image-preview" class="mt-2 w-32 h-32 bg-gray-200 border border-dashed rounded-lg flex items-center justify-center hidden">
                                <img src="" alt="Preview" class="max-w-full max-h-full rounded">
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <button type="submit" name="ajouter_pot" id="pot-ajouter-btn" class="btn-primary">
                                <i class="fas fa-plus mr-2"></i> Ajouter le pot
                            </button>
                            <button type="submit" name="modifier_pot" id="pot-modifier-btn" class="btn-secondary hidden">
                                <i class="fas fa-save mr-2"></i> Enregistrer les modifications
                            </button>
                            <button type="button" id="pot-annuler-btn" class="btn-outline hidden">
                                Annuler
                            </button>
                        </div>
                    </form>
                    
                    <!-- Liste des pots -->
                    <h3 class="text-xl font-bold text-dark mb-4">Liste des pots disponibles</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white">
                            <thead>
                                <tr class="bg-gray-200 text-gray-700">
                                    <th class="py-3 px-4 text-left">Image</th>
                                    <th class="py-3 px-4 text-left">Nom</th>
                                    <th class="py-3 px-4 text-left">Description</th>
                                    <th class="py-3 px-4 text-left">Prix</th>
                                    <th class="py-3 px-4 text-left">Limite</th>
                                    <th class="py-3 px-4 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pots as $pot): ?>
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="py-3 px-4">
                                            <?php if ($pot['image_url']): ?>
                                                <img src="../<?= htmlspecialchars($pot['image_url']) ?>" alt="<?= htmlspecialchars($pot['nom']) ?>" class="w-16 h-16 object-cover rounded">
                                            <?php else: ?>
                                                <div class="w-16 h-16 bg-gray-200 rounded flex items-center justify-center">
                                                    <i class="fas fa-utensils text-gray-400"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 font-medium"><?= htmlspecialchars($pot['nom']) ?></td>
                                        <td class="py-3 px-4"><?= htmlspecialchars($pot['description']) ?></td>
                                        <td class="py-3 px-4"><?= number_format($pot['prix'], 0, ',', ' ') ?> CFA</td>
                                        <td class="py-3 px-4"><?= $pot['limite_saveurs'] ?></td>
                                        <td class="py-3 px-4">
                                            <button class="text-primary hover:text-primaryDark mr-3 modifier-pot" 
                                                    data-id="<?= $pot['id_produit'] ?>"
                                                    data-nom="<?= htmlspecialchars($pot['nom']) ?>"
                                                    data-description="<?= htmlspecialchars($pot['description']) ?>"
                                                    data-prix="<?= $pot['prix'] ?>"
                                                    data-limite="<?= $pot['limite_saveurs'] ?>"
                                                    data-image="<?= htmlspecialchars($pot['image_url']) ?>">
                                                <i class="fas fa-edit"></i> Modifier
                                            </button>
                                            <a href="supprimer_pot.php?id=<?= $pot['id_produit'] ?>&csrf=<?= $_SESSION['csrf_token'] ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce pot ?')">
                                                <i class="fas fa-trash"></i> Supprimer
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Section Accompagnements -->
                <div id="tab-accompagnements" class="tab-content p-6">
                    <div class="form-header">
                        <h2 class="form-title">Gestion des Accompagnements</h2>
                        <button type="button" id="nouveau-accompagnement-btn" class="btn-secondary">
                            <i class="fas fa-plus mr-2"></i> Nouvel Accompagnement
                        </button>
                    </div>
                    
                    <!-- Formulaire Ajout/Modification Accompagnement -->
                    <form id="accompagnement-form" method="POST" enctype="multipart/form-data" class="mb-8 p-6 bg-gray-50 rounded-xl">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="id" id="accompagnement-id">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Nom de l'accompagnement</label>
                                <input type="text" name="nom" id="accompagnement-nom" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required maxlength="100">
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Type</label>
                                <input type="text" name="type" id="accompagnement-type" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Sauce, Topping, etc." maxlength="50">
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Prix (CFA)</label>
                                <input type="number" name="prix" id="accompagnement-prix" min="50" max="999999" step="50" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Description</label>
                                <textarea name="description" id="accompagnement-description" rows="2" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" maxlength="300"></textarea>
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-gray-700 font-medium mb-2">Image (max 5MB)</label>
                            <input type="file" name="image" id="accompagnement-image" class="w-full" accept="image/jpeg,image/png,image/webp">
                            <div id="accompagnement-image-preview" class="mt-2 w-32 h-32 bg-gray-200 border border-dashed rounded-lg flex items-center justify-center hidden">
                                <img src="" alt="Preview" class="max-w-full max-h-full rounded">
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <button type="submit" name="ajouter_accompagnement" id="accompagnement-ajouter-btn" class="btn-primary">
                                <i class="fas fa-plus mr-2"></i> Ajouter l'accompagnement
                            </button>
                            <button type="submit" name="modifier_accompagnement" id="accompagnement-modifier-btn" class="btn-secondary hidden">
                                <i class="fas fa-save mr-2"></i> Enregistrer les modifications
                            </button>
                            <button type="button" id="accompagnement-annuler-btn" class="btn-outline hidden">
                                Annuler
                            </button>
                        </div>
                    </form>
                    
                    <!-- Liste des accompagnements -->
                    <h3 class="text-xl font-bold text-dark mb-4">Liste des accompagnements disponibles</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white">
                            <thead>
                                <tr class="bg-gray-200 text-gray-700">
                                    <th class="py-3 px-4 text-left">Image</th>
                                    <th class="py-3 px-4 text-left">Nom</th>
                                    <th class="py-3 px-4 text-left">Type</th>
                                    <th class="py-3 px-4 text-left">Prix</th>
                                    <th class="py-3 px-4 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($accompagnements as $accompagnement): ?>
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="py-3 px-4">
                                            <?php if ($accompagnement['image_url']): ?>
                                                <img src="../<?= htmlspecialchars($accompagnement['image_url']) ?>" alt="<?= htmlspecialchars($accompagnement['nom']) ?>" class="w-16 h-16 object-cover rounded">
                                            <?php else: ?>
                                                <div class="w-16 h-16 bg-gray-200 rounded flex items-center justify-center">
                                                    <i class="fas fa-cookie text-gray-400"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 font-medium"><?= htmlspecialchars($accompagnement['nom']) ?></td>
                                        <td class="py-3 px-4"><?= htmlspecialchars($accompagnement['type']) ?></td>
                                        <td class="py-3 px-4"><?= number_format($accompagnement['prix'], 0, ',', ' ') ?> CFA</td>
                                        <td class="py-3 px-4">
                                            <button class="text-primary hover:text-primaryDark mr-3 modifier-accompagnement" 
                                                    data-id="<?= $accompagnement['id'] ?>"
                                                    data-nom="<?= htmlspecialchars($accompagnement['nom']) ?>"
                                                    data-type="<?= htmlspecialchars($accompagnement['type']) ?>"
                                                    data-prix="<?= $accompagnement['prix'] ?>"
                                                    data-description="<?= htmlspecialchars($accompagnement['description']) ?>"
                                                    data-image="<?= htmlspecialchars($accompagnement['image_url']) ?>">
                                                <i class="fas fa-edit"></i> Modifier
                                            </button>
                                            <a href="supprimer_accompagnement.php?id=<?= $accompagnement['id'] ?>&csrf=<?= $_SESSION['csrf_token'] ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet accompagnement ?')">
                                                <i class="fas fa-trash"></i> Supprimer
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Section Paramètres -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden mt-12">
                <div class="p-6">
                    <div class="form-header">
                        <h2 class="form-title">Paramètres avancés</h2>
                    </div>
                    
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                        <!-- Paramètres généraux -->
                        <div class="settings-panel p-6">
                            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                <i class="fas fa-sliders-h"></i> Configuration générale
                            </h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2">Devise par défaut</label>
                                    <select class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                                        <option>CFA (XOF)</option>
                                        <option>Euro (€)</option>
                                        <option>Dollar ($)</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2">Limite de produits par page</label>
                                    <input type="number" min="5" max="100" value="20" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                                </div>
                                
                                <div class="flex items-center">
                                    <input type="checkbox" checked class="w-5 h-5 text-primary rounded focus:ring-primary">
                                    <label class="ml-2 text-gray-700">Activer les notifications par email</label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Paramètres de stock -->
                        <div class="settings-panel p-6">
                            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                <i class="fas fa-boxes"></i> Gestion de stock
                            </h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2">Seuil d'alerte stock</label>
                                    <input type="number" min="1" value="5" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                                    <p class="text-sm text-gray-500 mt-1">Nombre minimum avant alerte de stock faible</p>
                                </div>
                                
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2">Mode gestion des ruptures</label>
                                    <select class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                                        <option>Cacher le produit</option>
                                        <option>Afficher "Rupture de stock"</option>
                                        <option>Autoriser les précommandes</option>
                                    </select>
                                </div>
                                
                                <div class="flex items-center">
                                    <input type="checkbox" checked class="w-5 h-5 text-primary rounded focus:ring-primary">
                                    <label class="ml-2 text-gray-700">Alertes automatiques par email</label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Activité récente -->
                        <div class="settings-panel p-6">
                            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                <i class="fas fa-history"></i> Activité récente
                            </h3>
                            
                            <div class="space-y-3">
                                <div class="activity-item">
                                    <p class="font-medium text-gray-800">Ajout d'une nouvelle saveur</p>
                                    <p class="text-sm text-gray-600">Vanille de Madagascar</p>
                                    <p class="text-xs text-gray-400 mt-1">Il y a 2 heures par <?= htmlspecialchars($_SESSION['prenom'] ?? 'Admin') ?></p>
                                </div>
                                
                                <div class="activity-item">
                                    <p class="font-medium text-gray-800">Mise à jour de prix</p>
                                    <p class="text-sm text-gray-600">Pot familial (+500 CFA)</p>
                                    <p class="text-xs text-gray-400 mt-1">Aujourd'hui à 09:45</p>
                                </div>
                                
                                <div class="activity-item">
                                    <p class="font-medium text-gray-800">Nouvel accompagnement</p>
                                    <p class="text-sm text-gray-600">Coulis de framboise</p>
                                    <p class="text-xs text-gray-400 mt-1">Hier à 16:30</p>
                                </div>
                            </div>
                            
                            <button class="mt-4 text-primary font-medium flex items-center gap-2">
                                Voir toute l'activité <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mt-8 flex justify-end">
                        <button class="btn-primary px-6 py-3">
                            <i class="fas fa-save mr-2"></i> Enregistrer les paramètres
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Admin -->
        <footer class="bg-gray-800 text-white py-6 mt-12">
            <div class="container mx-auto px-4">
                <div class="flex flex-col md:flex-row justify-between items-center">
                    <div class="mb-4 md:mb-0">
                        <p>&copy; <?= date('Y') ?> MOVEMENTO Crèmerie. Tous droits réservés.</p>
                        <p class="text-gray-400 text-sm mt-1">Version 2.3.1 | Dernière mise à jour: <?= date('d/m/Y') ?></p>
                    </div>
                    <div class="flex gap-4">
                        <a href="#" class="text-gray-300 hover:text-white">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="text-gray-300 hover:text-white">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="text-gray-300 hover:text-white">
                            <i class="fab fa-twitter"></i>
                        </a>
                    </div>
                </div>
            </div>
        </footer>

        <script>
            // Gestion des onglets
            document.querySelectorAll('.tab-link').forEach(tab => {
                tab.addEventListener('click', function() {
                    // Désactiver tous les onglets
                    document.querySelectorAll('.tab-link').forEach(t => t.classList.remove('active'));
                    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                    
                    // Activer l'onglet cliqué
                    this.classList.add('active');
                    const tabId = this.dataset.tab;
                    document.getElementById(`tab-${tabId}`).classList.add('active');
                });
            });
            
            // Fonction pour réinitialiser le formulaire saveur
            function resetSaveurForm() {
                document.getElementById('saveur-form').reset();
                document.getElementById('saveur-id').value = '';
                const preview = document.getElementById('saveur-image-preview');
                if (preview) preview.classList.add('hidden');
                
                const ajouterBtn = document.getElementById('saveur-ajouter-btn');
                const modifierBtn = document.getElementById('saveur-modifier-btn');
                const annulerBtn = document.getElementById('saveur-annuler-btn');
                
                if (ajouterBtn) ajouterBtn.classList.remove('hidden');
                if (modifierBtn) modifierBtn.classList.add('hidden');
                if (annulerBtn) annulerBtn.classList.add('hidden');
            }
            
            // Fonction pour réinitialiser le formulaire pot
            function resetPotForm() {
                document.getElementById('pot-form').reset();
                document.getElementById('pot-id').value = '';
                const preview = document.getElementById('pot-image-preview');
                if (preview) preview.classList.add('hidden');
                
                const ajouterBtn = document.getElementById('pot-ajouter-btn');
                const modifierBtn = document.getElementById('pot-modifier-btn');
                const annulerBtn = document.getElementById('pot-annuler-btn');
                
                if (ajouterBtn) ajouterBtn.classList.remove('hidden');
                if (modifierBtn) modifierBtn.classList.add('hidden');
                if (annulerBtn) annulerBtn.classList.add('hidden');
            }
            
            // Fonction pour réinitialiser le formulaire accompagnement
            function resetAccompagnementForm() {
                document.getElementById('accompagnement-form').reset();
                document.getElementById('accompagnement-id').value = '';
                const preview = document.getElementById('accompagnement-image-preview');
                if (preview) preview.classList.add('hidden');
                
                const ajouterBtn = document.getElementById('accompagnement-ajouter-btn');
                const modifierBtn = document.getElementById('accompagnement-modifier-btn');
                const annulerBtn = document.getElementById('accompagnement-annuler-btn');
                
                if (ajouterBtn) ajouterBtn.classList.remove('hidden');
                if (modifierBtn) modifierBtn.classList.add('hidden');
                if (annulerBtn) annulerBtn.classList.add('hidden');
            }
            
            // Boutons "Nouveau"
            const nouvelleSaveurBtn = document.getElementById('nouvelle-saveur-btn');
            const nouveauPotBtn = document.getElementById('nouveau-pot-btn');
            const nouvelAccompagnementBtn = document.getElementById('nouveau-accompagnement-btn');
            
            if (nouvelleSaveurBtn) {
                nouvelleSaveurBtn.addEventListener('click', resetSaveurForm);
            }
            if (nouveauPotBtn) {
                nouveauPotBtn.addEventListener('click', resetPotForm);
            }
            if (nouvelAccompagnementBtn) {
                nouvelAccompagnementBtn.addEventListener('click', resetAccompagnementForm);
            }
            
            // Fonction générique pour gérer la prévisualisation d'image
            function setupImagePreview(inputId, previewId) {
                const input = document.getElementById(inputId);
                const preview = document.getElementById(previewId);
                
                if (input && preview) {
                    input.addEventListener('change', function() {
                        if (this.files && this.files[0]) {
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                const img = preview.querySelector('img');
                                if (img) {
                                    img.src = e.target.result;
                                    preview.classList.remove('hidden');
                                }
                            }
                            reader.readAsDataURL(this.files[0]);
                        }
                    });
                }
            }
            
            // Configuration des prévisualisations d'images
            setupImagePreview('saveur-image', 'saveur-image-preview');
            setupImagePreview('pot-image', 'pot-image-preview');
            setupImagePreview('accompagnement-image', 'accompagnement-image-preview');
            
            // Boutons modifier saveur
            document.querySelectorAll('.modifier-saveur').forEach(btn => {
                btn.addEventListener('click', function() {
                    const form = document.getElementById('saveur-form');
                    
                    // Remplir le formulaire
                    document.getElementById('saveur-id').value = this.dataset.id;
                    document.getElementById('saveur-nom').value = this.dataset.nom;
                    document.getElementById('saveur-description').value = this.dataset.description;
                    document.getElementById('saveur-type').value = this.dataset.type;
                    document.getElementById('saveur-prix').value = this.dataset.prix;
                    document.getElementById('saveur-popular').checked = this.dataset.popular === '1';
                    
                    // Afficher l'image
                    const preview = document.getElementById('saveur-image-preview');
                    if (this.dataset.image && preview) {
                        const img = preview.querySelector('img');
                        if (img) {
                            img.src = '../' + this.dataset.image;
                            preview.classList.remove('hidden');
                        }
                    } else if (preview) {
                        preview.classList.add('hidden');
                    }
                    
                    // Changer les boutons
                    const ajouterBtn = document.getElementById('saveur-ajouter-btn');
                    const modifierBtn = document.getElementById('saveur-modifier-btn');
                    const annulerBtn = document.getElementById('saveur-annuler-btn');
                    
                    if (ajouterBtn) ajouterBtn.classList.add('hidden');
                    if (modifierBtn) modifierBtn.classList.remove('hidden');
                    if (annulerBtn) annulerBtn.classList.remove('hidden');
                    
                    // Scroll to form
                    if (form) form.scrollIntoView({ behavior: 'smooth' });
                });
            });
            
            // Boutons modifier pot
            document.querySelectorAll('.modifier-pot').forEach(btn => {
                btn.addEventListener('click', function() {
                    const form = document.getElementById('pot-form');
                    
                    // Remplir le formulaire
                    document.getElementById('pot-id').value = this.dataset.id;
                    document.getElementById('pot-nom').value = this.dataset.nom;
                    document.getElementById('pot-description').value = this.dataset.description;
                    document.getElementById('pot-prix').value = this.dataset.prix;
                    document.getElementById('pot-limite').value = this.dataset.limite;
                    
                    // Afficher l'image
                    const preview = document.getElementById('pot-image-preview');
                    if (this.dataset.image && preview) {
                        const img = preview.querySelector('img');
                        if (img) {
                            img.src = '../' + this.dataset.image;
                            preview.classList.remove('hidden');
                        }
                    } else if (preview) {
                        preview.classList.add('hidden');
                    }
                    
                    // Changer les boutons
                    const ajouterBtn = document.getElementById('pot-ajouter-btn');
                    const modifierBtn = document.getElementById('pot-modifier-btn');
                    const annulerBtn = document.getElementById('pot-annuler-btn');
                    
                    if (ajouterBtn) ajouterBtn.classList.add('hidden');
                    if (modifierBtn) modifierBtn.classList.remove('hidden');
                    if (annulerBtn) annulerBtn.classList.remove('hidden');
                    
                    // Scroll to form
                    if (form) form.scrollIntoView({ behavior: 'smooth' });
                });
            });
            
            // Boutons modifier accompagnement
            document.querySelectorAll('.modifier-accompagnement').forEach(btn => {
                btn.addEventListener('click', function() {
                    const form = document.getElementById('accompagnement-form');
                    
                    // Remplir le formulaire
                    document.getElementById('accompagnement-id').value = this.dataset.id;
                    document.getElementById('accompagnement-nom').value = this.dataset.nom;
                    document.getElementById('accompagnement-type').value = this.dataset.type;
                    document.getElementById('accompagnement-prix').value = this.dataset.prix;
                    document.getElementById('accompagnement-description').value = this.dataset.description;
                    
                    // Afficher l'image
                    const preview = document.getElementById('accompagnement-image-preview');
                    if (this.dataset.image && preview) {
                        const img = preview.querySelector('img');
                        if (img) {
                            img.src = '../' + this.dataset.image;
                            preview.classList.remove('hidden');
                        }
                    } else if (preview) {
                        preview.classList.add('hidden');
                    }
                    
                    // Changer les boutons
                    const ajouterBtn = document.getElementById('accompagnement-ajouter-btn');
                    const modifierBtn = document.getElementById('accompagnement-modifier-btn');
                    const annulerBtn = document.getElementById('accompagnement-annuler-btn');
                    
                    if (ajouterBtn) ajouterBtn.classList.add('hidden');
                    if (modifierBtn) modifierBtn.classList.remove('hidden');
                    if (annulerBtn) annulerBtn.classList.remove('hidden');
                    
                    // Scroll to form
                    if (form) form.scrollIntoView({ behavior: 'smooth' });
                });
            });
            
            // Boutons annuler
            const saveurAnnulerBtn = document.getElementById('saveur-annuler-btn');
            const potAnnulerBtn = document.getElementById('pot-annuler-btn');
            const accompagnementAnnulerBtn = document.getElementById('accompagnement-annuler-btn');
            
            if (saveurAnnulerBtn) {
                saveurAnnulerBtn.addEventListener('click', resetSaveurForm);
            }
            if (potAnnulerBtn) {
                potAnnulerBtn.addEventListener('click', resetPotForm);
            }
            if (accompagnementAnnulerBtn) {
                accompagnementAnnulerBtn.addEventListener('click', resetAccompagnementForm);
            }
            
            // Validation côté client
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    const requiredFields = this.querySelectorAll('[required]');
                    let isValid = true;
                    
                    requiredFields.forEach(field => {
                        if (!field.value.trim()) {
                            isValid = false;
                            field.classList.add('border-red-500');
                        } else {
                            field.classList.remove('border-red-500');
                        }
                    });
                    
                    if (!isValid) {
                        e.preventDefault();
                        alert('Veuillez remplir tous les champs obligatoires.');
                    }
                });
            });

            // Nouveau: Notifications
            document.getElementById('notifications-btn').addEventListener('click', function() {
                // Fonctionnalité de notifications à implémenter
                alert('Système de notifications en cours de développement');
            });

            // Nouveau: Affichage dynamique des statistiques
            function updateStats() {
                document.querySelectorAll('.stat-number').forEach(stat => {
                    const target = parseInt(stat.textContent);
                    let count = 0;
                    const duration = 2000; // ms
                    const increment = target / (duration / 20);
                    
                    const timer = setInterval(() => {
                        count += increment;
                        if (count >= target) {
                            stat.textContent = target;
                            clearInterval(timer);
                        } else {
                            stat.textContent = Math.ceil(count);
                        }
                    }, 20);
                });
            }

            // Lancer l'animation des statistiques au chargement
            window.addEventListener('load', updateStats);
        </script>
        <script>
document.addEventListener('DOMContentLoaded', function() {
    // Fonction pour vérifier les images
    function checkImage(url) {
        return new Promise((resolve) => {
            const img = new Image();
            img.onload = () => resolve(true);
            img.onerror = () => resolve(false);
            img.src = url;
        });
    }

    // Vérifier toutes les images
    document.querySelectorAll('img').forEach(async (img) => {
        const src = img.src;
        const exists = await checkImage(src);
        
        if (!exists) {
            img.style.border = '2px solid red';
            img.title = `Image introuvable: ${src}`;
            console.error(`Image manquante: ${src}`);
        }
    });
});
</script>

********************
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - MOVEMENTO Crèmerie</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ... (styles précédents conservés) ... */
        
        .image-error {
            border: 2px solid #e53e3e !important;
            position: relative;
        }
        
        .image-error::after {
            content: "Image non trouvée";
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(229, 62, 62, 0.8);
            color: white;
            text-align: center;
            font-size: 0.7rem;
            padding: 2px;
        }
        
        .upload-instructions {
            background-color: #f0f9ff;
            border-left: 4px solid #0ea5e9;
            padding: 12px;
            border-radius: 4px;
            margin-top: 8px;
            font-size: 0.875rem;
        }
        
        .upload-instructions ul {
            list-style-type: disc;
            padding-left: 20px;
            margin-top: 5px;
        }
        
        .debug-info {
            background-color: #fffbeb;
            border: 1px solid #fcd34d;
            padding: 10px;
            border-radius: 4px;
            margin-top: 15px;
            font-size: 0.8rem;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header Admin -->
    <header class="bg-white shadow-sm py-3">
        <!-- ... (contenu précédent) ... -->
    </header>

    <!-- ... (navigation et contenu principal) ... -->

    <div class="container mx-auto px-4 py-8">
        <!-- ... (contenu précédent) ... -->
        
        <!-- Section améliorée avec instructions et débogage -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden mt-8">
            <div class="p-6">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Guide de résolution des problèmes d'images</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div>
                        <h3 class="text-xl font-semibold text-gray-700 mb-4">Problèmes courants</h3>
                        
                        <div class="space-y-4">
                            <div class="p-4 bg-red-50 rounded-lg">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-exclamation-circle text-red-600 text-xl mt-1"></i>
                                    </div>
                                    <div class="ml-3">
                                        <h4 class="text-red-800 font-medium">Chemin d'accès incorrect</h4>
                                        <div class="mt-2 text-red-700">
                                            <p>Les chemins relatifs (../) peuvent causer des problèmes si la structure des dossiers est modifiée.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="p-4 bg-yellow-50 rounded-lg">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-exclamation-triangle text-yellow-600 text-xl mt-1"></i>
                                    </div>
                                    <div class="ml-3">
                                        <h4 class="text-yellow-800 font-medium">Permissions des dossiers</h4>
                                        <div class="mt-2 text-yellow-700">
                                            <p>Le serveur doit avoir les droits d'écriture sur le dossier d'upload.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="p-4 bg-blue-50 rounded-lg">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-info-circle text-blue-600 text-xl mt-1"></i>
                                    </div>
                                    <div class="ml-3">
                                        <h4 class="text-blue-800 font-medium">Validation MIME trop stricte</h4>
                                        <div class="mt-2 text-blue-700">
                                            <p>Certains environnements peuvent signaler des types MIME différents.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div>
                        <h3 class="text-xl font-semibold text-gray-700 mb-4">Solutions</h3>
                        
                        <div class="space-y-4">
                            <div class="p-4 bg-green-50 rounded-lg">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-check-circle text-green-600 text-xl mt-1"></i>
                                    </div>
                                    <div class="ml-3">
                                        <h4 class="text-green-800 font-medium">Utiliser des chemins absolus</h4>
                                        <div class="mt-2 text-green-700">
                                            <p>Modifier le code pour utiliser des chemins absolus plutôt que relatifs.</p>
                                            <div class="bg-gray-800 text-green-300 p-3 rounded mt-2 text-sm font-mono">
                                                src="/uploads/... au lieu de src="../uploads/...
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="p-4 bg-green-50 rounded-lg">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-check-circle text-green-600 text-xl mt-1"></i>
                                    </div>
                                    <div class="ml-3">
                                        <h4 class="text-green-800 font-medium">Vérifier les permissions</h4>
                                        <div class="mt-2 text-green-700">
                                            <p>Assurez-vous que le dossier uploads a les permissions 0755.</p>
                                            <div class="bg-gray-800 text-green-300 p-3 rounded mt-2 text-sm font-mono">
                                                chmod -R 0755 uploads
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="p-4 bg-green-50 rounded-lg">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-check-circle text-green-600 text-xl mt-1"></i>
                                    </div>
                                    <div class="ml-3">
                                        <h4 class="text-green-800 font-medium">Étendre la validation</h4>
                                        <div class="mt-2 text-green-700">
                                            <p>Ajouter plus de flexibilité dans la validation des types MIME.</p>
                                            <div class="bg-gray-800 text-green-300 p-3 rounded mt-2 text-sm font-mono">
                                                $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-8">
                    <h3 class="text-xl font-semibold text-gray-700 mb-4">Instructions pour l'upload</h3>
                    <div class="upload-instructions">
                        <p>Pour résoudre les problèmes d'upload d'images :</p>
                        <ul>
                            <li>Vérifiez que le dossier <strong>uploads</strong> existe à la racine de votre projet</li>
                            <li>Créez les sous-dossiers <strong>saveurs</strong>, <strong>pots</strong> et <strong>accompagnements</strong></li>
                            <li>Assurez-vous que PHP a les droits d'écriture sur ces dossiers</li>
                            <li>Vérifiez la taille maximale d'upload dans votre php.ini (upload_max_filesize)</li>
                            <li>Testez avec différents formats d'images (JPG, PNG, WEBP)</li>
                        </ul>
                    </div>
                </div>
                
                <div class="debug-info mt-8">
                    <h4 class="font-bold text-gray-700 mb-2">Informations de débogage :</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-500">Chemin absolu du dossier uploads :</label>
                            <div class="font-mono text-sm bg-gray-100 p-2 rounded"><?= realpath(__DIR__ . '/../../uploads') ?: 'Dossier non trouvé' ?></div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500">Permissions du dossier :</label>
                            <div class="font-mono text-sm bg-gray-100 p-2 rounded">
                                <?php 
                                $uploadPath = realpath(__DIR__ . '/../../uploads');
                                echo $uploadPath ? substr(sprintf('%o', fileperms($uploadPath)), -4) : 'Non disponible';
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Admin -->
    <footer class="bg-gray-800 text-white py-6 mt-12">
        <!-- ... (contenu précédent) ... -->
    </footer>

    <script>
        // Script de vérification des images
        document.addEventListener('DOMContentLoaded', function() {
            // Vérifier toutes les images sur la page
            document.querySelectorAll('img').forEach(img => {
                const testImage = new Image();
                testImage.onload = function() {
                    // Image chargée avec succès
                    img.classList.remove('image-error');
                };
                testImage.onerror = function() {
                    // Erreur de chargement
                    img.classList.add('image-error');
                };
                testImage.src = img.src;
            });
            
            // Ajouter un écouteur pour les nouvelles images après modification
            const observer = new MutationObserver(mutations => {
                mutations.forEach(mutation => {
                    mutation.addedNodes.forEach(node => {
                        if (node.nodeName === 'IMG') {
                            const testImage = new Image();
                            testImage.onload = function() {
                                node.classList.remove('image-error');
                            };
                            testImage.onerror = function() {
                                node.classList.add('image-error');
                            };
                            testImage.src = node.src;
                        }
                    });
                });
            });
            
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        });
    </script>
</body>
</html>
    </body>
    </html>