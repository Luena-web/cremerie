<?php
session_start();
require_once './includes/db.php';
require_once './includes/functions.php';

function getOptimizedImageUrl($image_url, $size = 'medium') {
    if (empty($image_url)) {
        return './assets/img/placeholder.jpg';
    }
    
    if (filter_var($image_url, FILTER_VALIDATE_URL)) {
        return $image_url;
    }
    
    $cleaned_path = ltrim($image_url, './');
    $cleaned_path = ltrim($cleaned_path, '/');
    
    $filename = basename($cleaned_path);
        $possible_paths = [
        './uploads/saveurs/' . $filename,
        './uploads/pots/' . $filename,
        './uploads/accompagnement/' . $filename,
        
        './uploads/' . $cleaned_path,
        './' . $cleaned_path,
        
        './assets/img/products/saveurs/' . $filename,
        './assets/img/products/pots/' . $filename,
        './assets/img/products/accompagnement/' . $filename,
        './assets/img/products/' . $filename,
        './assets/img/' . $filename,
        
        'uploads/saveurs/' . $filename,
        'uploads/pots/' . $filename,
        'uploads/accompagnement/' . $filename,
        
        '../uploads/saveurs/' . $filename,
        '../uploads/pots/' . $filename,
        '../uploads/accompagnement/' . $filename,
        '../uploads/' . $cleaned_path,
        
        $image_url
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            $image_info = @getimagesize($path);
            if ($image_info !== false) {
                return $path;
            }
        }
    }
    
    error_log("Image non trouvée: " . $image_url . " - Chemins testés: " . implode(', ', array_slice($possible_paths, 0, 5)));
    
    return './assets/img/placeholder.jpg';
}


if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [
        'items' => [],
        'total' => 0
    ];
}




$produits = [];
$saveurs = [];
$accompagnements = [];

try {
    $stmt = $pdo->query("SELECT p.*, c.nom_categorie 
                        FROM produits p 
                        JOIN categories c ON p.id_categorie = c.id_categorie 
                        WHERE p.disponible = 1 AND c.nom_categorie = 'Pots'
                        ORDER BY p.prix");
    $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    
    $stmt = $pdo->query("SELECT * FROM saveurs ORDER BY nom");
    $saveurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    
    $stmt = $pdo->query("SELECT * FROM accompagnements ORDER BY nom");
    $accompagnements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur DB commande: " . $e->getMessage());
   
    $erreur_bdd = "Erreur de chargement des données. Veuillez réessayer plus tard.";
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ajouter_panier'])) {
        $produit_id = (int)$_POST['produit_id'];
        $quantite = (int)$_POST['quantite'];
        $saveurs_selection = isset($_POST['saveurs']) ? $_POST['saveurs'] : [];
      
        $produit = null;
        foreach ($produits as $p) {
            if ($p['id_produit'] == $produit_id) {
                $produit = $p;
                break;
            }
        }
        
        if ($produit) {
          
            $limite_requise = $produit['limite_saveurs'] * $quantite;
            
            if (count($saveurs_selection) > $limite_requise) {
                $erreur = "Vous ne pouvez sélectionner que $limite_requise saveur(s) maximum pour " . 
                         ($quantite > 1 ? "ces $quantite pots" : "ce pot") . 
                         " ({$produit['limite_saveurs']} saveur(s) par pot).";
            } else if (count($saveurs_selection) === 0) {
                $erreur = "Veuillez sélectionner au moins une saveur pour " . 
                         ($quantite > 1 ? "ces $quantite pots" : "ce pot") . ".";
            } else {
                if (count($saveurs_selection) < $limite_requise) {
                    $saveurs_completes = [];
                    $count = 0;
                    while (count($saveurs_completes) < $limite_requise) {
                        $saveurs_completes[] = $saveurs_selection[$count % count($saveurs_selection)];
                        $count++;
                    }
                    $saveurs_selection = $saveurs_completes;
                }
                
                // Ajouter au panier
                $item = [
                    'id' => uniqid(),
                    'produit_id' => $produit_id,
                    'nom' => $produit['nom'],
                    'prix' => (float)$produit['prix'],
                    'quantite' => $quantite,
                    'saveurs' => $saveurs_selection,
                    'image' => $produit['image_url'] ?? '',
                    'limite_saveurs' => $produit['limite_saveurs'],
                    'type' => 'produit'
                ];
                
                $_SESSION['panier']['items'][] = $item;
                $_SESSION['panier']['total'] += $produit['prix'] * $quantite;
                
                $succes = "Produit ajouté au panier avec succès!";
                
                // Redirection pour éviter la resoumission du formulaire
                header("Location: commander.php?success=1#panier");
                exit();
            }
        } else {
            $erreur = "Produit non trouvé.";
        }
    }
    
    // Traitement pour ajouter un accompagnement
    if (isset($_POST['ajouter_accompagnement'])) {
        $accompagnement_id = (int)$_POST['accompagnement_id'];
        
        // Trouver l'accompagnement dans la liste
        $accompagnement = null;
        foreach ($accompagnements as $a) {
            if ($a['id'] == $accompagnement_id) {
                $accompagnement = $a;
                break;
            }
        }
        
        if ($accompagnement) {
            // Ajouter au panier
            $item = [
                'id' => uniqid(),
                'accompagnement_id' => $accompagnement_id,
                'nom' => $accompagnement['nom'],
                'prix' => (float)$accompagnement['prix'],
                'quantite' => 1,
                'image' => $accompagnement['image_url'] ?? '',
                'type' => 'accompagnement'
            ];
            
            $_SESSION['panier']['items'][] = $item;
            $_SESSION['panier']['total'] += $accompagnement['prix'];
            
            $succes = "Accompagnement ajouté au panier avec succès!";
            
            // Redirection pour éviter la resoumission du formulaire
            header("Location: commander.php?success=1#panier");
            exit();
        } else {
            $erreur = "Accompagnement non trouvé.";
        }
    }
}

// Traitement de la suppression d'un article
if (isset($_GET['supprimer'])) {
    $id = $_GET['supprimer'];
    foreach ($_SESSION['panier']['items'] as $index => $item) {
        if ($item['id'] == $id) {
            $_SESSION['panier']['total'] -= $item['prix'] * $item['quantite'];
            array_splice($_SESSION['panier']['items'], $index, 1);
            break;
        }
    }
    
    // Redirection pour éviter la resoumission de la suppression
    header("Location: commander.php#panier");
    exit();
}

// Message de succès via GET
if (isset($_GET['success'])) {
    $succes = "Article ajouté au panier avec succès!";
}

// Fonction pour formater le prix
function formatPrice($price) {
    return number_format($price, 0, ',', ' ') . ' FCFA';
}

// Fonction pour obtenir le nom d'une saveur par son ID
function getSaveurNameById($id, $saveurs) {
    foreach ($saveurs as $saveur) {
        // Gérer différentes structures de base de données
        $saveur_id = isset($saveur['id_saveur']) ? $saveur['id_saveur'] : (isset($saveur['id']) ? $saveur['id'] : null);
        if ($saveur_id == $id) {
            return $saveur['nom'];
        }
    }
    return 'Inconnue';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commander - MOVEMENTO Crèmerie</title>
    <meta name="description" content="Commandez vos glaces artisanales préférées. Choisissez vos saveurs et accompagnements pour une expérience personnalisée.">
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #FF6B6B;
            --primary-dark: #E55A5A;
            --secondary: #4ECDC4;
            --dark: #1a202c;
            --light: #F7F9FC;
            --cream: #FFF8F0;
            --accent: #FFD166;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light);
            color: var(--dark);
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Playfair Display', serif;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
        
        .card {
            background: white;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .card:hover {
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-5px);
        }
        
        .saveur-item {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .saveur-item:hover {
            border-color: var(--primary);
            background: var(--cream);
        }
        
        .saveur-item.selected {
            border-color: var(--primary);
            background: var(--cream);
        }
        
        .saveur-item input[type="checkbox"] {
            margin-right: 0.75rem;
        }
        
        .quantite-selector {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .quantite-btn {
            width: 2rem;
            height: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--cream);
            border: 1px solid #e2e8f0;
            cursor: pointer;
        }
        
        .quantite-btn:hover {
            background: var(--primary);
            color: white;
        }
        
        .quantite-value {
            font-weight: 600;
            min-width: 2rem;
            text-align: center;
        }
        
        .panier-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .panier-item:last-child {
            border-bottom: none;
        }
        
        .header {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .menu-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 40;
            display: none;
        }
        
        .menu-overlay.active {
            display: block;
        }
        
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 0.5rem;
        }
        
        .badge-primary {
            background: var(--primary);
            color: white;
        }
        
        .image-container {
            width: 100%;
            height: 200px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f3f4f6;
            border-radius: 0.5rem;
        }
        
        .image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .small-image-container {
            width: 50px;
            height: 50px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f3f4f6;
            border-radius: 0.5rem;
        }
        
        .small-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .medium-image-container {
            width: 64px;
            height: 64px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f3f4f6;
            border-radius: 0.5rem;
        }
        
        .medium-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .saveur-selection-info {
            background-color: #f0f9ff;
            border-left: 4px solid #3b82f6;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 0.375rem;
        }
        
        .saveur-counter {
            display: inline-block;
            background-color: #3b82f6;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            text-align: center;
            line-height: 24px;
            margin-left: 0.5rem;
            font-size: 0.75rem;
        }
        
        .saveur-error {
            background-color: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 0.375rem;
            color: #dc2626;
        }
        
        .saveur-info {
            background-color: #f0f9ff;
            border-left: 4px solid #3b82f6;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 0.375rem;
            color: #1e40af;
        }
        
        .saveur-selection-preview {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .saveur-badge {
            background-color: #e0f2fe;
            color: #0369a1;
            padding: 0.25rem 0.5rem;
            border-radius: 1rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .saveur-badge button {
            background: none;
            border: none;
            color: #0369a1;
            cursor: pointer;
            padding: 0;
            display: flex;
            align-items: center;
        }
    </style>
</head>

<body class="bg-gray-50">
    <!-- Overlay for mobile menu -->
    <div class="menu-overlay" id="menu-overlay"></div>
    
    <!-- Header -->
    <header class="header">
        <div class="container mx-auto px-4 py-3 flex justify-between items-center">
            <a href="./index.php" class="flex items-center gap-2 text-xl font-bold text-primary">
                <img src="./assets/img/logo2.jpg" alt="Logo Movemento" class="h-16 w-16 object-contain">
                <span class="hidden sm:inline">MOVEMENTO</span>
            </a>
            
            <nav class="hidden md:flex space-x-6">
                <a href="./index.php" class="text-dark hover:text-primary font-medium">Accueil</a>
                <a href="./about.php" class="text-dark hover:text-primary font-medium">À propos</a>
                <a href="./produit.php" class="text-dark hover:text-primary font-medium">Nos produits</a>
                <a href="./saveurs.php" class="text-dark hover:text-primary font-medium">Saveurs</a>
                <a href="./commander.php" class="text-dark hover:text-primary font-medium active">Commander</a>
                <a href="./index.php#contact" class="text-dark hover:text-primary font-medium">Contact</a>
            </nav>
            
            <div class="flex items-center gap-4">
                <a href="./commander.php#panier" class="btn btn-primary relative">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="hidden lg:inline">Panier</span>
                    <?php if (count($_SESSION['panier']['items']) > 0): ?>
                    <span class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs">
                        <?php echo count($_SESSION['panier']['items']); ?>
                    </span>
                    <?php endif; ?>
                </a>
                <button class="md:hidden text-2xl" id="mobile-menu-toggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div class="mobile-menu hidden fixed inset-y-0 right-0 w-64 bg-white shadow-lg z-50 p-4" id="mobile-menu">
            <button class="absolute top-4 right-4 text-2xl" id="close-mobile-menu">
                <i class="fas fa-times"></i>
            </button>
            <div class="mt-8 flex flex-col space-y-4">
                <a href="./index.php" class="text-dark hover:text-primary font-medium py-2">Accueil</a>
                <a href="./about.php" class="text-dark hover:text-primary font-medium py-2">À propos</a>
                <a href="./produit.php" class="text-dark hover:text-primary font-medium py-2">Nos produits</a>
                <a href="./saveurs.php" class="text-dark hover:text-primary font-medium py-2">Saveurs</a>
                <a href="./commander.php" class="text-dark hover:text-primary font-medium py-2 active">Commander</a>
                <a href="./index.php#contact" class="text-dark hover:text-primary font-medium py-2">Contact</a>
                <a href="./commander.php#panier" class="btn btn-primary mt-4">
                    <i class="fas fa-shopping-cart"></i>
                    Voir le panier
                </a>
            </div>
        </div>
    </header>

    <main class="container mx-auto px-4 py-8">
        <!-- Messages d'alerte -->
        <?php if (isset($erreur)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <?php echo htmlspecialchars($erreur); ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($succes)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
            <i class="fas fa-check-circle mr-2"></i>
            <?php echo htmlspecialchars($succes); ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($erreur_bdd)): ?>
        <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-6">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            <?php echo htmlspecialchars($erreur_bdd); ?>
        </div>
        <?php endif; ?>

        <h1 class="text-3xl md:text-4xl font-bold text-center mb-8">Composez votre commande</h1>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Section de sélection des produits -->
            <div class="lg:col-span-2">
                <div class="card p-6 mb-8">
                    <h2 class="text-2xl font-bold mb-6">Choisissez votre pot</h2>
                    
                    <?php if (empty($produits)): ?>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                        <p class="text-yellow-800">Aucun produit disponible pour le moment.</p>
                    </div>
                    <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <?php foreach ($produits as $produit): 
                            $image_url = getOptimizedImageUrl($produit['image_url'] ?? '');
                        ?>
                        <div class="card p-4">
                            <div class="image-container mb-4">
                                <?php if (!empty($image_url) && $image_url != './assets/img/placeholder.jpg'): ?>
                                <img src="<?= htmlspecialchars($image_url) ?>" alt="<?= htmlspecialchars($produit['nom']) ?>" onerror="this.src='./assets/img/placeholder.jpg'">
                                <?php else: ?>
                                <i class="fas fa-ice-cream text-4xl text-gray-400"></i>
                                <?php endif; ?>
                            </div>
                            
                            <h3 class="text-xl font-bold mb-2"><?= htmlspecialchars($produit['nom']) ?></h3>
                            <p class="text-gray-600 mb-4"><?= htmlspecialchars($produit['description'] ?? '') ?></p>
                            
                            <div class="flex justify-between items-center mb-4">
                                <span class="text-2xl font-bold text-primary"><?= formatPrice($produit['prix']) ?></span>
                                
                                <div class="quantite-selector">
                                    <button type="button" class="quantite-btn decrease" data-target="quantite-<?= $produit['id_produit'] ?>">-</button>
                                    <span class="quantite-value" id="quantite-<?= $produit['id_produit'] ?>">1</span>
                                    <button type="button" class="quantite-btn increase" data-target="quantite-<?= $produit['id_produit'] ?>">+</button>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <span class="text-sm text-gray-600">
                                    <i class="fas fa-ice-cream mr-1"></i> 
                                    <?= $produit['limite_saveurs'] ?> saveur(s) maximum par pot
                                </span>
                            </div>
                            
                            <button type="button" class="btn btn-primary w-full select-product" 
                                    data-id="<?= $produit['id_produit'] ?>" 
                                    data-name="<?= htmlspecialchars($produit['nom']) ?>"
                                    data-limite="<?= $produit['limite_saveurs'] ?>">
                                <i class="fas fa-plus-circle"></i> Sélectionner
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Section de sélection des saveurs (apparaît après la sélection d'un produit) -->
                <div class="card p-6 mb-8 hidden" id="saveurs-section">
                    <h2 class="text-2xl font-bold mb-6">Choisissez vos saveurs</h2>
                    
                    <div class="saveur-selection-info">
                        <p>Vous pouvez sélectionner jusqu'à <strong id="nb-saveurs-required">1</strong> saveur(s) pour votre pot <strong id="selected-product-name"></strong>.</p>
                        <p>Vous avez sélectionné <span id="nb-saveurs-selected">0</span> sur <span id="nb-saveurs-total">1</span> saveur(s) maximum.</p>
                        <p class="text-sm mt-2"><i class="fas fa-info-circle mr-1"></i> Si vous sélectionnez moins de saveurs, elles seront réparties uniformément dans votre pot.</p>
                    </div>
                    
                    <div id="saveur-message" class="saveur-info hidden">
                        <i class="fas fa-info-circle mr-2"></i>
                        <span id="saveur-message-text"></span>
                    </div>
                    
                    <?php if (empty($saveurs)): ?>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                        <p class="text-yellow-800">Aucune saveur disponible pour le moment.</p>
                    </div>
                    <?php else: ?>
                    <div class="mb-4">
                        <input type="text" id="saveur-search" placeholder="Rechercher une saveur..." class="w-full p-2 border border-gray-300 rounded">
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6" id="saveurs-container">
                        <?php foreach ($saveurs as $saveur): 
                            $image_url = getOptimizedImageUrl($saveur['image_url'] ?? '');
                            // Gérer différentes structures de base de données
                            $saveur_id = isset($saveur['id_saveur']) ? $saveur['id_saveur'] : (isset($saveur['id']) ? $saveur['id'] : '');
                        ?>
                        <div class="saveur-item" data-id="<?= $saveur_id ?>" data-name="<?= htmlspecialchars($saveur['nom']) ?>">
                            <input type="checkbox" name="saveurs[]" value="<?= $saveur_id ?>" class="saveur-checkbox hidden">
                            <div class="small-image-container mr-3">
                                <?php if (!empty($image_url) && $image_url != './assets/img/placeholder.jpg'): ?>
                                <img src="<?= htmlspecialchars($image_url) ?>" alt="<?= htmlspecialchars($saveur['nom']) ?>" onerror="this.src='./assets/img/placeholder.jpg'">
                                <?php else: ?>
                                <i class="fas fa-ice-cream text-gray-400"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h4 class="font-bold"><?= htmlspecialchars($saveur['nom']) ?></h4>
                                <p class="text-sm text-gray-600"><?= htmlspecialchars($saveur['type'] ?? '') ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div id="selected-saveurs-preview" class="saveur-selection-preview hidden"></div>
                    
                    <form method="POST" id="add-to-cart-form">
                        <input type="hidden" name="produit_id" id="produit-id">
                        <input type="hidden" name="quantite" id="quantite-hidden">
                        <div id="selected-saveurs-inputs"></div>
                        
                        <button type="submit" name="ajouter_panier" class="btn btn-primary w-full" id="add-to-cart-btn" disabled>
                            <i class="fas fa-cart-plus"></i> Ajouter au panier
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
                
                <!-- Section des accompagnements -->
                <div class="card p-6">
                    <h2 class="text-2xl font-bold mb-6">Complétez avec des accompagnements</h2>
                    
                    <?php if (empty($accompagnements)): ?>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <p class="text-yellow-800">Aucun accompagnement disponible pour le moment.</p>
                    </div>
                    <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php foreach ($accompagnements as $accompagnement): 
                            $image_url = getOptimizedImageUrl($accompagnement['image_url'] ?? '');
                        ?>
                        <div class="card p-4 flex items-center">
                            <div class="medium-image-container mr-4">
                                <?php if (!empty($image_url) && $image_url != './assets/img/placeholder.jpg'): ?>
                                <img src="<?= htmlspecialchars($image_url) ?>" alt="<?= htmlspecialchars($accompagnement['nom']) ?>" onerror="this.src='./assets/img/placeholder.jpg'">
                                <?php else: ?>
                                <i class="fas fa-cookie text-gray-400"></i>
                                <?php endif; ?>
                            </div>
                            
                            <div class="flex-grow">
                                <h3 class="font-bold"><?= htmlspecialchars($accompagnement['nom']) ?></h3>
                                <p class="text-primary font-bold"><?= formatPrice($accompagnement['prix']) ?></p>
                            </div>
                            
                            <form method="POST" class="m-0">
                                <input type="hidden" name="accompagnement_id" value="<?= $accompagnement['id'] ?>">
                                <button type="submit" name="ajouter_accompagnement" class="btn btn-outline">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </form>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Panier -->
            <div class="lg:col-span-1">
                <div class="card p-6 sticky top-24" id="panier">
                    <h2 class="text-2xl font-bold mb-6">Votre panier</h2>
                    
                    <div id="panier-items">
                        <?php if (empty($_SESSION['panier']['items'])): ?>
                        <p class="text-gray-500 text-center py-4">Votre panier est vide</p>
                        <?php else: ?>
                            <?php foreach ($_SESSION['panier']['items'] as $item): ?>
                            <div class="panier-item">
                                <?php 
                                $item_image_url = getOptimizedImageUrl($item['image'] ?? '');
                                ?>
                                <div class="medium-image-container mr-4">
                                    <?php if (!empty($item_image_url) && $item_image_url != './assets/img/placeholder.jpg'): ?>
                                    <img src="<?= htmlspecialchars($item_image_url) ?>" alt="<?= htmlspecialchars($item['nom']) ?>" onerror="this.src='./assets/img/placeholder.jpg'">
                                    <?php else: ?>
                                    <i class="fas fa-ice-cream text-gray-400"></i>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="flex-grow">
                                    <h3 class="font-bold"><?= htmlspecialchars($item['nom']) ?></h3>
                                    <p class="text-sm text-gray-600">
                                        <?php 
                                        if (!empty($item['saveurs'])) {
                                            $saveur_names = [];
                                            foreach ($item['saveurs'] as $saveur_id) {
                                                $saveur_names[] = getSaveurNameById($saveur_id, $saveurs);
                                            }
                                            echo "Saveurs: " . implode(", ", array_unique($saveur_names));
                                        } elseif (isset($item['type']) && $item['type'] === 'accompagnement') {
                                            echo "Accompagnement";
                                        }
                                        ?>
                                    </p>
                                    <div class="flex justify-between items-center">
                                        <p class="text-primary font-bold"><?= formatPrice($item['prix'] * $item['quantite']) ?></p>
                                        <span class="text-sm text-gray-500">x<?= $item['quantite'] ?></span>
                                    </div>
                                </div>
                                
                                <a href="?supprimer=<?= $item['id'] ?>" class="text-red-500 hover:text-red-700">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="border-t border-gray-200 mt-4 pt-4">
                        <div class="flex justify-between items-center mb-4">
                            <span class="font-bold">Total:</span>
                            <span class="text-xl font-bold text-primary"><?= formatPrice($_SESSION['panier']['total']) ?></span>
                        </div>
                        
                        <a href="./validation.php" class="btn btn-primary w-full <?= empty($_SESSION['panier']['items']) ? 'opacity-50 pointer-events-none' : '' ?>">
                            <i class="fas fa-check"></i> Finaliser la commande
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Menu mobile
            const menuToggle = document.getElementById('mobile-menu-toggle');
            const closeMenu = document.getElementById('close-mobile-menu');
            const mobileMenu = document.getElementById('mobile-menu');
            const menuOverlay = document.getElementById('menu-overlay');
            
            if (menuToggle && mobileMenu) {
                menuToggle.addEventListener('click', function() {
                    mobileMenu.classList.remove('hidden');
                    menuOverlay.classList.add('active');
                    document.body.style.overflow = 'hidden';
                });
            }
            
            if (closeMenu && mobileMenu) {
                closeMenu.addEventListener('click', function() {
                    mobileMenu.classList.add('hidden');
                    menuOverlay.classList.remove('active');
                    document.body.style.overflow = '';
                });
            }
            
            if (menuOverlay) {
                menuOverlay.addEventListener('click', function() {
                    mobileMenu.classList.add('hidden');
                    menuOverlay.classList.remove('active');
                    document.body.style.overflow = '';
                });
            }
            
            // Sélecteurs de quantité
            document.querySelectorAll('.quantite-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const target = this.getAttribute('data-target');
                    const element = document.getElementById(target);
                    let value = parseInt(element.textContent);
                    
                    if (this.classList.contains('increase')) {
                        value++;
                    } else if (this.classList.contains('decrease') && value > 1) {
                        value--;
                    }
                    
                    element.textContent = value;
                    
                    // Mettre à jour l'affichage si un produit est sélectionné
                    if (selectedProductId) {
                        selectedQuantity = value;
                        const totalSaveurs = selectedProductLimit * selectedQuantity;
                        document.getElementById('nb-saveurs-required').textContent = totalSaveurs;
                        document.getElementById('nb-saveurs-total').textContent = totalSaveurs;
                        updateSelectedSaveurs();
                    }
                });
            });
            
            // Sélection de produit
            let selectedProductId = null;
            let selectedProductName = null;
            let selectedProductLimit = 1;
            let selectedQuantity = 1;
            
            document.querySelectorAll('.select-product').forEach(btn => {
                btn.addEventListener('click', function() {
                    selectedProductId = this.getAttribute('data-id');
                    selectedProductName = this.getAttribute('data-name');
                    selectedProductLimit = parseInt(this.getAttribute('data-limite'));
                    selectedQuantity = parseInt(document.getElementById('quantite-' + selectedProductId).textContent);
                    
                    const totalSaveurs = selectedProductLimit * selectedQuantity;
                    
                    // Mettre à jour le formulaire
                    document.getElementById('produit-id').value = selectedProductId;
                    document.getElementById('quantite-hidden').value = selectedQuantity;
                    document.getElementById('nb-saveurs-required').textContent = totalSaveurs;
                    document.getElementById('nb-saveurs-total').textContent = totalSaveurs;
                    document.getElementById('selected-product-name').textContent = selectedProductName;
                    
                    // Afficher la section des saveurs
                    document.getElementById('saveurs-section').classList.remove('hidden');
                    
                    // Réinitialiser les sélections de saveurs
                    resetSaveurSelection();
                    
                    // Scroll to saveurs section
                    document.getElementById('saveurs-section').scrollIntoView({ behavior: 'smooth' });
                });
            });
            
            // Recherche de saveurs
            const saveurSearch = document.getElementById('saveur-search');
            if (saveurSearch) {
                saveurSearch.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    document.querySelectorAll('.saveur-item').forEach(item => {
                        const saveurName = item.getAttribute('data-name').toLowerCase();
                        if (saveurName.includes(searchTerm)) {
                            item.style.display = 'flex';
                        } else {
                            item.style.display = 'none';
                        }
                    });
                });
            }
            
            // Sélection des saveurs
            document.querySelectorAll('.saveur-item').forEach(item => {
                item.addEventListener('click', function() {
                    const checkbox = this.querySelector('.saveur-checkbox');
                    
                    if (checkbox.disabled) return;
                    
                    // Vérifier combien de saveurs sont déjà sélectionnées
                    const selectedCount = document.querySelectorAll('.saveur-checkbox:checked').length;
                    const totalNeeded = selectedProductLimit * selectedQuantity;
                    
                    // Si on essaie de sélectionner une saveur alors qu'on a déjà atteint le maximum
                    if (!checkbox.checked && selectedCount >= totalNeeded) {
                        showSaveurMessage(`Vous ne pouvez sélectionner que ${totalNeeded} saveur(s) maximum pour ${selectedQuantity > 1 ? 'ces ' + selectedQuantity + ' pots' : 'ce pot'}.`);
                        return;
                    }
                    
                    // Cocher ou décocher la case
                    checkbox.checked = !checkbox.checked;
                    
                    if (checkbox.checked) {
                        this.classList.add('selected');
                    } else {
                        this.classList.remove('selected');
                    }
                    
                    updateSelectedSaveurs();
                });
            });
            
            function resetSaveurSelection() {
                document.querySelectorAll('.saveur-checkbox').forEach(cb => {
                    cb.checked = false;
                    cb.disabled = false;
                });
                document.querySelectorAll('.saveur-item').forEach(item => {
                    item.classList.remove('selected');
                    item.style.display = 'flex';
                });
                
                document.getElementById('saveur-message').classList.add('hidden');
                document.getElementById('selected-saveurs-preview').classList.add('hidden');
                document.getElementById('add-to-cart-btn').disabled = true;
                if (document.getElementById('saveur-search')) {
                    document.getElementById('saveur-search').value = '';
                }
                
                // Vider les inputs cachés précédents
                document.getElementById('selected-saveurs-inputs').innerHTML = '';
                document.getElementById('selected-saveurs-preview').innerHTML = '';
                
                updateSelectedSaveurs();
            }
            
            function updateSelectedSaveurs() {
                const selectedSaveurs = document.querySelectorAll('.saveur-checkbox:checked');
                const selectedInputs = document.getElementById('selected-saveurs-inputs');
                const previewContainer = document.getElementById('selected-saveurs-preview');
                const totalNeeded = selectedProductLimit * selectedQuantity;
                
                // Mettre à jour le compteur
                document.getElementById('nb-saveurs-selected').textContent = selectedSaveurs.length;
                
                // Mettre à jour les inputs cachés
                selectedInputs.innerHTML = '';
                selectedSaveurs.forEach(cb => {
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'saveurs[]';
                    hiddenInput.value = cb.value;
                    selectedInputs.appendChild(hiddenInput);
                });
                
                // Mettre à jour l'aperçu des saveurs sélectionnées
                previewContainer.innerHTML = '';
                if (selectedSaveurs.length > 0) {
                    previewContainer.classList.remove('hidden');
                    
                    selectedSaveurs.forEach(cb => {
                        const saveurId = cb.value;
                        const saveurItem = cb.closest('.saveur-item');
                        const saveurName = saveurItem.querySelector('h4').textContent;
                        
                        const badge = document.createElement('div');
                        badge.className = 'saveur-badge';
                        badge.innerHTML = `
                            ${saveurName}
                            <button type="button" class="remove-saveur" data-id="${saveurId}">
                                <i class="fas fa-times"></i>
                            </button>
                        `;
                        previewContainer.appendChild(badge);
                    });
                    
                    // Activer le bouton même si moins de saveurs que la limite
                    document.getElementById('add-to-cart-btn').disabled = false;
                    
                    // Afficher un message informatif
                    if (selectedSaveurs.length < totalNeeded) {
                        showSaveurMessage(`Vous avez sélectionné ${selectedSaveurs.length} sur ${totalNeeded} saveur(s) maximum. Les saveurs seront réparties uniformément dans votre pot.`);
                    } else {
                        document.getElementById('saveur-message').classList.add('hidden');
                    }
                } else {
                    previewContainer.classList.add('hidden');
                    document.getElementById('add-to-cart-btn').disabled = true;
                    showSaveurMessage(`Veuillez sélectionner au moins une saveur pour ${selectedQuantity > 1 ? 'ces ' + selectedQuantity + ' pots' : 'ce pot'}.`);
                }
                
                // Gestion des boutons de suppression
                document.querySelectorAll('.remove-saveur').forEach(btn => {
                    btn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const saveurId = this.getAttribute('data-id');
                        const checkbox = document.querySelector(`.saveur-checkbox[value="${saveurId}"]`);
                        if (checkbox) {
                            checkbox.checked = false;
                            checkbox.closest('.saveur-item').classList.remove('selected');
                            updateSelectedSaveurs();
                        }
                    });
                });
            }
            
            function showSaveurMessage(message) {
                const messageElement = document.getElementById('saveur-message');
                const messageText = document.getElementById('saveur-message-text');
                
                if (!messageElement || !messageText) return;
                
                messageText.textContent = message;
                messageElement.classList.remove('hidden');
            }
            
            // Empêcher la resoumission du formulaire
            if (window.history.replaceState) {
                window.history.replaceState(null, null, window.location.href.split('?')[0]);
            }
        });
    </script>
    <?php  require "./includes/footer.php" ?>
</body>
</html>