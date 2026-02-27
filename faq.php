<?php
session_start();
require_once './includes/db.php';
require_once './includes/header.php';
require_once './includes/functions.php';

// Catégories de questions et réponses
$faqCategories = [
    'commandes' => [
        'title' => 'Commandes & Livraison',
        'icon' => 'fas fa-shopping-cart',
        'questions' => [
            [
                'question' => 'Comment puis-je passer commande?',
                'answer' => 'Vous pouvez passer commande directement sur notre site web dans la section "Commander", par téléphone au +228 12 34 56 78, ou via nos pages sociales (WhatsApp, Facebook, Instagram).'
            ],
            [
                'question' => 'Quels sont vos délais de livraison?',
                'answer' => 'Nous livrons dans tout Lomé en moins de 45 minutes. Pour les commandes en dehors de la ville, veuillez nous contacter pour connaître les délais exacts qui dépendent de votre localisation.'
            ],
            [
                'question' => 'Quels sont les frais de livraison?',
                'answer' => 'La livraison est gratuite pour toute commande supérieure à 10 000 FCFA dans Lomé. Pour les commandes inférieures à ce montant, des frais de 1 000 FCFA s\'appliquent. Contactez-nous pour les livraisons en dehors de Lomé.'
            ],
            [
                'question' => 'Puis-je modifier ou annuler ma commande?',
                'answer' => 'Vous pouvez modifier ou annuler votre commande dans les 15 minutes suivant sa validation. Contactez-nous directement par téléphone pour toute modification.'
            ]
        ]
    ],
    'produits' => [
        'title' => 'Nos Produits',
        'icon' => 'fas fa-ice-cream',
        'questions' => [
            [
                'question' => 'Utilisez-vous des produits locaux?',
                'answer' => 'Absolument! Nous nous engageons à soutenir les producteurs locaux. Nos fruits proviennent de fermes togolaises, et nous utilisons des ingrédients locaux autant que possible.'
            ],
            [
                'question' => 'Proposez-vous des options sans lactose?',
                'answer' => 'Oui, nous avons une sélection de sorbets aux fruits naturels qui sont naturellement sans lactose. Tous nos sorbets sont indiqués par un badge "Sorbet" sur notre site et dans nos descriptions.'
            ],
            [
                'question' => 'Vos glaces contiennent-elles des conservateurs?',
                'answer' => 'Non, toutes nos glaces sont fabriquées artisanalement sans conservateurs, colorants artificiels ni arômes artificiels. Nous utilisons uniquement des ingrédients naturels et frais.'
            ],
            [
                'question' => 'Quelle est la différence entre crème glacée et sorbet?',
                'answer' => 'Nos crèmes glacées sont préparées avec une base de lait et de crème, tandis que nos sorbets sont à base de fruits et d\'eau. Les sorbets sont donc plus légers et sans produits laitiers.'
            ]
        ]
    ],
    'livraison' => [
        'title' => 'Livraison & Retours',
        'icon' => 'fas fa-truck',
        'questions' => [
            [
                'question' => 'Dans quelles zones livrez-vous?',
                'answer' => 'Nous livrons principalement dans Lomé et ses environs. Pour les commandes en dehors de cette zone, veuillez nous contacter directement pour vérifier si la livraison est possible.'
            ],
            [
                'question' => 'Comment sont emballées vos glaces pour la livraison?',
                'answer' => 'Nous utilisons des emballages isothermes spéciaux avec des accumulateurs de froid pour garantir que vos glaces arrivent en parfait état, même par temps chaud.'
            ],
            [
                'question' => 'Que faire si ma commande n\'est pas satisfaisante?',
                'answer' => 'La satisfaction de nos clients est notre priorité. Si vous n\'êtes pas satisfait de votre commande, contactez-nous dans les 24 heures et nous trouverons une solution (remplacement ou remboursement).'
            ],
            [
                'question' => 'Puis-je venir chercher ma commande sur place?',
                'answer' => 'Oui, vous pouvez choisissez l\'option "Retrait sur place" lors de votre commande. Notre adresse est: 123 Avenue de la Glace, Lomé. Les commandes sont prêtes en 20 minutes.'
            ]
        ]
    ],
    'divers' => [
        'title' => 'Divers',
        'icon' => 'fas fa-info-circle',
        'questions' => [
            [
                'question' => 'Proposez-vous des services pour événements?',
                'answer' => 'Oui, nous proposons des formules spéciales pour les événements (mariages, anniversaires, séminaires). Contactez-nous pour discuter de vos besoins et obtenir un devis personnalisé.'
            ],
           
            [
                'question' => 'Puis-je travailler chez Movemento?',
                'answer' => 'Nous sommes toujours à la recherche de talents passionnés par les glaces et le service client. Envoyez votre CV à recrutement@movemento.tg et nous vous contacterons si un poste correspond à votre profil.'
            ],
            [
                'question' => 'Proposez-vous des programmes de fidélité?',
                'answer' => 'Oui, nous avons un programme de fidélité qui vous permet de cumuler des points à chaque commande. Tous les 100 000 FCFA dépensés, vous gagnez 1 000 FCFA de réduction sur votre prochaine commande.'
            ]
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - MOVEMENTO Crèmerie</title>
    <meta name="description" content="Trouvez réponse à toutes vos questions sur Movemento Crèmerie : commandes, livraison, produits et services. Nous sommes là pour vous aider.">
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/main.css">
    
    <style>
        .hero-faq {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://images.unsplash.com/photo-1560008581-09826d1de69e?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            min-height: 80vh;
            display: flex;
            align-items: center;
        }
        
        .faq-item {
            border-bottom: 1px solid #e5e7eb;
        }
        
        .faq-question {
            padding: 1.5rem 0;
            cursor: pointer;
            position: relative;
        }
        
        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        
        .faq-answer.active {
            max-height: 500px;
        }
        
        .faq-icon {
            transition: transform 0.3s ease;
        }
        
        .faq-item.active .faq-icon {
            transform: rotate(180deg);
        }
        
        @media (max-width: 768px) {
            .hero-faq {
                padding: 100px 0 60px;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php
    // Inclure le header
    require_once './includes/header.php';
    ?>

    <!-- Hero Section -->
    <section class="hero-faq">
        <div class="container mx-auto px-4 text-center text-white">
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold mb-6">Foire Aux Questions</h1>
            <p class="text-xl md:text-2xl mb-10 max-w-2xl mx-auto">
                Trouvez réponse à toutes vos questions sur nos produits, commandes et services
            </p>
        </div>
    </section>

    <!-- Search Section -->
    <section class="section-padding bg-white">
        <div class="container mx-auto px-4">
            <div class="max-w-3xl mx-auto">
                <div class="relative">
                    <input type="text" placeholder="Rechercher une question..." class="w-full px-6 py-4 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                    <button class="absolute right-3 top-3 bg-primary text-white p-2 rounded-lg">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
                <p class="text-center text-gray-600 mt-4">Vous ne trouvez pas de réponse? <a href="./contact.php" class="text-primary font-medium">Contactez-nous</a></p>
            </div>
        </div>
    </section>

    <!-- FAQ Content -->
    <section class="section-padding bg-cream">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-dark title-underline mb-4">Questions Fréquentes</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">
                    Parcourez nos catégories de questions pour trouver rapidement une réponse
                </p>
            </div>
            
            <!-- FAQ Navigation -->
            <div class="flex flex-wrap justify-center gap-4 mb-12">
                <?php foreach ($faqCategories as $key => $category): ?>
                <a href="#<?= $key ?>" class="px-6 py-3 bg-white rounded-full shadow-sm font-medium hover:bg-primary hover:text-white transition">
                    <i class="<?= $category['icon'] ?> mr-2"></i>
                    <?= $category['title'] ?>
                </a>
                <?php endforeach; ?>
            </div>
            
            <!-- FAQ Items -->
            <div class="max-w-4xl mx-auto">
                <?php foreach ($faqCategories as $key => $category): ?>
                <div id="<?= $key ?>" class="mb-16">
                    <h3 class="text-2xl font-bold mb-6 flex items-center">
                        <i class="<?= $category['icon'] ?> text-primary mr-3"></i>
                        <?= $category['title'] ?>
                    </h3>
                    
                    <div class="bg-white rounded-lg shadow-sm">
                        <?php foreach ($category['questions'] as $index => $faq): ?>
                        <div class="faq-item <?= $index === 0 ? 'active' : '' ?>">
                            <div class="faq-question flex justify-between items-center" onclick="toggleFaq(this)">
                                <h4 class="text-lg font-medium"><?= $faq['question'] ?></h4>
                                <i class="fas fa-chevron-down faq-icon"></i>
                            </div>
                            <div class="faq-answer <?= $index === 0 ? 'active' :'' ?>">
                                <div class="pb-6 text-gray-600">
                                    <?= $faq['answer'] ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Additional Help -->
            <div class="text-center mt-12">
                <div class="bg-white rounded-lg shadow-sm p-8 max-w-2xl mx-auto">
                    <div class="w-16 h-16 mx-auto bg-primary bg-opacity-10 rounded-full flex items-center justify-center text-primary text-2xl mb-4">
                        <i class="fas fa-question-circle"></i>
                    </div>
                    <h3 class="text-2xl font-bold mb-4">Vous ne trouvez pas réponse à votre question?</h3>
                    <p class="text-gray-600 mb-6">Notre équipe est à votre disposition pour répondre à toutes vos interrogations</p>
                    <div class="flex flex-col sm:flex-row justify-center gap-4">
                        <a href="./contact.php" class="btn btn-primary">
                            <i class="fas fa-envelope"></i>
                            Nous contacter
                        </a>
                        <a href="tel:+22812345678" class="btn bg-white text-primary border border-primary hover:bg-gray-50">
                            <i class="fas fa-phone"></i>
                            +228 12 34 56 78
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 bg-primary">
        <div class="container mx-auto px-4 text-center text-red-600">
            <h2 class="text-3xl md:text-4xl font-bold mb-6">Prêt à déguster nos délices?</h2>
            <p class="text-xl mb-10 max-w-2xl mx-auto">
                Commandez maintenant et faites-vous livrer en moins de 45 minutes à Lomé
            </p>
            <a href="./commander.php" class="btn bg-white text-red-600 hover:bg-gray-100">
                <i class="fas fa-ice-cream"></i>
                Commander maintenant
            </a>
        </div>
    </section>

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
            
            // FAQ toggle functionality
            window.toggleFaq = function(element) {
                const faqItem = element.parentElement;
                const answer = faqItem.querySelector('.faq-answer');
                
                // Toggle active class
                faqItem.classList.toggle('active');
                answer.classList.toggle('active');
            }
            
            // Open specific FAQ based on URL hash
            if (window.location.hash) {
                const targetSection = document.querySelector(window.location.hash);
                if (targetSection) {
                    setTimeout(() => {
                        targetSection.scrollIntoView({ behavior: 'smooth' });
                    }, 100);
                }
            }
        });
    </script>
    
    <?php require_once './includes/footer.php'; ?>
</body>
</html>