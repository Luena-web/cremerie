<?php
session_start();
require_once './includes/db.php';
require_once './includes/header.php';
require_once './includes/functions.php';




// Récupération des données depuis la base de données
$saveurs = [];
$accompagnements = [];
$pots = [];

try {
    // Récupération des saveurs
    $stmt = $pdo->query("SELECT * FROM saveurs ORDER BY nom LIMIT 4");
    $saveurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupération des accompagnements
    $stmt = $pdo->query("SELECT * FROM accompagnements ORDER BY nom LIMIT 3");
    $accompagnements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupération des pots
    $stmt = $pdo->query("SELECT p.* FROM produits p JOIN categories c ON p.id_categorie = c.id_categorie WHERE c.nom_categorie = 'Pots' ORDER BY p.prix LIMIT 3");
    $pots = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // En cas d'erreur, on utilise des tableaux vides
    error_log("Erreur de base de données: " . $e->getMessage());
}

/* Fonction pour générer un chemin d'image valide
function get_image_url($image_path) {
    if (empty($image_path)) return null;
    
    // Si le chemin est déjà une URL complète
    if (filter_var($image_path, FILTER_VALIDATE_URL)) {
        return $image_path;
    }
    
    // Construire le chemin absolu
    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
    
    // Si le chemin commence par un slash, c'est un chemin absolu
    if (strpos($image_path, '/') === 0) {
        return $base_url . $image_path;
    }
    
    // Par défaut, on considère que c'est un chemin relatif
    return $base_url . '/' . ltrim($image_path, '/');
}*/

/* Nettoyer les données de sortie
function clean_output($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');}*/



?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MOVEMENTO Crèmerie - Glaces Artisanales au Togo</title>
    <meta name="description" content="Découvrez les glaces artisanales premium de Movemento au Togo.Movemento, Crèmerie à Lomé, Saveurs uniques, pots écologiques et accompagnements gourmands. Livraison à Lomé et environs.">
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/main.css">
    
</head>
<body class="bg-gray-50">
  
   
    <!-- Hero Section -->
    <section class="hero">
        <div class="container mx-auto px-4 text-center text-white">
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold mb-6">L'Artisanat Glacé Réinventé</h1>
            <p class="text-xl md:text-2xl mb-10 max-w-2xl mx-auto">
                Movemento transforme les ingrédients nobles en expériences gustatives inoubliables
            </p>
            <div class="flex flex-col sm:flex-row justify-center gap-4">
                <a href="./commander.php" class="btn btn-primary">
                    <i class="fas fa-ice-cream"></i>
                    Commander maintenant
                </a>
                <a href="./produit.php" class="btn bg-white bg-opacity-20 text-white hover:bg-white hover:bg-opacity-30">
                    <i class="fas fa-list"></i>
                    Découvrir nos produits
                </a>
            </div>
        </div>
    </section>

    <!-- About Section 
    <section id="about" class="section-padding bg-cream">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-dark title-underline mb-4">Notre Histoire</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">
                    Depuis 2010, Movemento crée des glaces artisanales exceptionnelles avec des ingrédients locaux sélectionnés avec soin.
                </p>
            </div>
            
            <div class="grid md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="w-16 h-16 mx-auto bg-primary rounded-full flex items-center justify-center text-white text-2xl mb-4">
                        <i class="fas fa-leaf" style="color: green;"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Ingrédients Naturels</h3>
                    <p class="text-gray-600">Nous utilisons uniquement des ingrédients frais et naturels, sourcés localement auprès de producteurs togolais.</p>
                </div>
                
                <div class="text-center">
                    <div class="w-16 h-16 mx-auto bg-primary rounded-full flex items-center justify-center text-white text-2xl mb-4">
                        <i class="fas fa-heart" style="color: red;"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2" >Fait Main</h3>
                    <p class="text-gray-600">Chaque glace est préparée artisanalement avec passion et savoir-faire dans notre laboratoire à Lomé.</p>
                </div>
                
                <div class="text-center">
                    <div class="w-16 h-16 mx-auto bg-primary rounded-full flex items-center justify-center text-white text-2xl mb-4">
                        <i class="fas fa-truck"  style="color: crimson;"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Livraison Rapide</h3>
                    <p class="text-gray-600">Nous livrons dans toute la ville de Lomé en moins de 45 minutes pour préserver la qualité de nos produits.</p>
                </div>
            </div>
        </div>
    </section>-->

   
    <!-- Products Section -->
<section id="products" class="section-padding bg-white">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16">
            <h2 class="text-3xl md:text-4xl font-bold text-dark title-underline mb-4">Nos Produits</h2>
            <p class="text-gray-600 max-w-2xl mx-auto">
                Découvrez notre gamme de produits glacés et accompagnements gourmands
            </p>
        </div>
        
        <div class="grid md:grid-cols-3 gap-8">
            <div class="card text-center">
                <div class="p-6">
                    <div class="w-20 h-20 mx-auto bg-gray-200 rounded-full flex items-center justify-center text-3xl text-primary mb-4">
                        <i class="fas fa-ice-cream"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Glaces Artisanales</h3>
                    <p class="text-gray-600 mb-4">Découvrez nos crèmes glacées et sorbets préparés avec des fruits locaux de saison.</p>
                    <button class="btn btn-primary"><a href="./saveurs.php" class="text-white-900 font-medium">Voir les saveurs →</a>
</button>
                </div>
            </div>
            
            <div class="card text-center">
                <div class="p-6">
                    <div class="w-20 h-20 mx-auto bg-gray-200 rounded-full flex items-center justify-center text-3xl text-primary mb-4">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Pots Gourmands</h3>
                    <p class="text-gray-600 mb-4">Nos pots de différentes tailles pour satisfaire toutes vos envies de fraîcheur.</p>
    <button class="btn btn-primary">
        <a href="./commander.php" class="text-white-900  font-medium">Découvrir →</a>
</button>
                </div>
            </div>
            
            <div class="card text-center">
                <div class="p-6">
                    <div class="w-20 h-20 mx-auto bg-gray-200 rounded-full flex items-center justify-center text-3xl text-primary mb-4">
                        <i class="fas fa-cookie"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Accompagnements</h3>
                    <p class="text-gray-600 mb-4">Complétez votre glace avec nos délicieux accompagnements faits maison.</p>
                    <button class="btn btn-primary"> <a href="./commander.php" class="text-white-900 font-medium">En savoir plus →</a>
</button>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-12">
            <a href="./commander.php" class="btn btn-primary">
                <i class="fas fa-shopping-cart"></i>
                Voir tous les produits
            </a>
        </div>
    </div>
</section>

    <!-- Savours Section -->
    <section id="savours" class="section-padding bg-cream">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-dark title-underline mb-4">Nos Saveurs Populaires</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">
                    Découvrez quelques-unes de nos saveurs les plus appréciées
                </p>
            </div>
            
            <?php if (count($saveurs) > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($saveurs as $saveur): ?>
                <div class="card">
                    <div class="image-container">
                        <?php 
                        $image_url = get_image_url($saveur['image_url']);
                        if (!empty($image_url)): ?>
                        <img src="<?= clean_output($image_url) ?>" alt="<?= clean_output($saveur['nom']) ?>">
                        <?php else: ?>
                        <div class="w-full h-full bg-gray-200 flex items-center justify-center">
                            <i class="fas fa-ice-cream text-4xl text-gray-400"></i>
                        </div>
                        <?php endif; ?>
                        
                        <div class="absolute top-2 right-2">
                            <span class="tag <?= $saveur['type'] === 'cream' ? 'cream' : 'sorbet' ?>">
                                <?= $saveur['type'] === 'cream' ? 'Crème' : 'Sorbet' ?>
                            </span>
                        </div>
                    </div>
                    <div class="p-4">
                        <h3 class="font-bold text-lg mb-2"><?= clean_output($saveur['nom']) ?></h3>
                        <p class="text-gray-600 text-sm"><?= clean_output($saveur['description'] ?? 'Description non disponible') ?></p>
                        <!--<div class="mt-3 text-primary font-bold">
                            <?= number_format($saveur['prix_base'] ?? 0, 0, ',', ' ') ?> FCFA
                        </div>-->
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-8">
                <div class="w-24 h-24 mx-auto bg-gray-200 rounded-full flex items-center justify-center text-4xl text-gray-400 mb-4">
                    <i class="fas fa-ice-cream"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-600 mb-2">Aucune saveur disponible</h3>
                <p class="text-gray-500">Revenez bientôt pour découvrir nos nouvelles saveurs!</p>
            </div>
            <?php endif; ?>
            
            <div class="text-center mt-12">
                <a href="./commander.php" class="btn btn-primary">
                    <i class="fas fa-ice-cream"></i>
                    Voir toutes les saveurs
                </a>
            </div>
        </div>
    </section>

    <!-- Pots Section -->
    <section class="section-padding bg-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-dark title-underline mb-4">Nos Pots</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">
                    Choisissez le format qui convient à votre occasion
                </p>
            </div>
            
            <?php if (count($pots) > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php foreach ($pots as $pot): ?>
                <div class="card text-center">
                    <div class="image-container">
                        <?php 
                        $image_url = get_image_url($pot['image_url']);
                        if (!empty($image_url)): ?>
                        <img src="<?= clean_output($image_url) ?>" alt="<?= clean_output($pot['nom']) ?>">
                        <?php else: ?>
                        <div class="w-full h-full bg-gray-200 flex items-center justify-center">
                            <i class="fas fa-utensils text-4xl text-gray-400"></i>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="p-6">
                        <h3 class="text-xl font-bold mb-2"><?= clean_output($pot['nom']) ?></h3>
                        <p class="text-gray-600 mb-4"><?= clean_output($pot['description'] ?? 'Description non disponible') ?></p>
                        <div class="mb-4">
                            <span class="text-xl font-bold text-primary">
                                <?= number_format($pot['prix'], 0, ',', ' ') ?> FCFA
                            </span>
                        </div>
                        <a href="./commander.php" class="btn btn-primary">
                            Commander
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-8">
                <div class="w-24 h-24 mx-auto bg-gray-200 rounded-full flex items-center justify-center text-4xl text-gray-400 mb-4">
                    <i class="fas fa-utensils"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-600 mb-2">Aucun pot disponible</h3>
                <p class="text-gray-500">Revenez bientôt pour découvrir nos pots!</p>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Accompagnements Section -->
    <section class="section-padding bg-cream">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-dark title-underline mb-4">Nos Accompagnements</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">
                    Complétez votre expérience glacée avec nos délicieux accompagnements
                </p>
            </div>
            
            <?php if (count($accompagnements) > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php foreach ($accompagnements as $accompagnement): ?>
                <div class="card">
                    <div class="image-container">
                        <?php 
                        $image_url = get_image_url($accompagnement['image_url']);
                        if (!empty($image_url)): ?>
                        <img src="<?= clean_output($image_url) ?>" alt="<?= clean_output($accompagnement['nom']) ?>">
                        <?php else: ?>
                        <div class="w-full h-full bg-gray-200 flex items-center justify-center">
                            <i class="fas fa-cookie text-4xl text-gray-400"></i>
                        </div>
                        <?php endif; ?>
                        
                        <div class="absolute top-2 right-2">
                            <span class="tag accompagnement">Accompagnement</span>
                        </div>
                    </div>
                    <div class="p-4">
                        <h3 class="font-bold text-lg mb-2"><?= clean_output($accompagnement['nom']) ?></h3>
                        <p class="text-gray-600 text-sm mb-4"><?= clean_output($accompagnement['description'] ?? 'Description non disponible') ?></p>
                        <div class="flex justify-between items-center">
                            <span class="text-primary font-bold">
                                <?= number_format($accompagnement['prix'], 0, ',', ' ') ?> FCFA
                            </span>
                           <button class="btn btn-primary"> <a href="./commander.php" class="text-primary font-medium">
                                Ajouter →
                            </a></button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-8">
                <div class="w-24 h-24 mx-auto bg-gray-200 rounded-full flex items-center justify-center text-4xl text-gray-400 mb-4">
                    <i class="fas fa-cookie"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-600 mb-2">Aucun accompagnement disponible</h3>
                <p class="text-gray-500">Revenez bientôt pour découvrir nos accompagnements!</p>
            </div>
            <?php endif; ?>
        </div>
    </section>
    <!-- About-->
     <section id="about" class="section-padding bg-cream">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-dark title-underline mb-4">Notre Histoire</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">
                    Depuis 2010, Movemento crée des glaces artisanales exceptionnelles avec des ingrédients locaux sélectionnés avec soin.
                </p>
            </div>
            
            <div class="grid md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="w-16 h-16 mx-auto bg-primary rounded-full flex items-center justify-center text-white text-2xl mb-4">
                        <i class="fas fa-leaf" style="color: green;"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Ingrédients Naturels</h3>
                    <p class="text-gray-600">Nous utilisons uniquement des ingrédients frais et naturels, sourcés localement auprès de producteurs togolais.</p>
                </div>
                
                <div class="text-center">
                    <div class="w-16 h-16 mx-auto bg-primary rounded-full flex items-center justify-center text-white text-2xl mb-4">
                        <i class="fas fa-heart" style="color: red;"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2" >Fait Main</h3>
                    <p class="text-gray-600">Chaque glace est préparée artisanalement avec passion et savoir-faire dans notre laboratoire à Lomé.</p>
                </div>
                
                <div class="text-center">
                    <div class="w-16 h-16 mx-auto bg-primary rounded-full flex items-center justify-center text-white text-2xl mb-4">
                        <i class="fas fa-truck"  style="color: crimson;"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Livraison Rapide</h3>
                    <p class="text-gray-600">Nous livrons dans toute la ville de Lomé en moins de 45 minutes pour préserver la qualité de nos produits.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="section-padding bg-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-dark title-underline mb-4">Ce que disent nos clients</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">
                    Découvrez les expériences de ceux qui ont déjà goûté à nos délices
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="card p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gray-200 rounded-full"></div>
                        <div class="ml-4">
                            <h4 class="font-bold">Koffi A.</h4>
                            <p class="text-gray-600 text-sm">Lomé</p>
                        </div>
                    </div>
                    <p class="text-gray-600">"Les glaces Movemento sont tout simplement exceptionnelles. La texture est incroyable et les saveurs sont authentiques."</p>
                    <div class="flex text-yellow-400 mt-4">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                </div>
                
                <div class="card p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gray-200 rounded-full"></div>
                        <div class="ml-4">
                            <h4 class="font-bold">Afi S.</h4>
                            <p class="text-gray-600 text-sm">Lomé</p>
                        </div>
                    </div>
                    <p class="text-gray-600">"J'adore leurs sorbets à la mangue! On sent vraiment le goût du fruit frais. Le service livraison est rapide et professionnel."</p>
                    <div class="flex text-yellow-400 mt-4">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                </div>
                
                <div class="card p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gray-200 rounded-full"></div>
                        <div class="ml-4">
                            <h4 class="font-bold">Yao M.</h4>
                            <p class="text-gray-600 text-sm">Lomé</p>
                        </div>
                    </div>
                    <p class="text-gray-600">"Le pot familial est parfait pour nos soirées en famille. Les enfants adorent et nous apprécions la qualité des ingrédients."</p>
                    <div class="flex text-yellow-400 mt-4">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 bg-primary">
        <div class="container mx-auto px-4 text-center text-black">
            <h2 class="text-3xl md:text-4xl font-bold mb-6">Prêt à découvrir nos délices?</h2>
            <p class="text-xl mb-10 max-w-2xl mx-auto" style="color: red;">
                Commandez maintenant et faites-vous livrer en moins de 45 minutes à Lomé
            </p>
            <a href="./commander.php" class="btn btn-primary text-secondary hover:bg-black">
                <i class="fas fa-ice-cream"></i>
                Commander maintenant
            </a>
        </div>
    </section>

    <!-- Footer 
    <footer id="contact" class="bg-gray-900 text-white pt-16 pb-8">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
                <div>
                    <div class="flex items-center gap-2 text-xl font-bold mb-6">
                        <img src="./assets/img/logo2.jpg" alt="Logo Movemento" class="h-8 w-8 object-contain">
                        <span>MOVEMENTO</span>
                    </div>
                    <p class="mb-6 text-gray-400">
                        Depuis 2010, Movemento réinvente l'art de la glace artisanale avec des ingrédients d'exception.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center text-white hover:bg-primary transition-colors">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center text-white hover:bg-primary transition-colors">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center text-white hover:bg-primary transition-colors">
                            <i class="fab fa-twitter"></i>
                        </a>
                    </div>
                </div>
                
                <div>
                    <h4 class="text-lg font-bold mb-6">Liens rapides</h4>
                    <ul class="space-y-2">
                        <li><a href="./index.php" class="text-gray-400 hover:text-white transition-colors">Accueil</a></li>
                        <li><a href="#about" class="text-gray-400 hover:text-white transition-colors">À propos</a></li>
                        <li><a href="#products" class="text-gray-400 hover:text-white transition-colors">Nos produits</a></li>
                        <li><a href="#savours" class="text-gray-400 hover:text-white transition-colors">Saveurs</a></li>
                        <li><a href="./commander.php" class="text-gray-400 hover:text-white transition-colors">Commander</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-bold mb-6">Informations</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Conditions générales</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Politique de confidentialité</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">FAQ</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-bold mb-6">Contact</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li class="flex items-center">
                            <i class="fas fa-map-marker-alt mr-3"></i>
                            <span>123 Avenue des Glaciers, Lomé, Togo</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-phone-alt mr-3"></i>
                            <span>+228 90 12 34 56</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-envelope mr-3"></i>
                            <span>contact@movemento.tg</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-800 pt-8 text-center text-gray-400">
                <p>&copy; <?php echo date('Y'); ?> Crèmerie Movemento. Tous droits réservés.</p>
            </div>
        </div>
    </footer> -->

    <script>
        // Mobile menu functionality
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('mobile-menu-toggle');
            const closeMenu = document.getElementById('close-mobile-menu');
            const mobileMenu = document.getElementById('mobile-menu');
            
            if (menuToggle && mobileMenu) {
                menuToggle.addEventListener('click', function() {
                    mobileMenu.classList.add('active');
                    document.body.style.overflow = 'hidden';
                });
            }
            
            if (closeMenu && mobileMenu) {
                closeMenu.addEventListener('click', function() {
                    mobileMenu.classList.remove('active');
                    document.body.style.overflow = '';
                });
            }
            
            // Close menu when clicking on a link
            const mobileLinks = mobileMenu.querySelectorAll('a');
            mobileLinks.forEach(link => {
                link.addEventListener('click', function() {
                    mobileMenu.classList.remove('active');
                    document.body.style.overflow = '';
                });
            });
            
            // Smooth scrolling for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    
                    const targetId = this.getAttribute('href');
                    if (targetId === '#') return;
                    
                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        const headerOffset = 80;
                        const elementPosition = targetElement.getBoundingClientRect().top;
                        const offsetPosition = elementPosition + window.pageYOffset - headerOffset;
                        
                        window.scrollTo({
                            top: offsetPosition,
                            behavior: 'smooth'
                        });
                    }
                });
            });
        });
    </script>
    <?php     require_once './includes/footer.php';?>
</body>
</html>