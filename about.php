

<!DOCTYPE html>
<html lang="en">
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
<body>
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
                <a href="#savours" class="text-dark hover:text-primary font-medium">Saveurs</a>
                <a href="./commander.php" class="text-dark hover:text-primary font-medium">Commander</a>
                <a href="#contact" class="text-dark hover:text-primary font-medium">Contact</a>
            </nav>
            
            <div class="flex items-center gap-4">
                <a href="./commander.php" class="btn btn-primary hidden md:inline-flex">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="hidden lg:inline">Commander</span>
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
    <?php  require_once"./includes/footer.php"?> 
</body>
</html>