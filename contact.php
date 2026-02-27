<?php
session_start();
require_once './includes/db.php';
require_once './includes/header.php';
require_once './includes/functions.php';

// Traitement du formulaire de contact
$messageSent = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation des données
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $sujet = trim($_POST['sujet'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validation
    if (empty($nom)) {
        $errors['nom'] = "Le nom est obligatoire";
    }
    
    if (empty($email)) {
        $errors['email'] = "L'email est obligatoire";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "L'email n'est pas valide";
    }
    
    if (empty($sujet)) {
        $errors['sujet'] = "Le sujet est obligatoire";
    }
    
    if (empty($message)) {
        $errors['message'] = "Le message est obligatoire";
    }
    
    // Si aucune erreur, enregistrement en base de données
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO messages_contact (nom, email, sujet, message, date_creation) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$nom, $email, $sujet, $message]);
            $messageSent = true;
        } catch (PDOException $e) {
            error_log("Erreur d'enregistrement du message: " . $e->getMessage());
            $errors['general'] = "Une erreur s'est produite lors de l'envoi de votre message. Veuillez réessayer.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - MOVEMENTO Crèmerie</title>
    <meta name="description" content="Contactez MOVEMENTO Crèmerie pour toute question, commande spéciale ou feedback. Nous sommes à votre écoute.">
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/main.css">
</head>
<body class="bg-gray-50">
    <?php
    // Inclure le header
    require_once './includes/header.php';
    ?>

    <!-- Hero Section -->
    <section class="hero-contact">
        <div class="container mx-auto px-4 text-center text-white">
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold mb-6">Contactez-nous</h1>
            <p class="text-xl md:text-2xl mb-10 max-w-2xl mx-auto">
                Nous sommes à votre écoute pour toute question, commande spéciale ou simplement pour partager votre expérience
            </p>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="section-padding bg-white">
        <div class="container mx-auto px-4">
            <div class="grid md:grid-cols-2 gap-12">
                <!-- Formulaire de contact -->
                <div>
                    <h2 class="text-3xl font-bold text-dark mb-6">Envoyez-nous un message</h2>
                    
                    <?php if ($messageSent): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                        <i class="fas fa-check-circle mr-2"></i>
                        Votre message a été envoyé avec succès. Nous vous répondrons dans les plus brefs délais.
                    </div>
                    <?php elseif (!empty($errors['general'])): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <?= htmlspecialchars($errors['general']) ?>
                    </div>
                    <?php endif; ?>
                    
                    <form action="./contact.php" method="POST" class="space-y-6">
                        <div>
                            <label for="nom" class="block text-gray-700 font-medium mb-2">Nom complet *</label>
                            <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" 
                                class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-primary <?= isset($errors['nom']) ? 'border-red-500' : 'border-gray-300' ?>">
                            <?php if (isset($errors['nom'])): ?>
                            <p class="text-red-500 text-sm mt-1"><?= htmlspecialchars($errors['nom']) ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <div>
                            <label for="email" class="block text-gray-700 font-medium mb-2">Adresse email *</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                                class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-primary <?= isset($errors['email']) ? 'border-red-500' : 'border-gray-300' ?>">
                            <?php if (isset($errors['email'])): ?>
                            <p class="text-red-500 text-sm mt-1"><?= htmlspecialchars($errors['email']) ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <div>
                            <label for="sujet" class="block text-gray-700 font-medium mb-2">Sujet *</label>
                            <select id="sujet" name="sujet" class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-primary <?= isset($errors['sujet']) ? 'border-red-500' : 'border-gray-300' ?>">
                                <option value="">Sélectionnez un sujet</option>
                                <option value="Commande" <?= (($_POST['sujet'] ?? '') === 'Commande') ? 'selected' : '' ?>>Commande</option>
                                <option value="Livraison" <?= (($_POST['sujet'] ?? '') === 'Livraison') ? 'selected' : '' ?>>Livraison</option>
                                <option value="Réclamation" <?= (($_POST['sujet'] ?? '') === 'Réclamation') ? 'selected' : '' ?>>Réclamation</option>
                                <option value="Suggestion" <?= (($_POST['sujet'] ?? '') === 'Suggestion') ? 'selected' : '' ?>>Suggestion</option>
                                <option value="Autre" <?= (($_POST['sujet'] ?? '') === 'Autre') ? 'selected' : '' ?>>Autre</option>
                            </select>
                            <?php if (isset($errors['sujet'])): ?>
                            <p class="text-red-500 text-sm mt-1"><?= htmlspecialchars($errors['sujet']) ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <div>
                            <label for="message" class="block text-gray-700 font-medium mb-2">Message *</label>
                            <textarea id="message" name="message" rows="5" 
                                class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-primary <?= isset($errors['message']) ? 'border-red-500' : 'border-gray-300' ?>"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                            <?php if (isset($errors['message'])): ?>
                            <p class="text-red-500 text-sm mt-1"><?= htmlspecialchars($errors['message']) ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-full">
                            <i class="fas fa-paper-plane mr-2"></i>
                            Envoyer le message
                        </button>
                    </form>
                </div>
                
                <!-- Informations de contact -->
                <div>
                    <h2 class="text-3xl font-bold text-dark mb-6">Nos coordonnées</h2>
                    
                    <div class="space-y-6 mb-8">
                        <div class="flex items-start">
                            <div class="w-10 h-10 bg-primary bg-opacity-10 rounded-full flex items-center justify-center text-primary mr-4">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-lg mb-1">Adresse</h3>
                                <p class="text-gray-600">123 Avenue de la Glace, Lomé, Togo</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start">
                            <div class="w-10 h-10 bg-primary bg-opacity-10 rounded-full flex items-center justify-center text-primary mr-4">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-lg mb-1">Téléphone</h3>
                                <p class="text-gray-600">+228 12 34 56 78</p>
                                <p class="text-gray-600">+228 98 76 54 32</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start">
                            <div class="w-10 h-10 bg-primary bg-opacity-10 rounded-full flex items-center justify-center text-primary mr-4">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-lg mb-1">Email</h3>
                                <p class="text-gray-600">contact@movemento.tg</p>
                                <p class="text-gray-600">commandes@movemento.tg</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start">
                            <div class="w-10 h-10 bg-primary bg-opacity-10 rounded-full flex items-center justify-center text-primary mr-4">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-lg mb-1">Horaires d'ouverture</h3>
                                <p class="text-gray-600">Lundi - Vendredi: 9h - 19h</p>
                                <p class="text-gray-600">Samedi - Dimanche: 10h - 20h</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Carte (placeholder pour Google Maps) -->
                    <div class="bg-gray-200 h-64 rounded-lg flex items-center justify-center">
                        <div class="text-center text-gray-500">
                            <i class="fas fa-map-marked-alt text-4xl mb-2"></i>
                            <p>Carte interactive</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="section-padding bg-cream">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-dark title-underline mb-4">Questions Fréquentes</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">
                    Trouvez rapidement des réponses aux questions les plus courantes
                </p>
            </div>
            
            <div class="grid md:grid-cols-2 gap-8 max-w-4xl mx-auto">
                <div class="card p-6">
                    <h3 class="text-xl font-bold mb-3 flex items-center">
                        <i class="fas fa-question-circle text-primary mr-3"></i>
                        Quels sont vos délais de livraison?
                    </h3>
                    <p class="text-gray-600">Nous livrons dans tout Lomé en moins de 45 minutes. Pour les commandes en dehors de la ville, veuillez nous contacter pour connaître les délais.</p>
                </div>
                
                <div class="card p-6">
                    <h3 class="text-xl font-bold mb-3 flex items-center">
                        <i class="fas fa-question-circle text-primary mr-3"></i>
                        Proposez-vous des options sans lactose?
                    </h3>
                    <p class="text-gray-600">Oui, nous avons une sélection de sorbets aux fruits naturels qui sont naturellement sans lactose. N'hésitez pas à nous demander nos options sans lactose.</p>
                </div>
                
                <div class="card p-6">
                    <h3 class="text-xl font-bold mb-3 flex items-center">
                        <i class="fas fa-question-circle text-primary mr-3"></i>
                        Puis-je commander pour un événement spécial?
                    </h3>
                    <p class="text-gray-600">Absolument! Nous proposons des formules spéciales pour les événements (mariages, anniversaires, etc.). Contactez-nous pour discuter de vos besoins.</p>
                </div>
                
                <div class="card p-6">
                    <h3 class="text-xl font-bold mb-3 flex items-center">
                        <i class="fas fa-question-circle text-primary mr-3"></i>
                        Comment sont fabriquées vos glaces?
                    </h3>
                    <p class="text-gray-600">Nos glaces sont fabriquées artisanalement avec des ingrédients frais et locaux. Nous n'utilisons ni conservateurs ni colorants artificiels.</p>
                </div>
            </div>
            
            <div class="text-center mt-12">
                <a href="./faq.php" class="btn btn-primary">
                    <i class="fas fa-question-circle"></i>
                    Voir toutes les questions
                </a>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 bg-primary">
        <div class="container mx-auto px-4 text-center text-red-600">
            <h2 class="text-3xl md:text-4xl font-bold mb-6">Une question urgente?</h2>
            <p class="text-xl mb-10 max-w-2xl mx-auto">
                Appelez-nous directement pour une réponse immédiate
            </p>
            <a href="tel:+22812345678" class="btn bg-white text-red-600 hover:bg-gray-100">
                <i class="fas fa-phone"></i>
                +228 92 34 56 78
            </a>
        </div>
    </section>

    <style>
        .hero-contact {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://images.unsplash.com/photo-1560008581-09826d1de69e?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
             background-size: cover;
            background-position: center;
            min-height: 80vh;
            display: flex;
            align-items: center;
        }
        
        @media (max-width: 768px) {
            .hero-contact {
                padding: 100px 0 60px;
            }
        }
    </style>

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
        });
    </script>
    
    <?php require_once './includes/footer.php'; ?>
</body>
</html>