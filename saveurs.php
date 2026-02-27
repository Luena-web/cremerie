<?php
session_start();
require_once './includes/db.php';
require_once './includes/header.php';
require_once './includes/functions.php';

// Récupération des données depuis la base de données
$saveurs = [];
$types = ['Tous', 'Crème', 'Sorbet'];

try {
    // Récupération de tous les types disponibles
    $type_stmt = $pdo->query("SELECT DISTINCT type FROM saveurs");
    $db_types = $type_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Récupération de toutes les saveurs
    $query = "SELECT * FROM saveurs ORDER BY nom";
    
    // Filtrer par type si spécifié
    if (isset($_GET['type']) && !empty($_GET['type']) && $_GET['type'] !== 'Tous') {
        $type_filter = $_GET['type'] === 'Crème' ? 'cream' : 'sorbet';
        $query = "SELECT * FROM saveurs WHERE type = :type ORDER BY nom";
        $stmt = $pdo->prepare($query);
        $stmt->execute(['type' => $type_filter]);
    } else {
        $stmt = $pdo->query($query);
    }
    
    $saveurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // En cas d'erreur, on utilise un tableau vide
    error_log("Erreur de base de données: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nos Saveurs - MOVEMENTO Crèmerie</title>
    <meta name="description" content="Découvrez toutes nos saveurs de glaces artisanales. Crèmes glacées et sorbets faits maison avec des ingrédients naturels et locaux.">
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/main.css">
    
    <style>
        .filter-btn {
            transition: all 0.3s ease;
        }
        .filter-btn.active {
            background-color: #f63b3bff;
            color: white;
        }
        .py-16{
            background: #bd5656ff;
        }
    </style>
</head>
<body class="bg-gray-50">
   
    <!-- Hero Section -->
<section class="hero-savours">
    <div class="container mx-auto px-4">
        <div class="hero-content max-w-4xl mx-auto text-center">
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold mb-6 animate-fade-in-up text-white">
                Nos Saveurs Exquises
            </h1>
            <p class="text-xl md:text-2xl mb-8 opacity-90 text-white animate-fade-in-up" style="animation-delay: 0.2s;">
                Découvrez notre sélection premium de glaces artisanales et sorbets fruités, 
                créés avec passion et des ingrédients d'exception!
            </p>
            <a href="#savours-section" class="btn btn-primary animate-fade-in-up inline-flex items-center" style="animation-delay: 0.4s;">
                <i class="fas fa-arrow-down mr-2"></i>
                Découvrir nos saveurs
            </a>
        </div>
    </div>
</section>

<style>
.hero-savours {
    background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.4)), 
                url('https://images.unsplash.com/photo-1570197788417-0e82375c9371?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
    background-size: cover;
    background-position: center;
    padding: 8rem 0;
    position: relative;
}

.animate-fade-in-up {
    opacity: 0;
    transform: translateY(20px);
    animation: fadeInUp 0.8s ease-out forwards;
}

@keyframes fadeInUp {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.btn {
    display: inline-block;
    padding: 0.75rem 1.5rem;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-primary {
    background-color:#FF6B6B;
    color: white;
}

.btn-primary:hover {
    background-color: #FF6B6B;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}
</style>

    <!-- Filtres Section -->
    <section class="section-padding bg-cream">
        <div class="container mx-auto px-4">
            <div class="text-center mb-8">
                <h2 class="text-2xl md:text-3xl font-bold text-dark mb-4">Filtrer par type</h2>
                <div class="flex flex-wrap justify-center gap-4">
                    <a href="saveurs.php?type=Tous" class="filter-btn <?= (!isset($_GET['type']) || (isset($_GET['type']) && $_GET['type'] === 'Tous')) ? 'active' : '' ?> px-6 py-2 rounded-full border border-primary text-primary hover:bg-primary hover:text-white">
                        Tous
                    </a>
                    <a href="saveurs.php?type=Crème" class="filter-btn <?= (isset($_GET['type']) && $_GET['type'] === 'Crème') ? 'active' : '' ?> px-6 py-2 rounded-full border border-primary text-primary hover:bg-primary hover:text-white">
                        Crèmes glacées
                    </a>
                    <a href="saveurs.php?type=Sorbet" class="filter-btn <?= (isset($_GET['type']) && $_GET['type'] === 'Sorbet') ? 'active' : '' ?> px-6 py-2 rounded-full border border-primary text-primary hover:bg-primary hover:text-white">
                        Sorbets
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Saveurs Section -->
    <section class="section-padding bg-primary">
        <div class="container mx-auto px-4">
            <?php if (count($saveurs) > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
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
                        <p class="text-gray-600 text-sm mb-4"><?= clean_output($saveur['description'] ?? 'Description non disponible') ?></p>
                        <div class="flex justify-between items-center">
                            
                            <a href="./commander.php?saveur=<?= $saveur['id_saveur'] ?>" class="btn btn-primary text-sm">
                                Commander
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-16">
                <div class="w-24 h-24 mx-auto bg-gray-200 rounded-full flex items-center justify-center text-4xl text-gray-400 mb-4">
                    <i class="fas fa-ice-cream"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-600 mb-2">Aucune saveur disponible</h3>
                <p class="text-gray-500">Revenez bientôt pour découvrir nos nouvelles saveurs!</p>
                <a href="./index.php" class="btn btn-primary mt-6">
                    <i class="fas fa-arrow-left"></i>
                    Retour à l'accueil
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- CTA Section -->
   <section class="py-16 bg-primary">
    <div class="container mx-auto px-4 text-center text-red-100">
        <h2 class="text-3xl md:text-4xl font-bold mb-6">Vous avez trouvé votre saveur préférée?</h2>
        <p class="text-xl mb-10 max-w-2xl mx-auto">
            Commandez maintenant et faites-vous livrer en moins de 45 minutes à Lomé
        </p>
        <a href="./commander.php" class="inline-block  bg-white text-red-600 font-bold py-3 px-8 rounded-full transition-all duration-300 hover:bg-gray-100 hover:shadow-lg">
            <i class="fas fa-ice-cream mr-2"></i>
            Commander maintenant
        </a>
    </div>
</section>

    <script>
        // Filtrage des saveurs
        document.addEventListener('DOMContentLoaded', function() {
            // Mise en évidence du filtre actif
            const filterButtons = document.querySelectorAll('.filter-btn');
            const urlParams = new URLSearchParams(window.location.search);
            const currentFilter = urlParams.get('type') || 'Tous';
            
            filterButtons.forEach(btn => {
                const filterValue = btn.getAttribute('href').split('=')[1];
                if (filterValue === currentFilter) {
                    btn.classList.add('active');
                }
            });
            
            // Animation au défilement
            const observerOptions = {
                root: null,
                rootMargin: '0px',
                threshold: 0.1
            };
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = 1;
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);
            
            // Observer les cartes de saveurs
            document.querySelectorAll('.card').forEach(card => {
                card.style.opacity = 0;
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                observer.observe(card);
            });
        });
    </script>
    <?php require_once './includes/footer.php'; ?>
</body>
</html>