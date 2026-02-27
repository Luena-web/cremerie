<?php
session_start();
session_regenerate_id(true);

require_once 'includes/db.php';

// Fonction pour générer un chemin d'image valide (identique à index.php)
function get_image_url($image_path) {
    if (filter_var($image_path, FILTER_VALIDATE_URL)) {
        return $image_path;
    }
    
    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
    
    if (strpos($image_path, '/') === 0) {
        return $base_url . $image_path;
    }
    
    return $base_url . '/' . ltrim($image_path, '/');
}

// Nettoyer les données de sortie
function clean_output($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Récupérer les notifications (simulées pour l'exemple)
$notifications = [
    [
        'id' => 1,
        'title' => 'Votre commande est en préparation',
        'message' => 'Votre commande #CMD-1234 est maintenant en cours de préparation.',
        'time' => 'Il y a 10 minutes',
        'read' => false,
        'type' => 'order'
    ],
    [
        'id' => 2,
        'title' => 'Promotion spéciale',
        'message' => 'Profitez de -20% sur tous les pots familiaux ce week-end!',
        'time' => 'Il y a 2 heures',
        'read' => true,
        'type' => 'promo'
    ],
    [
        'id' => 3,
        'title' => 'Votre commande a été livrée',
        'message' => 'Votre commande #CMD-1234 a été livrée avec succès. Bonne dégustation!',
        'time' => 'Hier, 15:30',
        'read' => true,
        'type' => 'order'
    ],
    [
        'id' => 4,
        'title' => 'Nouvelle saveur disponible',
        'message' => 'Découvrez notre nouvelle saveur "Fruit du Baobab" dès maintenant!',
        'time' => '23 oct.',
        'read' => true,
        'type' => 'new_flavor'
    ]
];

// Marquer une notification comme lue si l'ID est passé en paramètre
if (isset($_GET['mark_as_read']) && is_numeric($_GET['mark_as_read'])) {
    $notification_id = intval($_GET['mark_as_read']);
    // Ici, normalement, on mettrait à jour la base de données
    // Pour cette démo, on simule juste la mise à jour
    foreach ($notifications as &$notification) {
        if ($notification['id'] === $notification_id) {
            $notification['read'] = true;
            break;
        }
    }
}

// Compter les notifications non lues
$unread_count = 0;
foreach ($notifications as $notification) {
    if (!$notification['read']) {
        $unread_count++;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Notifications - MOVEMENTO Crèmerie</title>
    <meta name="description" content="Gérez vos notifications pour rester informé de vos commandes et des promotions Movemento">
    <meta name="keywords" content="notifications, movemento, crèmerie, glaces, commandes, promotions">
    <meta name="author" content="Movemento Crèmerie">
    
    <!-- Préconnexions pour améliorer les performances -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Réutilisation des styles de index.php */
        :root {
            --primary: #FF6B6B;
            --primary-dark: #E55A5A;
            --secondary: #4ECDC4;
            --dark: #1a202c;
            --light: #F7F9FC;
            --cream: #FFF8F0;
            --accent: #FFD166;
            --success: #6A994E;
            --error: #E53E3E;
            --warning: #D69E2E;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light);
            line-height: 1.6;
            overflow-x: hidden;
            color: #333;
            touch-action: manipulation;
        }

        h1, h2, h3, h4 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
        }

        /* Optimisations responsive améliorées */
        @media (max-width: 360px) {
            .hero-title {
                font-size: 1.875rem;
                line-height: 2.25rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .btn {
                padding: 0.875rem 1rem;
                font-size: 0.9rem;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 1rem;
            }
            
            .section-padding {
                padding-top: 2rem;
                padding-bottom: 2rem;
            }
            
            .hero-title {
                font-size: 2rem;
                line-height: 2.25rem;
            }
            
            .section-title {
                font-size: 1.75rem;
            }
            
            .card-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .notification-item {
                padding: 1rem;
            }
            
            .mobile-flex-col {
                flex-direction: column;
            }
            
            /* Améliorations spécifiques Android */
            .btn {
                min-height: 48px !important;
                padding: 0.75rem 1rem !important;
            }
            
            .content-container {
                padding: 1rem !important;
            }
        }

        @media (min-width: 481px) and (max-width: 767px) {
            .card-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 768px) and (max-width: 1023px) {
            .card-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
            }
        }

        @media (min-width: 1024px) {
            .card-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 2rem;
            }
        }

        /* Styles communs */
        .loading {
            position: relative;
            pointer-events: none;
            opacity: 0.6;
        }

        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid transparent;
            border-top: 2px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .nav-link {
            position: relative;
            padding: 0.5rem 0;
            transition: color 0.3s ease;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: width 0.3s ease;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        .card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border: 2px solid transparent;
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
        }

        .btn {
            padding: 0.875rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 600;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            min-height: 44px;
            width: 100%;
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }

        @media (min-width: 768px) {
            .btn {
                width: auto;
            }
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .btn-secondary {
            background: var(--light);
            color: var(--dark);
            border: 1px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: var(--secondary);
            color: white;
        }

        .btn-sm {
            padding: 0.75rem 1.25rem;
            font-size: 0.9rem;
            min-height: 44px;
        }

        .alert {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 0.5rem;
            color: white;
            font-weight: 500;
            z-index: 1000;
            max-width: 90%;
            width: 400px;
            opacity: 0;
            transform: translateY(-20px);
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        @media (max-width: 480px) {
            .alert {
                width: 90%;
                right: 5%;
                left: 5%;
                font-size: 0.9rem;
                padding: 0.875rem 1.25rem;
            }
        }

        .alert.show {
            opacity: 1;
            transform: translateY(0);
        }

        .alert.success { background-color: var(--success); }
        .alert.error { background-color: var(--error); }
        .alert.warning { background-color: var(--warning); }

        .mobile-menu {
            position: fixed;
            top: 0;
            left: -100%;
            width: 80%;
            max-width: 300px;
            height: 100vh;
            background: white;
            z-index: 9999;
            transition: left 0.3s ease;
            padding: 2rem;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .mobile-menu.active {
            left: 0;
        }

        .mobile-menu-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            background: rgba(0,0,0,0.5);
            z-index: 9998;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .mobile-menu-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        .title-underline {
            position: relative;
            display: inline-block;
            padding-bottom: 0.5rem;
        }
        
        .title-underline::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 6rem;
            height: 3px;
            background: var(--primary);
            border-radius: 3px;
        }
        
        .content-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 1.5rem;
        }
        
        .sticky-header {
            position: sticky;
            top: 0;
            z-index: 40;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .sticky-header.scrolled {
            padding-top: 0.5rem;
            padding-bottom: 0.5rem;
        }
        
        /* Styles spécifiques aux notifications */
        .notification-item {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            transition: background-color 0.2s ease;
            position: relative;
        }
        
        .notification-item.unread {
            background-color: rgba(78, 205, 196, 0.05);
        }
        
        .notification-item:hover {
            background-color: #f8fafc;
        }
        
        .notification-item:last-child {
            border-bottom: none;
        }
        
        .notification-dot {
            width: 10px;
            height: 10px;
            background-color: var(--primary);
            border-radius: 50%;
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
        }
        
        .notification-time {
            color: #718096;
            font-size: 0.875rem;
            margin-top: 0.5rem;
        }
        
        .notification-type {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .notification-type.order {
            background-color: #e1f5fe;
            color: #0288d1;
        }
        
        .notification-type.promo {
            background-color: #fff8e1;
            color: #ff8f00;
        }
        
        .notification-type.new_flavor {
            background-color: #e8f5e9;
            color: #388e3c;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #cbd5e0;
            margin-bottom: 1rem;
        }
        
        /* Améliorations pour la navbar */
        .sticky-header {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
        }
        
        .nav-link.active {
            color: var(--primary);
            font-weight: 600;
        }
        
        .nav-link.active::after {
            width: 100%;
        }
        
        #cart-icon {
            position: relative;
            padding: 0.5rem;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        
        #cart-icon:hover {
            background-color: rgba(255, 107, 107, 0.1);
        }
        
        #cart-counter {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: bold;
        }
        
        /* Améliorations pour le menu mobile */
        .mobile-menu {
            width: 85%;
            max-width: 320px;
        }
        
        .mobile-menu ul li a {
            display: block;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .mobile-menu ul li a:hover {
            background-color: rgba(255, 107, 107, 0.1);
            color: var(--primary);
        }
        
        /* Améliorations responsives supplémentaires */
        @media (max-width: 360px) {
            .hero-title {
                font-size: 1.75rem;
            }
            
            .btn {
                font-size: 0.9rem;
                padding: 0.75rem 1rem;
            }
            
            .card {
                border-radius: 0.75rem;
            }
        }
        
        /* Android specific improvements */
        .android-optimized {
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }
        
        input, select, textarea {
            font-size: 16px; /* Empêche le zoom sur iOS */
        }
        
        @media (max-width: 480px) {
            input, select, textarea {
                font-size: 16px !important; /* Force la taille de police pour éviter le zoom */
            }
        }
        
        /* Styles pour les préférences de notifications */
        .preference-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .preference-item:last-child {
            border-bottom: none;
        }
        
        .preference-info {
            flex: 1;
        }
        
        .preference-title {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .preference-desc {
            color: #718096;
            font-size: 0.875rem;
        }
        
        /* Toggle switch */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: var(--primary);
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
    </style>
</head>
<body class="android-optimized">
    <!-- Loading Overlay -->
    <div id="loading-overlay" class="fixed inset-0 bg-white bg-opacity-90 flex items-center justify-center z-50 hidden">
        <div class="text-center">
            <div class="loading w-12 h-12 mx-auto mb-4"></div>
            <p class="text-gray-600">Chargement...</p>
        </div>
    </div>

    <!-- Mobile Menu Overlay -->
    <div id="mobile-menu-overlay" class="mobile-menu-overlay"></div>

    <!-- Mobile Menu -->
    <nav id="mobile-menu" class="mobile-menu">
        <div class="flex justify-between items-center mb-8 p-4 border-b">
            <div class="flex items-center gap-2 text-xl font-bold text-primary font-playfair">
                <i class="fas fa-ice-cream"></i>
                <span>MOVEMENTO</span>
            </div>
            <button id="close-mobile-menu" class="text-2xl icon-button" aria-label="Fermer le menu">&times;</button>
        </div>
        <ul class="space-y-2 p-4">
            <li><a href="./index.php" class="block py-3 px-4 text-lg rounded-lg transition-colors">Accueil</a></li>
            <li><a href="./index.php#savours" class="block py-3 px-4 text-lg rounded-lg transition-colors">Saveurs</a></li>
            <li><a href="./index.php#pots" class="block py-3 px-4 text-lg rounded-lg transition-colors">Pots</a></li>
            <li><a href="./index.php#accompagnements" class="block py-3 px-4 text-lg rounded-lg transition-colors">Accompagnements</a></li>
            <li><a href="./index.php#commander" class="block py-3 px-4 text-lg rounded-lg transition-colors">Commander</a></li>
            <li><a href="./notification.php" class="block py-3 px-4 text-lg rounded-lg transition-colors bg-primary text-white font-medium">Notifications</a></li>
        </ul>
        <div class="absolute bottom-0 left-0 right-0 p-4 border-t">
            <div class="flex justify-center items-center gap-2 text-gray-500">
                <i class="fas fa-phone-alt"></i>
                <span>+228 90 12 34 56</span>
            </div>
        </div>
    </nav>

    <!-- Header amélioré -->
    <header class="sticky-header bg-white bg-opacity-95 shadow-md py-3">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <a href="./index.php" class="flex items-center gap-2 text-xl md:text-2xl font-bold text-primary font-playfair"> 
                <img src="./assets/img/logo2.jpg" alt="Logo Movemento" width="80" height="80" style="max-width: 80px; height: auto;">
                <span class="hidden sm:block">MOVEMENTO</span>
            </a>
            
            <div class="flex items-center gap-4">
                <nav class="desktop-nav hidden lg:block">
                    <ul class="flex space-x-6">
                        <li><a href="./index.php" class="nav-link text-lg font-medium text-dark hover:text-primary">Accueil</a></li>
                        <li><a href="./index.php#savours" class="nav-link text-lg font-medium text-dark hover:text-primary">Saveurs</a></li>
                        <li><a href="./index.php#pots" class="nav-link text-lg font-medium text-dark hover:text-primary">Pots</a></li>
                        <li><a href="./index.php#accompagnements" class="nav-link text-lg font-medium text-dark hover:text-primary">Accompagnements</a></li>
                        <li><a href="./index.php#commander" class="nav-link text-lg font-medium text-dark hover:text-primary">Commander</a></li>
                        <li><a href="./notification.php" class="nav-link text-lg font-medium text-dark hover:text-primary active">Notifications</a></li>
                    </ul>
                </nav>
                
                <!-- Cart Counter amélioré -->
                <div class="relative">
                    <a href="./index.php#commander" id="cart-icon" class="relative p-2 rounded-lg transition-colors" aria-label="Panier d'achat">
                        <i class="fas fa-shopping-cart text-xl text-dark"></i>
                        <span id="cart-counter" class="absolute -top-1 -right-1 bg-primary text-dark text-xs rounded-full w-5 h-5 flex items-center justify-center hidden">0</span>
                    </a>
                </div>
                
                <!-- Menu burger amélioré -->
                <button id="mobile-menu-toggle" class="mobile-menu-toggle lg:hidden flex flex-col justify-center items-center w-10 h-10 icon-button" aria-label="Menu mobile" aria-expanded="false">
                    <span class="w-6 h-0.5 bg-primary rounded transition-transform duration-300 transform"></span>
                    <span class="w-6 h-0.5 bg-primary rounded transition-transform duration-300 transform mt-1.5"></span>
                    <span class="w-6 h-0.5 bg-primary rounded transition-transform duration-300 transform mt-1.5"></span>
                </button>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="pt-32 pb-16 md:pt-40 md:pb-24 relative overflow-hidden bg-gradient-to-r from-primary to-secondary">
        <div class="container mx-auto px-4 relative z-10">
            <div class="max-w-2xl mx-auto text-center">
                <h1 class="hero-title responsive-title font-bold text-black mb-6 font-playfair">
                    Mes Notifications
                </h1>
                <p class="text-lg sm:text-xl text-black opacity-90 mb-10 max-w-lg mx-auto">
                    Restez informé de vos commandes et des dernières promotions
                </p>
            </div>
        </div>
    </section>

    <!-- Notifications Section -->
    <section class="section-padding py-12 md:py-20 bg-cream">
        <div class="container mx-auto px-4">
            <div class="max-w-4xl mx-auto">
                <div class="card p-6 mb-8">
                    <h2 class="text-xl font-bold text-dark mb-4">Préférences de notifications</h2>
                    
                    <div class="preference-item">
                        <div class="preference-info">
                            <div class="preference-title">Notifications push</div>
                            <div class="preference-desc">Recevez des notifications sur votre appareil</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" id="push-notifications" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <div class="preference-item">
                        <div class="preference-info">
                            <div class="preference-title">Notifications par email</div>
                            <div class="preference-desc">Recevez des emails pour vos commandes et promotions</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" id="email-notifications" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <div class="preference-item">
                        <div class="preference-info">
                            <div class="preference-title">Notifications SMS</div>
                            <div class="preference-desc">Recevez des SMS pour le suivi de vos commandes</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" id="sms-notifications">
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <div class="preference-item">
                        <div class="preference-info">
                            <div class="preference-title">Notifications de promotions</div>
                            <div class="preference-desc">Soyez informé des offres spéciales et réductions</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" id="promo-notifications" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
                
                <div class="card">
                    <div class="flex justify-between items-center p-6 border-b">
                        <h2 class="text-xl font-bold text-dark">Historique des notifications</h2>
                        <span class="text-sm text-gray-600"><?= $unread_count ?> non lue(s)</span>
                    </div>
                    
                    <div id="notifications-list">
                        <?php if (!empty($notifications)): ?>
                            <?php foreach ($notifications as $notification): ?>
                                <div class="notification-item <?= !$notification['read'] ? 'unread' : '' ?>">
                                    <?php if (!$notification['read']): ?>
                                        <span class="notification-dot"></span>
                                    <?php endif; ?>
                                    
                                    <span class="notification-type <?= $notification['type'] ?>">
                                        <?php 
                                        switch ($notification['type']) {
                                            case 'order': echo 'Commande'; break;
                                            case 'promo': echo 'Promotion'; break;
                                            case 'new_flavor': echo 'Nouvelle saveur'; break;
                                            default: echo ucfirst($notification['type']);
                                        }
                                        ?>
                                    </span>
                                    
                                    <h3 class="text-lg font-semibold text-dark"><?= clean_output($notification['title']) ?></h3>
                                    <p class="text-gray-700"><?= clean_output($notification['message']) ?></p>
                                    <div class="notification-time"><?= clean_output($notification['time']) ?></div>
                                    
                                    <?php if (!$notification['read']): ?>
                                        <div class="mt-3">
                                            <a href="?mark_as_read=<?= $notification['id'] ?>" class="text-primary hover:text-primary-dark text-sm font-medium">
                                                Marquer comme lu
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-bell-slash"></i>
                                <h3 class="text-xl font-semibold text-gray-600 mb-2">Aucune notification</h3>
                                <p class="text-gray-500">Vous n'avez aucune notification pour le moment.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($notifications)): ?>
                        <div class="p-4 border-t text-center">
                            <button class="btn btn-secondary" id="mark-all-read">
                                <i class="fas fa-check-double"></i>
                                Tout marquer comme lu
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-black pt-12 pb-6 md:pt-16 md:pb-8">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 sm:gap-12 mb-8 md:mb-12">
                <div>
                    <div class="flex items-center gap-2 text-xl md:text-2xl font-bold mb-4 md:mb-6 font-playfair">
                        <i class="fas fa-ice-cream text-primary"></i>
                        <span>Movemento</span>
                    </div>
                    <p class="text-black mb-4 md:mb-6 text-sm md:text-base">
                        Depuis 2010, Movemento réinvente l'art de la glace artisanale avec des ingrédients d'exception.
                    </p>
                    <div class="flex space-x-3 md:space-x-4">
                        <a href="#" class="w-8 h-8 md:w-10 md:h-10 bg-gray-800 rounded-full flex items-center justify-center text-gray-400 hover:text-white hover:bg-primary transition-colors icon-button">
                            <i class="fab fa-facebook-f text-sm md:text-base"></i>
                        </a>
                        <a href="#" class="w-8 h-8 md:w-10 md:h-10 bg-gray-800 rounded-full flex items-center justify-center text-gray-400 hover:text-white hover:bg-primary transition-colors icon-button">
                            <i class="fab fa-instagram text-sm md:text-base"></i>
                        </a>
                        <a href="#" class="w-8 h-8 md:w-10 md:h-10 bg-gray-800 rounded-full flex items-center justify-center text-gray-400 hover:text-white hover:bg-primary transition-colors icon-button">
                            <i class="fab fa-twitter text-sm md:text-base"></i>
                        </a>
                    </div>
                </div>
                
                <div>
                    <h4 class="text-base md:text-lg font-bold mb-4">Navigation</h4>
                    <ul class="space-y-2">
                        <li><a href="./index.php" class="text-gray-400 hover:text-primary transition-colors text-sm md:text-base">Accueil</a></li>
                        <li><a href="./index.php#savours" class="text-gray-400 hover:text-primary transition-colors text-sm md:text-base">Saveurs</a></li>
                        <li><a href="./index.php#pots" class="text-gray-400 hover:text-primary transition-colors text-sm md:text-base">Pots</a></li>
                        <li><a href="./index.php#accompagnements" class="text-gray-400 hover:text-primary transition-colors text-sm md:text-base">Accompagnements</a></li>
                        <li><a href="./index.php#commander" class="text-gray-400 hover:text-primary transition-colors text-sm md:text-base">Commander</a></li>
                        <li><a href="./notification.php" class="text-gray-400 hover:text-primary transition-colors text-sm md:text-base">Notifications</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-base md:text-lg font-bold mb-4">Informations</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-gray-400 hover:text-primary transition-colors text-sm md:text-base">À propos</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-primary transition-colors text-sm md:text-base">Conditions générales</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-primary transition-colors text-sm md:text-base">Politique de confidentialité</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-primary transition-colors text-sm md:text-base">FAQ</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-base md:text-lg font-bold mb-4">Contact</h4>
                    <ul class="space-y-2 text-gray-400 text-sm md:text-base">
                        <li class="flex items-start">
                            <i class="fas fa-map-marker-alt mt-1 mr-3"></i>
                            <span>123 Avenue des Glaciers, Lomé, Togo</span>
                        </li>
                        <li class="expires-flex items-start">
                            <i class="fas fa-phone-alt mt-1 mr-3"></i>
                            <span>+228 90 12 34 56</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-envelope mt-1 mr-3"></i>
                            <span>contact@movemento.tg</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-800 pt-6 md:pt-8 text-center text-gray-500 text-sm">
                <p>&copy; <?= date('Y') ?> Crèmerie Movemento. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <script>
        // Classe pour gérer les notifications
        class NotificationManager {
            constructor() {
                this.init();
            }
            
            init() {
                this.setupMobileMenu();
                this.setupEventListeners();
                this.setupAndroidOptimizations();
            }
            
            setupMobileMenu() {
                const toggle = document.getElementById('mobile-menu-toggle');
                const menu = document.getElementById('mobile-menu');
                const overlay = document.getElementById('mobile-menu-overlay');
                const close = document.getElementById('close-mobile-menu');

                const openMenu = () => {
                    menu.classList.add('active');
                    overlay.classList.add('active');
                    document.body.style.overflow = 'hidden';
                    toggle.setAttribute('aria-expanded', 'true');
                    toggle.classList.add('active');
                };

                const closeMenu = () => {
                    menu.classList.remove('active');
                    overlay.classList.remove('active');
                    document.body.style.overflow = '';
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.classList.remove('active');
                };

                if (toggle) toggle.addEventListener('click', openMenu);
                if (close) close.addEventListener('click', closeMenu);
                if (overlay) overlay.addEventListener('click', closeMenu);
            }
            
            setupEventListeners() {
                // Gestion du bouton "Tout marquer comme lu"
                const markAllReadBtn = document.getElementById('mark-all-read');
                if (markAllReadBtn) {
                    markAllReadBtn.addEventListener('click', () => {
                        // Dans une vraie application, on enverrait une requête au serveur
                        // Pour cette démo, on met simplement à jour l'interface
                        document.querySelectorAll('.notification-item.unread').forEach(item => {
                            item.classList.remove('unread');
                            const dot = item.querySelector('.notification-dot');
                            if (dot) dot.remove();
                            
                            const markAsReadLink = item.querySelector('a[href*="mark_as_read"]');
                            if (markAsReadLink) markAsReadLink.remove();
                        });
                        
                        // Mettre à jour le compteur
                        const unreadCounter = document.querySelector('.card .text-sm');
                        if (unreadCounter) unreadCounter.textContent = '0 non lue(s)';
                        
                        this.showAlert('Toutes les notifications ont été marquées comme lues', 'success');
                    });
                }
                
                // Gestion des préférences de notifications
                const toggleSwitches = document.querySelectorAll('.toggle-switch input');
                toggleSwitches.forEach(switchEl => {
                    switchEl.addEventListener('change', (e) => {
                        const settingId = e.target.id;
                        const isEnabled = e.target.checked;
                        
                        // Ici, normalement, on enverrait une requête au serveur pour sauvegarder la préférence
                        console.log(`Setting ${settingId} changed to: ${isEnabled}`);
                        
                        this.showAlert(`Préférence ${isEnabled ? 'activée' : 'désactivée'}`, 'success');
                    });
                });
                
                // Navigation par ancres
                document.querySelectorAll('a[href^="#"]').forEach(link => {
                    link.addEventListener('click', (e) => {
                        e.preventDefault();
                        const target = document.querySelector(link.getAttribute('href'));
                        if (target) {
                            const headerOffset = 80;
                            const elementPosition = target.getBoundingClientRect().top;
                            const offsetPosition = elementPosition + window.pageYOffset - headerOffset;
                            
                            window.scrollTo({
                                top: offsetPosition,
                                behavior: 'smooth'
                            });
                        }
                    });
                });
            }
            
            setupAndroidOptimizations() {
                // Éviter le zoom intempestif sur les formulaires
                let viewport = document.querySelector('meta[name="viewport"]');
                const preventZoom = () => {
                    viewport.setAttribute('content', 'width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no');
                    setTimeout(() => {
                        viewport.setAttribute('content', 'width=device-width, initial-scale=1.0');
                    }, 300);
                };
                
                document.querySelectorAll('input, select, textarea').forEach(el => {
                    el.addEventListener('focus', preventZoom);
                });
                
                // Gestion du clavier virtuel
                document.querySelectorAll('input, textarea').forEach(input => {
                    input.addEventListener('focus', function() {
                        setTimeout(() => {
                            this.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }, 300);
                    });
                });
            }
            
            showAlert(message, type = 'info') {
                const alertsContainer = document.createElement('div');
                alertsContainer.className = `alert ${type}`;
                alertsContainer.textContent = message;
                
                document.body.appendChild(alertsContainer);
                
                setTimeout(() => {
                    alertsContainer.classList.add('show');
                }, 100);
                
                setTimeout(() => {
                    alertsContainer.classList.remove('show');
                    setTimeout(() => {
                        if (document.body.contains(alertsContainer)) {
                            document.body.removeChild(alertsContainer);
                        }
                    }, 300);
                }, 5000);
            }
        }

        // Initialisation
        document.addEventListener('DOMContentLoaded', () => {
            const notificationManager = new NotificationManager();
            
            // Animation du menu hamburger
            const menuToggle = document.getElementById('mobile-menu-toggle');
            if (menuToggle) {
                menuToggle.addEventListener('click', function() {
                    this.classList.toggle('active');
                    const spans = this.querySelectorAll('span');
                    if (this.classList.contains('active')) {
                        spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
                        spans[1].style.opacity = '0';
                        spans[2].style.transform = 'rotate(-45deg) translate(7px, -6px)';
                    } else {
                        spans[0].style.transform = 'none';
                        spans[1].style.opacity = '1';
                        spans[2].style.transform = 'none';
                    }
                });
            }
            
            // Navigation active
            const currentPage = window.location.pathname.split('/').pop() || 'index.php';
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                if (link.getAttribute('href') === currentPage) {
                    link.classList.add('active');
                }
            });
            
            // Feedback visuel pour les interactions tactiles
            const buttons = document.querySelectorAll('button, .btn, .card');
            buttons.forEach(btn => {
                btn.addEventListener('touchstart', function() {
                    this.classList.add('active');
                }, {passive: true});
                
                btn.addEventListener('touchend', function() {
                    this.classList.remove('active');
                }, {passive: true});
            });
        });
    </script>
</body>
</html>