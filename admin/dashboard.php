<?php
require_once '../includes/db.php';

// Activer le mode d'erreur PDO
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Récupération des statistiques
$stats = [];

// Total des commandes
$stmt = $pdo->query("SELECT COUNT(*) as total FROM commandes");
$stats['total_commandes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Chiffre d'affaires total
$stmt = $pdo->query("SELECT COALESCE(SUM(montant_total), 0) as total FROM commandes WHERE statut_paiement = 'payé'");
$stats['chiffre_affaires'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Clients inscrits
$stmt = $pdo->query("SELECT COUNT(*) as total FROM clients");
$stats['total_clients'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Produits en stock faible
$stmt = $pdo->query("SELECT COUNT(*) as total FROM stock WHERE quantite <= seuil_alerte");
$stats['stock_faible'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Commandes du jour
$stmt = $pdo->query("SELECT COUNT(*) as total FROM commandes WHERE DATE(date_commande) = CURDATE()");
$stats['commandes_du_jour'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Commandes récentes (5 dernières)
$stmt = $pdo->query("SELECT * FROM commandes ORDER BY date_commande DESC LIMIT 5");
$commandes_recentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les saveurs, pots et accompagnements
$saveurs = $pdo->query("SELECT * FROM saveurs ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$pots = $pdo->query("SELECT p.* FROM produits p JOIN categories c ON p.id_categorie = c.id_categorie WHERE c.nom_categorie = 'Pots' ORDER BY p.prix")->fetchAll(PDO::FETCH_ASSOC);
$accompagnements = $pdo->query("SELECT * FROM accompagnements ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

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
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - MOVEMENTO Crèmerie</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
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

        /* Styles améliorés pour la responsivité du header */
        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            min-width: 0; /* Permet au conteneur de réduire sa taille */
        }
        
        .logo-img {
            height: 50px;
            width: 50px;
            object-fit: contain;
            transition: all 0.3s ease;
        }
        
        .brand-name {
            font-weight: bold;
            color: #4ECDC4;
            font-size: 1.1rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .nav-menu {
            display: none;
            gap: 1rem;
        }
        
        .nav-link {
            color: #374151;
            font-weight: 500;
            transition: color 0.3s ease;
            white-space: nowrap;
        }
        
        .nav-link:hover {
            color: #4ECDC4;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .order-btn {
            background-color: #4ECDC4;
            color: white;
            padding: 0.5rem 0.8rem;
            border-radius: 0.375rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            white-space: nowrap;
        }
        
        .order-btn:hover {
            background-color: #3bb5ad;
        }
        
        .mobile-menu-btn {
            display: block;
            font-size: 1.3rem;
            color: #374151;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.4rem;
        }
        
        .mobile-menu {
            position: fixed;
            top: 0;
            right: -100%;
            width: 80%;
            max-width: 320px;
            height: 100vh;
            background: white;
            z-index: 1000;
            padding: 2rem;
            box-shadow: -5px 0 15px rgba(0, 0, 0, 0.1);
            transition: right 0.3s ease;
            display: flex;
            flex-direction: column;
            gap: 1.2rem;
            overflow-y: auto;
        }
        
        .mobile-menu.open {
            right: 0;
        }
        
        .close-menu {
            align-self: flex-end;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #374151;
            cursor: pointer;
            margin-bottom: 1rem;
        }
        
        /* Media queries pour la responsivité */
        @media (min-width: 480px) {
            .logo-img {
                height: 60px;
                width: 60px;
            }
            
            .brand-name {
                font-size: 1.3rem;
            }
        }
        
        @media (min-width: 640px) {
            .logo-img {
                height: 70px;
                width: 70px;
            }
            
            .brand-name {
                font-size: 1.5rem;
            }

            .order-btn {
                padding: 0.5rem 1rem;
                gap: 0.5rem;
                font-size: 1rem;
            }
        }
        
        @media (min-width: 768px) {
            .nav-menu {
                display: flex;
            }
            
            .mobile-menu-btn {
                display: none;
            }
            
            .order-btn span {
                display: inline;
            }

            .logo-img {
                height: 80px;
                width: 80px;
            }
        }
        
        @media (min-width: 1024px) {
            .header-container {
                padding: 0 2rem;
            }
            
            .logo-container {
                gap: 0.75rem;
            }
            
            .brand-name {
                font-size: 1.75rem;
            }
            
            .nav-menu {
                gap: 1.5rem;
            }

            .header-actions {
                gap: 1rem;
            }
        }

        @media (max-width: 767px) {
            .header-container {
                padding: 0 0.5rem;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header revisé avec meilleure responsivité -->
    <header class="sticky top-0 bg-white shadow-md z-50 py-2 md:py-3">
        <div class="header-container flex justify-between items-center">
            <a href="./index.php" class="logo-container">
                <img src="../assets/img/logo2.jpg" alt="Logo Movemento" class="logo-img">
                <span class="brand-name">MOVEMENTO</span>
            </a>
            
            <nav class="nav-menu">
                <a href="./index.php" class="nav-link">Accueil</a>
                <a href="./about.php" class="nav-link">À propos</a>
                <a href="./produit.php" class="nav-link">Nos produits</a>
                <a href="./saveurs.php" class="nav-link">Saveurs</a>
                <a href="./commander.php" class="nav-link">Commander</a>
                <a href="./contact.php" class="nav-link">Contact</a>
            </nav>
            
            <div class="header-actions">
                <a href="./commander.php" class="order-btn">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="hidden sm:inline">Commander</span>
                </a>
                <button class="mobile-menu-btn" id="mobile-menu-toggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div class="mobile-menu" id="mobile-menu">
            <button class="close-menu" id="close-mobile-menu">
                <i class="fas fa-times"></i>
            </button>
            <a href="./index.php" class="nav-link py-2">Accueil</a>
            <a href="./about.php" class="nav-link py-2">À propos</a>
            <a href="./produit.php" class="nav-link py-2">Nos produits</a>
            <a href="./saveurs.php" class="nav-link py-2">Saveurs</a>
            <a href="./commander.php" class="nav-link py-2">Commander</a>
            <a href="./contact.php" class="nav-link py-2">Contact</a>
            <a href="./commander.php" class="order-btn mt-4 justify-center">
                <i class="fas fa-shopping-cart"></i>
                Commander
            </a>
        </div>
    </header>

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
                        <?php if (!empty($alertes)): ?>
                        <span class="notification-badge"><?= count($alertes) ?></span>
                        <?php endif; ?>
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
                    <a href="dashboard.php" class="py-2 px-3 rounded-lg bg-primary-50 text-primary font-medium flex items-center gap-2">
                        <i class="fas fa-tachometer-alt"></i> Tableau de bord
                    </a>
                </li>
                <li>
                    <a href="gestion_saveurs.php" class="py-2 px-3 rounded-lg hover:bg-gray-100 text-gray-700 flex items-center gap-2">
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
                <h1 class="text-3xl font-bold text-gray-900">Tableau de bord</h1>
                <p class="text-gray-600">Vue d'ensemble de votre activité</p>
            </div>
            <div class="flex items-center gap-4 mt-4 md:mt-0">
                <div class="relative">
                    <input type="text" placeholder="Rechercher..." class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
                <button class="bg-primary text-white px-4 py-2 rounded-lg flex items-center gap-2">
                    <i class="fas fa-file-export"></i> Exporter
                </button>
            </div>
        </div>

        <!-- Messages d'alerte stock -->
        <?php if (!empty($alertes)): ?>
        <div class="mb-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-yellow-700">
                        <strong>Alertes de stock</strong>
                        <?php foreach ($alertes as $alerte): ?>
                        <br><?= $alerte['message'] ?>
                        <?php endforeach; ?>
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Cartes de statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="dashboard-card bg-white p-6 rounded-xl shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="stat-label">Commandes totales</p>
                        <p class="stat-number"><?= $stats['total_commandes'] ?></p>
                    </div>
                    <div class="p-3 bg-blue-50 rounded-lg">
                        <i class="fas fa-shopping-cart text-blue-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="flex items-center text-sm text-green-600">
                        <i class="fas fa-arrow-up mr-1"></i>
                        <span><?= $stats['commandes_du_jour'] ?> aujourd'hui</span>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-card bg-white p-6 rounded-xl shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="stat-label">Chiffre d'affaires</p>
                        <p class="stat-number"><?= number_format($stats['chiffre_affaires'], 0, ',', ' ') ?> CFA</p>
                    </div>
                    <div class="p-3 bg-green-50 rounded-lg">
                        <i class="fas fa-money-bill-wave text-green-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="flex items-center text-sm text-green-600">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Performance</span>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-card bg-white p-6 rounded-xl shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="stat-label">Clients</p>
                        <p class="stat-number"><?= $stats['total_clients'] ?></p>
                    </div>
                    <div class="p-3 bg-purple-50 rounded-lg">
                        <i class="fas fa-users text-purple-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="flex items-center text-sm text-blue-600">
                        <i class="fas fa-user-plus mr-1"></i>
                        <span>Base clients</span>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-card bg-white p-6 rounded-xl shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="stat-label">Alertes stock</p>
                        <p class="stat-number"><?= $stats['stock_faible'] ?></p>
                    </div>
                    <div class="p-3 bg-red-50 rounded-lg">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="flex items-center text-sm text-red-600">
                        <i class="fas fa-bell mr-1"></i>
                        <span>Produits à réapprovisionner</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Graphiques statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
            <div class="bg-white p-6 rounded-xl shadow">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Ventes par catégorie</h2>
                <canvas id="categoriesChart" height="300"></canvas>
            </div>
            <div class="bg-white p-6 rounded-xl shadow">
                <h2 class="text-xl font-bold text-red-600 mb-4">Évolution des ventes</h2>
                <canvas id="salesChart" height="300"></canvas>
            </div>
        </div>

        <!-- Commandes récentes -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden mt-8">
            <div class="p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Commandes récentes</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="py-3 px-4 text-left">N° Commande</th>
                                <th class="py-3 px-4 text-left">Client</th>
                                <th class="py-3 px-4 text-left">Date</th>
                                <th class="py-3 px-4 text-left">Montant</th>
                                <th class="py-3 px-4 text-left">Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandes_recentes as $commande): ?>
                            <tr class="border-b">
                                <td class="py-3 px-4">#<?= $commande['id_commande'] ?></td>
                                <td class="py-3 px-4"><?= htmlspecialchars($commande['nom_client'] ?? 'Non spécifié') ?></td>
                                <td class="py-3 px-4"><?= date('d/m/Y H:i', strtotime($commande['date_commande'])) ?></td>
                                <td class="py-3 px-4"><?= number_format($commande['montant_total'], 0, ',', ' ') ?> CFA</td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?= $commande['statut'] === 'payé' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                        <?= $commande['statut'] ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 text-center">
                    <a href="commandes.php" class="text-primary hover:underline">Voir toutes les commandes →</a>
                </div>
            </div>
        </div>

        <!-- Vue d'ensemble des produits -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mt-8">
            <div class="bg-white p-6 rounded-xl shadow">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-bold text-gray-800">Saveurs</h2>
                    <span class="bg-primary-100 text-primary-800 text-sm font-medium px-2.5 py-0.5 rounded">
                        <?= count($saveurs) ?>
                    </span>
                </div>
                <div class="space-y-2">
                    <?php foreach (array_slice($saveurs, 0, 5) as $saveur): ?>
                    <div class="flex justify-between items-center py-2 border-b">
                        <span class="text-gray-700"><?= htmlspecialchars($saveur['nom']) ?></span>
                        <span class="text-sm text-gray-500"><?= $saveur['type'] ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-4 text-center">
                    <a href="gestion_saveurs.php" class="text-primary hover:underline">Gérer les saveurs →</a>
                </div>
            </div>

            <div class="bg-white p-6 rounded-xl shadow">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-bold text-gray-800">Pots</h2>
                    <span class="bg-primary-100 text-primary-800 text-sm font-medium px-2.5 py-0.5 rounded">
                        <?= count($pots) ?>
                    </span>
                </div>
                <div class="space-y-2">
                    <?php foreach (array_slice($pots, 0, 5) as $pot): ?>
                    <div class="flex justify-between items-center py-2 border-b">
                        <span class="text-gray-700"><?= htmlspecialchars($pot['nom']) ?></span>
                        <span class="text-sm text-gray-500"><?= number_format($pot['prix'], 0, ',', ' ') ?> CFA</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-4 text-center">
                    <a href="gestion_pots.php" class="text-red-600 hover:underline">Gérer les pots →</a>
                </div>
            </div>

            <div class="bg-white p-6 rounded-xl shadow">
                <div class="flex justify-between items-center mb-4">
                  <a href="gestion_accompagnements.php">  <h2 class="text-xl font-bold text-gray-800">Accompagnements</h2></a>
                    <span class="bg-primary-100 text-primary-800 text-sm font-medium px-2.5 py-0.5 rounded">
                        <?= count($accompagnements) ?>
                    </span>
                </div>
                <div class="space-y-2">
                    <?php foreach (array_slice($accompagnements, 0, 5) as $accompagnement): ?>
                    <div class="flex justify-between items-center py-2 border-b">
                        <span class="text-gray-700"><?= htmlspecialchars($accompagnement['nom']) ?></span>
                        <span class="text-sm text-gray-500"><?= number_format($accompagnement['prix'], 0, ',', ' ') ?> CFA</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-4 text-center">
                    <a href="gestion_accompagnements.php" class="text-red-600 hover:underline">Gérer les accompagnements →</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Admin -->
    <?php  require_once"../includes/footer.php" ?>
    <script>
        // Données pour les graphiques (à remplacer par des données réelles)
        const categoriesData = {
            labels: ['Crèmes glacées', 'Sorbets', 'Pots', 'Accompagnements'],
            datasets: [{
                data: [45, 25, 20, 10],
                backgroundColor: ['#FF6B6B', '#4ECDC4', '#FFD166', '#6B48FF'],
            }]
        };

        const salesData = {
            labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
            datasets: [{
                label: 'Ventes (CFA)',
                data: [120000, 190000, 150000, 180000, 220000, 250000, 200000],
                borderColor: '#4ECDC4',
                backgroundColor: 'rgba(78, 205, 196, 0.1)',
                fill: true,
                tension: 0.4
            }]
        };

        // Initialisation des graphiques
        document.addEventListener('DOMContentLoaded', function() {
            // Graphique camembert pour les catégories
            new Chart(document.getElementById('categoriesChart'), {
                type: 'doughnut',
                data: categoriesData,
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        }
                    }
                }
            });

            // Graphique linéaire pour l'évolution des ventes
            new Chart(document.getElementById('salesChart'), {
                type: 'line',
                data: salesData,
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return value.toLocaleString() + ' CFA';
                                }
                            }
                        }
                    }
                }
            });

            // Animation des statistiques
            document.querySelectorAll('.stat-number').forEach(stat => {
                const target = parseInt(stat.textContent.replace(/\s/g, ''));
                let count = 0;
                const duration = 2000; // ms
                const increment = target / (duration / 20);
                
                const timer = setInterval(() => {
                    count += increment;
                    if (count >= target) {
                        stat.textContent = target.toLocaleString();
                        clearInterval(timer);
                    } else {
                        stat.textContent = Math.ceil(count).toLocaleString();
                    }
                }, 20);
            });
        });

        // Notifications
        document.getElementById('notifications-btn').addEventListener('click', function() {
            alert('Système de notifications en cours de développement');
        });

        // Gestion du menu mobile
        const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
        const closeMobileMenu = document.getElementById('close-mobile-menu');
        const mobileMenu = document.getElementById('mobile-menu');
        
        mobileMenuToggle.addEventListener('click', () => {
            mobileMenu.classList.add('open');
            document.body.style.overflow = 'hidden';
        });
        
        closeMobileMenu.addEventListener('click', () => {
            mobileMenu.classList.remove('open');
            document.body.style.overflow = 'auto';
        });
        
        // Fermer le menu en cliquant à l'extérieur
        document.addEventListener('click', (e) => {
            if (mobileMenu.classList.contains('open') && 
                !mobileMenu.contains(e.target) && 
                e.target !== mobileMenuToggle) {
                mobileMenu.classList.remove('open');
                document.body.style.overflow = 'auto';
            }
        });
    </script>
</body>
</html>