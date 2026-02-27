<?php

require_once '../includes/db.php';
require_once '../includes/functions.php';

// Configuration de la page
$page_title = "Nos Produits - MOVEMENTO Crèmerie";
$page_description = "Découvrez notre gamme complète de glaces artisanales, sorbets rafraîchissants, pots familiaux et accompagnements gourmands. Qualité premium, saveurs authentiques.";

// Initialisation des données
$categories = [];
$produits = [];
$accompagnements = [];
$saveurs = [];
$error_message = null;

try {
    // Récupération optimisée des données
    $queries = [
        'categories' => "SELECT id_categorie, nom_categorie, description FROM categories WHERE actif = 1 ORDER BY nom_categorie",
        'produits' => "SELECT p.*, c.nom_categorie 
                      FROM produits p 
                      JOIN categories c ON p.id_categorie = c.id_categorie 
                      WHERE p.disponible = 1 
                      ORDER BY c.nom_categorie, p.nom",
        'accompagnements' => "SELECT * FROM accompagnements ORDER BY nom",
        'saveurs' => "SELECT * FROM saveurs ORDER BY nom"
    ];
    
    foreach ($queries as $key => $query) {
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $$key = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    error_log("Erreur DB produits: " . $e->getMessage());
    $error_message = "Erreur lors du chargement des produits. Veuillez réessayer.";
}

// Fonctions utilitaires
function formatPrice($price) {
    return number_format($price, 0, ',', ' ') . ' FCFA';
}

function getOptimizedImageUrl($image_url, $size = 'medium') {
    if (empty($image_url)) return null;
    
    // Si c'est une URL complète, la retourner telle quelle
    if (filter_var($image_url, FILTER_VALIDATE_URL)) {
        return $image_url;
    }
    
    // Sinon, construire le chemin local
    $base_path = '../assets/img/products/';
    return $base_path . $image_url;
}

function getCategoryIcon($category_name) {
    $icons = [
        'glaces' => 'fas fa-ice-cream',
        'sorbets' => 'fas fa-lemon',
        'pots' => 'fas fa-cookie-bite',
        'boissons' => 'fas fa-glass-whiskey',
        'accompagnements' => 'fas fa-cookie',
        'ahayoe' => 'fas fa-star',
        'eau' => 'fas fa-tint',
        'sur cornet' => 'fas fa-cone'
    ];
    
    $key = strtolower(str_replace([' ', 'é', 'è'], ['', 'e', 'e'], $category_name));
    return $icons[$key] ?? 'fas fa-star';
}

function getCartItemCount() {
    return isset($_SESSION['panier']['items']) ? count($_SESSION['panier']['items']) : 0;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <meta name="description" content="<?= htmlspecialchars($page_description) ?>">
    <meta name="keywords" content="glace artisanale, sorbet, crèmerie, Togo, Lomé, dessert glacé, qualité premium">
    <meta name="author" content="MOVEMENTO Crèmerie">
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?= htmlspecialchars($page_title) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($page_description) ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="../assets/img/og-products.jpg">
    
    <!-- Preload critical resources -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#FFF8F0',
                            100: '#FEEBD5',
                            200: '#FDD5AA',
                            300: '#FBB474',
                            400: '#F98A3C',
                            500: '#FF6B6B',
                            600: '#E55A5A',
                            700: '#C43B3B',
                            800: '#A32C2C',
                            900: '#822020',
                        },
                        secondary: {
                            50: '#F0F9F9',
                            100: '#DCF0F0',
                            200: '#BCE1E1',
                            300: '#90CACA',
                            400: '#60ABAB',
                            500: '#4ECDC4',
                            600: '#31B2A9',
                            700: '#258F87',
                            800: '#1C726C',
                            900: '#155C57',
                        },
                        accent: {
                            light: '#FFF8F0',
                            DEFAULT: '#FFD166',
                            dark: '#E5B95D',
                        }
                    },
                    fontFamily: {
                        'sans': ['Poppins', 'ui-sans-serif', 'system-ui'],
                        'serif': ['Playfair Display', 'ui-serif', 'Georgia'],
                    },
                    animation: {
                        'fade-in-up': 'fadeInUp 0.6s ease-out',
                        'fade-in': 'fadeIn 0.5s ease-in-out',
                        'float': 'float 6s ease-in-out infinite',
                        'pulse-soft': 'pulseSoft 2s ease-in-out infinite',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        },
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' },
                        },
                        float: {
                            '0%, 100%': { transform: 'translateY(0)' },
                            '50%': { transform: 'translateY(-10px)' },
                        },
                        pulseSoft: {
                            '0%, 100%': { opacity: '1' },
                            '50%': { opacity: '0.8' },
                        }
                    }
                }
            }
        }
    </script>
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
            --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.05), 0 1px 2px 0 rgba(0, 0, 0, 0.03);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            --shadow-md: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.03);
            --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 10px 10px -5px rgba(0, 0, 0, 0.02);
            --shadow-xl: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light);
            line-height: 1.6;
            color: var(--dark);
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: var(--dark);
        }

        /* Composants réutilisables */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.875rem 1.75rem;
            border-radius: 0.5rem;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: white;
            color: var(--dark);
            border: 1px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: var(--secondary);
            color: white;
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

        /* Layout */
        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        .section {
            padding: 5rem 0;
        }

        /* Header amélioré */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.8);
            position: sticky;
            top: 0;
            z-index: 100;
            transition: all 0.3s ease;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .header.scrolled {
            box-shadow: var(--shadow-md);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
            text-decoration: none;
            font-family: 'Playfair Display', serif;
        }

        .logo img {
            width: 5rem;
            height: 5rem;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--cream);
            box-shadow: var(--shadow-sm);
        }

        /* Navigation */
        .nav-link {
            color: var(--dark);
            font-weight: 500;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            transition: all 0.2s ease;
            position: relative;
        }

        .nav-link:hover {
            color: var(--primary);
            background: var(--cream);
        }

        .nav-link.active {
            color: var(--primary);
            background: var(--cream);
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: width 0.3s ease;
        }

        .nav-link:hover::after,
        .nav-link.active::after {
            width: 70%;
        }

        /* Hero section */
        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://images.unsplash.com/photo-1560008581-09826d1de69e?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            min-height: 80vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
            padding: 2rem 1rem;
        }

        .hero-content {
            position: relative;
            z-index: 10;
            max-width: 800px;
        }

        /* Filtres de produits */
        .product-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            justify-content: center;
            margin-bottom: 3rem;
            padding: 0 1rem;
        }

        .filter-btn {
            padding: 0.75rem 1.5rem;
            background: white;
            color: var(--dark);
            border: 1px solid #e2e8f0;
            border-radius: 2rem;
            font-weight: 500;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        /* Grille de produits */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .product-card {
            background: white;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            height: 100%;
            display: flex;
            flex-direction: column;
            border: 1px solid #e2e8f0;
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
        }

        .product-image {
            height: 260px;
            overflow: hidden;
            position: relative;
            background: var(--cream);
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .product-card:hover .product-image img {
            transform: scale(1.1);
        }

        .product-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: var(--primary);
            color: white;
            padding: 0.35rem 0.75rem;
            border-radius: 1.5rem;
            font-size: 0.75rem;
            font-weight: 500;
            box-shadow: var(--shadow);
            z-index: 2;
        }

        .product-content {
            padding: 1.75rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .product-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            color: var(--dark);
            position: relative;
            display: inline-block;
        }

        .product-title::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 40px;
            height: 2px;
            background: var(--primary);
            transition: width 0.3s ease;
        }

        .product-card:hover .product-title::after {
            width: 80px;
        }

        .product-description {
            color: #718096;
            margin-bottom: 1.5rem;
            flex-grow: 1;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        .product-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
            gap: 1rem;
            padding-top: 1.25rem;
            border-top: 1px solid #e2e8f0;
        }

        .product-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
            font-family: 'Poppins', sans-serif;
            display: flex;
            flex-direction: column;
        }

        .price-label {
            font-size: 0.8rem;
            color: #718096;
            font-weight: 400;
        }

        /* États vides */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            grid-column: 1 / -1;
            background: white;
            border-radius: 1rem;
            box-shadow: var(--shadow);
            border: 1px solid #e2e8f0;
        }

        .empty-icon {
            width: 6rem;
            height: 6rem;
            margin: 0 auto 1.5rem;
            background: var(--cream);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: var(--primary);
        }

        /* Animations */
        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease forwards;
        }

        .animate-float {
            animation: float 6s ease-in-out infinite;
        }

        /* Menu mobile amélioré */
        .mobile-menu {
            position: fixed;
            top: 0;
            right: -100%;
            width: 85%;
            max-width: 400px;
            height: 100vh;
            background: white;
            box-shadow: -10px 0 30px rgba(0, 0, 0, 0.1);
            transition: right 0.4s ease;
            z-index: 1001;
            padding: 2rem;
            display: flex;
            flex-direction: column;
        }

        .mobile-menu.active {
            right: 0;
        }

        .menu-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 1000;
            backdrop-filter: blur(4px);
        }

        .menu-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        /* Panier badge */
        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--accent);
            color: var(--dark);
            border-radius: 50%;
            width: 1.25rem;
            height: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
            border: 2px solid white;
            box-shadow: var(--shadow-sm);
        }

        /* CTA Section */
        .cta-section {
            background: var(--primary);
            color: white;
            position: relative;
            overflow: hidden;
        }

        /* Loader pour images */
        .image-loader {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--cream);
            z-index: 1;
        }

        .loader-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid rgba(255, 107, 107, 0.1);
            border-radius: 50%;
            border-top: 3px solid var(--primary);
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 1.5rem;
            }
            
            .hero {
                min-height: 60vh;
                padding: 2rem 1rem;
            }
            
            .section {
                padding: 3rem 0;
            }
            
            .filter-btn {
                padding: 0.6rem 1.2rem;
                font-size: 0.85rem;
            }
            
            .container {
                padding: 0 1rem;
            }

            .product-content {
                padding: 1.25rem;
            }
        }

        @media (max-width: 480px) {
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .product-filters {
                flex-direction: column;
                align-items: center;
                gap: 0.5rem;
            }
            
            .filter-btn {
                width: 100%;
                max-width: 200px;
                text-align: center;
            }

            .product-footer {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .product-footer .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body class="bg-light">
    <!-- Header -->
    <header class="header" id="header">
        <div class="container">
            <div class="flex justify-between items-center py-4">
                <a href="../index.php" class="logo">
                    <img src="../assets/img/logo2.jpg"  alt="Logo MOVEMENTO" loading="lazy" class="h-20 w-20 object-contain">
                    <span class="hidden sm:inline">MOVEMENTO</span>
                </a>
                
                <nav class="hidden lg:flex items-center space-x-1">
                    <a href="../index.php" class="nav-link">Accueil</a>
                    <a href="../index.php#about" class="nav-link">À propos</a>
                    <a href="./produits.php" class="nav-link active">Nos produits</a>
                    <a href="../index.php#savours" class="nav-link">Saveurs</a>
                    <a href="../commander.php" class="nav-link">Commander</a>
                    <a href="../index.php#contact" class="nav-link">Contact</a>
                </nav>
                
                <div class="flex items-center gap-3">
                    <a href="../commander.php" class="btn btn-primary relative hidden md:inline-flex">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="hidden lg:inline">Panier</span>
                        <?php if (getCartItemCount() > 0): ?>
                        <span class="cart-badge"><?= getCartItemCount() ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <button class="lg:hidden p-2 text-gray-700 hover:text-primary transition-colors" id="mobile-menu-toggle" aria-label="Menu">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Menu mobile -->
        <div class="mobile-menu" id="mobile-menu">
            <button class="self-end p-2 text-gray-700 hover:text-primary mb-8" id="close-mobile-menu" aria-label="Fermer">
                <i class="fas fa-times text-xl"></i>
            </button>
            
            <nav class="flex flex-col space-y-4 flex-grow justify-center">
                <a href="../index.php" class="nav-link text-lg">Accueil</a>
                <a href="../index.php#about" class="nav-link text-lg">À propos</a>
                <a href="./produits.php" class="nav-link text-lg active">Nos produits</a>
                <a href="../index.php#savours" class="nav-link text-lg">Saveurs</a>
                <a href="../commander.php" class="nav-link text-lg">Commander</a>
                <a href="../index.php#contact" class="nav-link text-lg">Contact</a>
                
                <div class="pt-6 border-t border-gray-200">
                    <a href="../commander.php" class="btn btn-primary w-full relative">
                        <i class="fas fa-shopping-cart"></i>
                        Panier
                        <?php if (getCartItemCount() > 0): ?>
                        <span class="cart-badge"><?= getCartItemCount() ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </nav>
        </div>
        <div class="menu-overlay" id="menu-overlay"></div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content max-w-4xl mx-auto text-center">
                <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold mb-6 animate-fade-in-up">
                    Nos Délices Glacés
                </h1>
                <p class="text-xl md:text-2xl mb-8 opacity-90 animate-fade-in-up" style="animation-delay: 0.2s;">
                    Une sélection premium de glaces artisanales et sorbets rafraîchissants, 
                    créés avec passion et des ingrédients d'exception
                </p>
                <a href="#products-section" class="btn btn-primary animate-fade-in-up" style="animation-delay: 0.4s;">
                    <i class="fas fa-arrow-down"></i>
                    Découvrir nos produits
                </a>
            </div>
        </div>
    </section>

    <!-- Section Produits -->
    <section class="section bg-white" id="products-section">
        <div class="container">
            <?php if ($error_message): ?>
            <div class="bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-8 text-center">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <?= htmlspecialchars($error_message) ?>
            </div>
            <?php endif; ?>

            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl lg:text-5xl font-bold text-dark mb-6">
                    Notre Collection Premium
                </h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto leading-relaxed">
                    Chaque produit est soigneusement élaboré dans notre atelier artisanal, 
                    alliant tradition française et saveurs locales pour une expérience gustative unique
                </p>
            </div>
            
            <!-- Filtres -->
            <div class="product-filters">
                <button class="filter-btn active" data-filter="all">
                    <i class="fas fa-th-large mr-2"></i>
                    Tous nos produits
                </button>
                <?php foreach ($categories as $categorie): ?>
                <button class="filter-btn" data-filter="<?= strtolower(str_replace(' ', '-', $categorie['nom_categorie'])) ?>">
                    <i class="<?= getCategoryIcon($categorie['nom_categorie']) ?> mr-2"></i>
                    <?= htmlspecialchars($categorie['nom_categorie']) ?>
                </button>
                <?php endforeach; ?>
                <?php if (!empty($accompagnements)): ?>
                <button class="filter-btn" data-filter="accompagnements">
                    <i class="fas fa-cookie mr-2"></i>
                    Accompagnements
                </button>
                <?php endif; ?>
            </div>
            
            <!-- Grille de produits -->
            <div class="products-grid" id="products-grid">
                <?php 
                $has_products = false;
                
                // Affichage des produits par catégorie
                foreach ($categories as $categorie) {
                    $category_slug = strtolower(str_replace(' ', '-', $categorie['nom_categorie']));
                    $category_products = array_filter($produits, function($p) use ($categorie) {
                        return $p['id_categorie'] == $categorie['id_categorie'];
                    });
                    
                    foreach ($category_products as $produit) {
                        $has_products = true;
                        $image_url = getOptimizedImageUrl($produit['image_url'] ?? '');
                ?>
                <article class="product-card animate-fade-in-up" data-category="<?= $category_slug ?>" style="animation-delay: <?= rand(0, 500) ?>ms;">
                    <div class="product-image">
                        <?php if ($image_url): ?>
                        <div class="image-loader">
                            <div class="loader-spinner"></div>
                        </div>
                        <img src="<?= htmlspecialchars($image_url) ?>" 
                             alt="<?= htmlspecialchars($produit['nom']) ?>" 
                             loading="lazy"
                             onload="this.previousElementSibling.style.display='none'"
                             onerror="this.parentElement.innerHTML='<div class=\'w-full h-full bg-cream flex items-center justify-center\'><i class=\'<?= getCategoryIcon($produit['nom_categorie']) ?> text-4xl text-primary\'></i></div>'">
                        <?php else: ?>
                        <div class="w-full h-full bg-cream flex items-center justify-center">
                            <i class="<?= getCategoryIcon($produit['nom_categorie']) ?> text-4xl text-primary"></i>
                        </div>
                        <?php endif; ?>
                        <div class="product-badge">
                            <?= htmlspecialchars($produit['nom_categorie']) ?>
                        </div>
                    </div>
                    
                    <div class="product-content">
                        <h3 class="product-title"><?= htmlspecialchars($produit['nom']) ?></h3>
                        <p class="product-description">
                            <?= htmlspecialchars($produit['description'] ?? 'Savourez cette délicieuse création artisanale, préparée avec soin selon nos recettes traditionnelles.') ?>
                        </p>
                        
                        <div class="product-footer">
                            <div>
                                <div class="product-price"><?= formatPrice($produit['prix']) ?></div>
                                <div class="price-label">Prix unitaire</div>
                            </div>
                            <a href="../commander.php?product=<?= $produit['id_produit'] ?>" 
                               class="btn btn-primary"
                               title="Ajouter <?= htmlspecialchars($produit['nom']) ?> au panier">
                                <i class="fas fa-cart-plus"></i>
                                <span class="hidden sm:inline">Ajouter</span>
                            </a>
                        </div>
                    </div>
                </article>
                <?php 
                    }
                }
                
                // Affichage des accompagnements
                foreach ($accompagnements as $accompagnement) {
                    $has_products = true;
                    $image_url = getOptimizedImageUrl($accompagnement['image_url'] ?? '');
                ?>
                <article class="product-card animate-fade-in-up" data-category="accompagnements" style="animation-delay: <?= rand(0, 500) ?>ms;">
                    <div class="product-image">
                        <?php if ($image_url): ?>
                        <div class="image-loader">
                            <div class="loader-spinner"></div>
                        </div>
                        <img src="<?= htmlspecialchars($image_url) ?>" 
                             alt="<?= htmlspecialchars($accompagnement['nom']) ?>" 
                             loading="lazy"
                             onload="this.previousElementSibling.style.display='none'"
                             onerror="this.parentElement.innerHTML='<div class=\'w-full h-full bg-cream flex items-center justify-center\'><i class=\'fas fa-cookie text-4xl text-primary\'></i></div>'">
                        <?php else: ?>
                        <div class="w-full h-full bg-cream flex items-center justify-center">
                            <i class="fas fa-cookie text-4xl text-primary"></i>
                        </div>
                        <?php endif; ?>
                        <div class="product-badge">Accompagnement</div>
                    </div>
                    
                    <div class="product-content">
                        <h3 class="product-title"><?= htmlspecialchars($accompagnement['nom']) ?></h3>
                        <p class="product-description">
                            <?= htmlspecialchars($accompagnement['description'] ?? 'Accompagnement parfait pour sublimer vos desserts glacés et créer des moments gourmands inoubliables.') ?>
                        </p>
                        
                        <div class="product-footer">
                            <div>
                                <div class="product-price"><?= formatPrice($accompagnement['prix']) ?></div>
                                <div class="price-label">Prix unitaire</div>
                            </div>
                            <a href="../commander.php?accompagnement=<?= $accompagnement['id'] ?>" 
                               class="btn btn-primary"
                               title="Ajouter <?= htmlspecialchars($accompagnement['nom']) ?> au panier">
                                <i class="fas fa-cart-plus"></i>
                                <span class="hidden sm:inline">Ajouter</span>
                            </a>
                        </div>
                    </div>
                </article>
                <?php } ?>
                
                <?php if (!$has_products): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-ice-cream"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-600 mb-4">Aucun produit disponible</h3>
                    <p class="text-gray-500 mb-6 max-w-md mx-auto">
                        Nos artisans glaciers préparent de nouvelles créations. 
                        Revenez bientôt pour découvrir nos dernières innovations!
                    </p>
                    <a href="../index.php#contact" class="btn btn-outline">
                        <i class="fas fa-envelope"></i>
                        Nous contacter
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Message de filtrage vide -->
            <div class="empty-state hidden" id="no-results">
                <div class="empty-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-600 mb-4">Aucun produit trouvé</h3>
                <p class="text-gray-500 mb-6">
                    Essayez de sélectionner une autre catégorie ou consultez tous nos produits.
                </p>
                <button class="btn btn-outline" onclick="showAllProducts()">
                    <i class="fas fa-th-large"></i>
                    Voir tous les produits
                </button>
            </div>
        </div>
    </section>

    <!-- Section Avantages -->
    <section class="section bg-light">
        <div class="container">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl lg:text-5xl font-bold text-dark mb-6">
                    Pourquoi nous choisir?
                </h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto leading-relaxed">
                    Découvrez les valeurs qui font de MOVEMENTO la référence des glaces artisanales au Togo
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center p-6 bg-white rounded-xl shadow-md hover:shadow-lg transition-all duration-300">
                    <div class="w-16 h-16 bg-cream rounded-full flex items-center justify-center text-primary text-2xl mx-auto mb-4">
                        <i class="fas fa-award"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-dark">Qualité Premium</h3>
                    <p class="text-gray-600">Ingrédients sélectionnés avec soin et recettes artisanales transmises de génération en génération.</p>
                </div>
                
                <div class="text-center p-6 bg-white rounded-xl shadow-md hover:shadow-lg transition-all duration-300">
                    <div class="w-16 h-16 bg-cream rounded-full flex items-center justify-center text-primary text-2xl mx-auto mb-4">
                        <i class="fas fa-truck"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-dark">Livraison Rapide</h3>
                    <p class="text-gray-600">Livraison dans Lomé en moins de 2h avec emballage isotherme pour préserver la fraîcheur.</p>
                </div>
                
                <div class="text-center p-6 bg-white rounded-xl shadow-md hover:shadow-lg transition-all duration-300">
                    <div class="w-16 h-16 bg-cream rounded-full flex items-center justify-center text-primary text-2xl mx-auto mb-4">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-dark">Fait avec Amour</h3>
                    <p class="text-gray-600">Chaque création est le fruit de la passion de nos maîtres glaciers togolais.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Section CTA -->
    <section class="cta-section section">
        <div class="container">
            <div class="text-center max-w-4xl mx-auto relative z-10">
                <h2 class="text-3xl md:text-4xl lg:text-5xl font-bold mb-6">
                    Prêt à savourer nos délices?
                </h2>
                <p class="text-xl md:text-2xl mb-10 opacity-90 leading-relaxed">
                    Découvrez pourquoi MOVEMENTO est la référence des glaces artisanales au Togo. 
                    Commandez dès maintenant et laissez-vous transporter par nos saveurs uniques.
                </p>
                <div class="flex flex-col sm:flex-row justify-center gap-6">
                    <a href="../commander.php" class="btn bg-white text-red-600 hover:bg-cream text-lg px-8 py-4">
    <i class="fas fa-shopping-cart text-xl text-red-600"></i>
    Commander maintenant
</a>
                    <a href="../index.php#contact" class="btn btn-outline border-white text-white hover:bg-white hover:text-primary text-lg px-8 py-4">
                        <i class="fas fa-phone text-xl"></i>
                        Nous contacter
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
   <?php require_once"../includes/footer.php" ?>

    <script>
        // Configuration et variables globales
        const CONFIG = {
            animationDelay: 100,
            scrollThreshold: 100,
            filterTransition: 300
        };

        class MovementoApp {
            constructor() {
                this.init();
            }

            init() {
                this.setupEventListeners();
                this.setupScrollEffects();
                this.setupProductFilters();
                this.setupAnimations();
                this.setupAccessibility();
                this.setupImageLoading();
            }

            setupEventListeners() {
                // Menu mobile
                const menuToggle = document.getElementById('mobile-menu-toggle');
                const closeMenu = document.getElementById('close-mobile-menu');
                const mobileMenu = document.getElementById('mobile-menu');
                const menuOverlay = document.getElementById('menu-overlay');

                if (menuToggle && mobileMenu) {
                    menuToggle.addEventListener('click', () => this.openMobileMenu());
                }

                if (closeMenu) {
                    closeMenu.addEventListener('click', () => this.closeMobileMenu());
                }

                if (menuOverlay) {
                    menuOverlay.addEventListener('click', () => this.closeMobileMenu());
                }

                // Fermer le menu lors du clic sur un lien
                const mobileLinks = mobileMenu?.querySelectorAll('a');
                mobileLinks?.forEach(link => {
                    link.addEventListener('click', () => this.closeMobileMenu());
                });

                // Échapper pour fermer le menu
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        this.closeMobileMenu();
                    }
                });
            }

            openMobileMenu() {
                const mobileMenu = document.getElementById('mobile-menu');
                const menuOverlay = document.getElementById('menu-overlay');
                
                mobileMenu?.classList.add('active');
                menuOverlay?.classList.add('active');
                document.body.style.overflow = 'hidden';
            }

            closeMobileMenu() {
                const mobileMenu = document.getElementById('mobile-menu');
                const menuOverlay = document.getElementById('menu-overlay');
                
                mobileMenu?.classList.remove('active');
                menuOverlay?.classList.remove('active');
                document.body.style.overflow = '';
            }

            setupScrollEffects() {
                const header = document.getElementById('header');
                let lastScrollY = window.scrollY;

                window.addEventListener('scroll', () => {
                    const currentScrollY = window.scrollY;

                    // Effet de header au scroll
                    if (currentScrollY > CONFIG.scrollThreshold) {
                        header?.classList.add('scrolled');
                    } else {
                        header?.classList.remove('scrolled');
                    }

                    lastScrollY = currentScrollY;
                }, { passive: true });
            }

            setupProductFilters() {
                const filterButtons = document.querySelectorAll('.filter-btn');
                const productCards = document.querySelectorAll('.product-card');
                const noResults = document.getElementById('no-results');

                filterButtons.forEach(button => {
                    button.addEventListener('click', () => {
                        this.filterProducts(button, productCards, filterButtons, noResults);
                    });
                });
            }

            filterProducts(activeButton, productCards, allButtons, noResults) {
                // Mise à jour des boutons
                allButtons.forEach(btn => btn.classList.remove('active'));
                activeButton.classList.add('active');

                const filterValue = activeButton.getAttribute('data-filter');
                let visibleCount = 0;

                // Animation de sortie
                productCards.forEach(card => {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(20px)';
                });

                // Filtrage après l'animation
                setTimeout(() => {
                    productCards.forEach((card, index) => {
                        const cardCategory = card.getAttribute('data-category');
                        const shouldShow = filterValue === 'all' || cardCategory === filterValue;

                        if (shouldShow) {
                            card.style.display = 'flex';
                            visibleCount++;
                            
                            // Animation d'entrée échelonnée
                            setTimeout(() => {
                                card.style.opacity = '1';
                                card.style.transform = 'translateY(0)';
                            }, index * 50);
                        } else {
                            card.style.display = 'none';
                        }
                    });

                    // Gestion du message "aucun résultat"
                    if (visibleCount === 0) {
                        noResults?.classList.remove('hidden');
                    } else {
                        noResults?.classList.add('hidden');
                    }
                }, CONFIG.filterTransition);
            }

            setupAnimations() {
                // Configuration de l'Intersection Observer
                const observerOptions = {
                    root: null,
                    rootMargin: '0px 0px -10% 0px',
                    threshold: 0.1
                };

                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('animate-fade-in-up');
                            observer.unobserve(entry.target);
                        }
                    });
                }, observerOptions);

                // Observer les éléments à animé
                const elementsToAnimate = document.querySelectorAll('.product-card, .empty-state');
                elementsToAnimate.forEach((element, index) => {
                    element.style.animationDelay = `${index * CONFIG.animationDelay}ms`;
                    observer.observe(element);
                });
            }

            setupAccessibility() {
                // Amélioration de la navigation au clavier
                const focusableElements = document.querySelectorAll(
                    'a, button, [tabindex]:not([tabindex="-1"]), input, select, textarea'
                );

                focusableElements.forEach(element => {
                    element.addEventListener('focus', () => {
                        element.style.outline = '2px solid var(--primary)';
                        element.style.outlineOffset = '2px';
                    });

                    element.addEventListener('blur', () => {
                        element.style.outline = '';
                        element.style.outlineOffset = '';
                    });
                });
            }

            setupImageLoading() {
                // Gestion du chargement des images
                const images = document.querySelectorAll('img[loading="lazy"]');
                
                images.forEach(img => {
                    if (img.complete) {
                        const loader = img.previousElementSibling;
                        if (loader && loader.classList.contains('image-loader')) {
                            loader.style.display = 'none';
                        }
                    }
                });
            }
        }

        // Fonctions utilitaires globales
        window.showAllProducts = function() {
            const allButton = document.querySelector('.filter-btn[data-filter="all"]');
            if (allButton) {
                allButton.click();
            }
        };

        // Gestion des erreurs d'images
        function handleImageError(img) {
            const container = img.parentElement;
            const iconClass = img.getAttribute('data-icon') || 'fas fa-ice-cream';
            container.innerHTML = `
                <div class="w-full h-full bg-cream flex items-center justify-center">
                    <i class="${iconClass} text-4xl text-primary"></i>
                </div>
            `;
        }

        // Initialisation de l'application
        document.addEventListener('DOMContentLoaded', () => {
            new MovementoApp();
            
            // Preload des images critiques
            const criticalImages = document.querySelectorAll('img[loading="lazy"]');
            const imageObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src || img.src;
                        imageObserver.unobserve(img);
                    }
                });
            });

            criticalImages.forEach(img => imageObserver.observe(img));
        });

        // Gestion des performances
        let ticking = false;
        function requestTick() {
            if (!ticking) {
                requestAnimationFrame(() => {
                    ticking = false;
                });
                ticking = true;
            }
        }

        // Smooth scrolling pour les ancres
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>