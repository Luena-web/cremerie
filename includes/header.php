<?php

require_once 'db.php';
require_once 'functions.php';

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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MOVEMENTO Crèmerie - Glaces Artisanales au Togo</title>
    <meta name="description" content="Découvrez les glaces artisanales premium de Movemento au Togo. Saveurs uniques, pots écologiques et accompagnements gourmands. Livraison à Lomé et environs.">
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/main.css">
    
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="sticky top-0 bg-white shadow-md z-50">
        <div class="container mx-auto px-4 py-3 flex justify-between items-center">
            <a href="./index.php" class="flex items-center gap-2 text-xl font-bold text-primary">
                <img src="./assets/img/logo2.jpg" alt="Logo Movemento" class="h-20 w-20 object-contain">
                <span class="hidden sm:inline">MOVEMENTO</span>
            </a>
            
            <nav class="hidden md:flex space-x-6">
                <a href="./index.php" class="text-dark hover:text-primary font-medium">Accueil</a>
                <a href="./about.php" class="text-dark hover:text-primary font-medium">À propos</a>
                <a href="./produit.php" class="text-dark hover:text-primary font-medium">Nos produits</a>
                <a href="./saveurs.php" class="text-dark hover:text-primary font-medium">Saveurs</a>
                <a href="./commander.php" class="text-dark hover:text-primary font-medium">Commander</a>
                <a href="./contact.php" class="text-dark hover:text-primary font-medium">Contact</a>
            </nav>
            
            <div class="flex items-center gap-4">
                <a href="./commander.php" class="btn btn-primary hidden md:inline-flex">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="hidden lg:inline">Panier</span>
                </a>
                <button class="md:hidden text-2xl" id="mobile-menu-toggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div class="mobile-menu" id="mobile-menu">
            <button class="close-menu" id="close-mobile-menu">
                <i class="fas fa-times"></i>
            </button>
            <a href="./index.php" class="text-dark hover:text-primary font-medium py-2">Accueil</a>
            <a href="./about.php" class="text-dark hover:text-primary font-medium py-2">À propos</a>
            <a href="./produit.php" class="text-dark hover:text-primary font-medium py-2">Nos produits</a>
            <a href="./saveurs.php" class="text-dark hover:text-primary font-medium py-2">Saveurs</a>
            <a href="./commander.php" class="text-dark hover:text-primary font-medium py-2">Commander</a>
            <a href="./contact.php" class="text-dark hover:text-primary font-medium py-2">Contact</a>
            <a href="./commander.php" class="btn btn-primary mt-4">
                <i class="fas fa-shopping-cart"></i>
                Commander
            </a>
        </div>
    </header>