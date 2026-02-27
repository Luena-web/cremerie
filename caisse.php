<?php
session_start();
session_regenerate_id(true);


require_once './includes/db.php';
require_once './includes/header.php';


/*Fonction pour générer un chemin d'image valide
function get_image_url($image_path) {
    if (filter_var($image_path, FILTER_VALIDATE_URL)) {
        return $image_path;
    }
    
    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
    
    if (strpos($image_path, '/') === 0) {
        return $base_url . $image_path;
    }
    
    return $base_url . '/' . ltrim($image_path, '/');
}*/ 

// Récupération des données depuis la base de données
$saveurs = [];
$accompagnements = [];
$pots = [];
$commandes = [];
$ventes = [];

try {
    // Saveurs
    $stmt = $pdo->query("SELECT * FROM saveurs ORDER BY nom");
    $saveurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Accompagnements
    $stmt = $pdo->query("SELECT * FROM accompagnements ORDER BY nom");
    $accompagnements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Pots
    $stmt = $pdo->query("SELECT p.* 
                        FROM produits p
                        JOIN categories c ON p.id_categorie = c.id_categorie
                        WHERE c.nom_categorie = 'Pots'
                        ORDER BY p.prix");
    $pots = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Commandes en ligne (dernières 10)
    $stmt = $pdo->query("SELECT * FROM commandes ORDER BY date_commande DESC LIMIT 10");
    $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Ventes en boutique (dernières 10)
    $stmt = $pdo->query("SELECT * FROM ventes ORDER BY date_vente DESC LIMIT 10");
    $ventes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Gestion d'erreur silencieuse
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MOVEMENTO Crèmerie - Interface Caissière</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <style>
        :root {
            --primary: rgba(39, 125, 77, 1);
            --primary-dark: #1d774aff;
            --secondary: #3dd070ff;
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
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f2f5;
            color: #333;
            line-height: 1.6;
        }

        .cashier-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 1rem;
        }
        
        .cashier-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .cashier-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            overflow-x: auto;
            padding-bottom: 0.5rem;
        }
        
        .cashier-tab {
            padding: 0.75rem 1.5rem;
            background-color: #e2e8f0;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            font-weight: 500;
        }
        
        .cashier-tab.active {
            background-color: var(--primary);
            color: white;
        }
        
        .cashier-content {
            display: none;
            background: white;
            border-radius: 0.75rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .cashier-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .product-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
            border: 2px solid transparent;
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        .product-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 15px rgba(0,0,0,0.1);
            border-color: var(--primary);
        }
        
        .product-card.selected {
            border-color: var(--primary);
            background-color: rgba(255, 107, 107, 0.1);
        }
        
        .cashier-summary {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-top: 1.5rem;
        }
        
        .cashier-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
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
            font-size: 0.9rem;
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
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-warning {
            background: var(--warning);
            color: white;
        }
        
        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .order-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border-left: 4px solid var(--primary);
            position: relative;
        }
        
        .order-status {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .status-pending {
            background-color: #fffbeb;
            color: #d97706;
        }
        
        .status-preparation {
            background-color: #dbeafe;
            color: #3b82f6;
        }
        
        .status-ready {
            background-color: #dcfce7;
            color: #16a34a;
        }
        
        .status-delivered {
            background-color: #f0fdf4;
            color: #15803d;
        }
        
        .order-items {
            margin-top: 1rem;
            border-top: 1px solid #e2e8f0;
            padding-top: 1rem;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        
        .order-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        
        .sale-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--secondary);
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 0.75rem;
            padding: 2rem;
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        
        .receipt {
            font-family: 'Courier New', monospace;
            background: white;
            padding: 1.5rem;
            border: 1px dashed #ccc;
            border-radius: 0.5rem;
            max-width: 300px;
            margin: 0 auto;
        }
        
        .receipt-header {
            text-align: center;
            margin-bottom: 1rem;
        }
        
        .receipt-items {
            margin: 1rem 0;
            border-top: 1px dashed #ccc;
            border-bottom: 1px dashed #ccc;
            padding: 1rem 0;
        }
        
        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .receipt-total {
            font-weight: bold;
            text-align: right;
            margin-top: 1rem;
            font-size: 1.1rem;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .new-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: var(--primary);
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
        
        /* Responsive design */
        @media (max-width: 768px) {
            .cashier-tabs {
                flex-wrap: nowrap;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .orders-grid {
                grid-template-columns: 1fr;
            }
            
            .cashier-actions {
                flex-direction: column;
            }
            
            .cashier-actions .btn {
                width: 100%;
            }
            
            .grid-cols-1-lg {
                grid-template-columns: 1fr;
            }
        }
        
        @media (min-width: 768px) {
            .grid-cols-1-lg {
                grid-template-columns: 2fr 1fr;
            }
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Interface Caissière -->
    <div class="min-h-screen">
        <div class="cashier-container">
            <div class="cashier-header">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold flex items-center gap-2">
                        <i class="fas fa-cash-register"></i>
                        Interface Caissière - Crèmerie MOVEMENTO 
                    </h1>
                    <p class="opacity-90 mt-1">Gestion des ventes en boutique et des commandes en ligne</p>
                </div>
                <div class="flex flex-wrap gap-4 mt-4">
                    <div class="bg-white bg-opacity-20 rounded-lg p-3">
                        <div class="text-sm opacity-80">Caisse</div>
                        <div class="font-bold text-xl">CA-001</div>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-lg p-3">
                        <div class="text-sm opacity-80">Caissière</div>
                        <div class="font-bold"><?php echo isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Marie Dubois'; ?></div>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-lg p-3">
                        <div class="text-sm opacity-80">Date</div>
                        <div class="font-bold"><?php echo date('d/m/Y'); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="cashier-tabs">
                <div class="cashier-tab active" data-tab="vente">
                    <i class="fas fa-store mr-2"></i>
                    Vente en boutique
                </div>
                <div class="cashier-tab" data-tab="commandes">
                    <i class="fas fa-laptop mr-2"></i>
                    Commandes en ligne
                    <span class="new-badge">3</span>
                </div>
                <div class="cashier-tab" data-tab="historique">
                    <i class="fas fa-history mr-2"></i>
                    Historique des ventes
                </div>
            </div>
            
            <!-- Section Vente en Boutique -->
            <div class="cashier-content active" id="vente-content">
                <div class="grid grid-cols-1-lg gap-6">
                    <div>
                        <div class="bg-white rounded-xl shadow p-4 md:p-6">
                            <h3 class="text-xl font-bold mb-4 flex items-center gap-2">
                                <i class="fas fa-ice-cream text-primary"></i>
                                Sélection des produits
                            </h3>
                            
                            <div class="mb-4">
                                <div class="relative">
                                    <input type="text" placeholder="Rechercher un produit..." class="w-full p-3 border border-gray-300 rounded-lg">
                                    <button class="absolute right-3 top-3 text-gray-400">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="product-grid">
                                <?php foreach ($pots as $pot): 
                                    $image_url = get_image_url($pot['image_url']);
                                ?>
                                <div class="product-card" data-product='<?= htmlspecialchars(json_encode([
                                    'id' => $pot['id_produit'],
                                    'nom' => $pot['nom'],
                                    'prix' => $pot['prix'],
                                    'type' => 'pot'
                                ]), ENT_QUOTES, 'UTF-8') ?>'>
                                    <?php if (!empty($pot['image_url'])): ?>
                                    <img src="<?= htmlspecialchars($image_url) ?>" 
                                         alt="<?= htmlspecialchars($pot['nom']) ?>" 
                                         class="w-16 h-16 mx-auto mb-2 object-cover rounded-full"
                                         onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'w-16 h-16 mx-auto mb-4 bg-primary bg-opacity-10 rounded-full flex items-center justify-center\'><i class=\'fas fa-utensils text-xl text-primary\'></i></div>'">
                                    <?php else: ?>
                                    <div class="w-16 h-16 mx-auto mb-2 bg-primary bg-opacity-10 rounded-full flex items-center justify-center">
                                        <i class="fas fa-utensils text-xl text-primary"></i>
                                    </div>
                                    <?php endif; ?>
                                    <h4 class="font-bold text-sm"><?= htmlspecialchars($pot['nom']) ?></h4>
                                    <div class="text-primary font-semibold text-sm mt-auto"><?= number_format($pot['prix'], 0, ',', ' ') ?> FCFA</div>
                                </div>
                                <?php endforeach; ?>
                                
                                <?php foreach ($accompagnements as $accompagnement): 
                                    $image_url = get_image_url($accompagnement['image_url']);
                                ?>
                                <div class="product-card" data-product='<?= htmlspecialchars(json_encode([
                                    'id' => $accompagnement['id'],
                                    'nom' => $accompagnement['nom'],
                                    'prix' => $accompagnement['prix'],
                                    'type' => 'accompagnement'
                                ]), ENT_QUOTES, 'UTF-8') ?>'>
                                    <?php if (!empty($accompagnement['image_url'])): ?>
                                    <img src="<?= htmlspecialchars($image_url) ?>" 
                                         alt="<?= htmlspecialchars($accompagnement['nom']) ?>" 
                                         class="w-16 h-16 mx-auto mb-2 object-cover rounded-full"
                                         onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'w-16 h-16 mx-auto mb-4 bg-primary bg-opacity-10 rounded-full flex items-center justify-center\'><i class=\'fas fa-cookie text-xl text-primary\'></i></div>'">
                                    <?php else: ?>
                                    <div class="w-16 h-16 mx-auto mb-2 bg-primary bg-opacity-10 rounded-full flex items-center justify-center">
                                        <i class="fas fa-cookie text-xl text-primary"></i>
                                    </div>
                                    <?php endif; ?>
                                    <h4 class="font-bold text-sm"><?= htmlspecialchars($accompagnement['nom']) ?></h4>
                                    <div class="text-primary font-semibold text-sm mt-auto"><?= number_format($accompagnement['prix'], 0, ',', ' ') ?> FCFA</div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div>
                        <div class="cashier-summary">
                            <h3 class="text-xl font-bold mb-4 flex items-center gap-2">
                                <i class="fas fa-receipt text-primary"></i>
                                Récapitulatif de la vente
                            </h3>
                            
                            <div class="space-y-3" id="sale-summary">
                                <div class="text-center text-gray-500 py-8" id="empty-sale">
                                    <i class="fas fa-shopping-basket text-4xl mb-4 text-gray-300"></i>
                                    <p>Aucun produit sélectionné</p>
                                    <p class="text-sm mt-2">Commencez par sélectionner des produits</p>
                                </div>
                            </div>
                            
                            <div class="border-t pt-4 mt-4">
                                <div class="flex justify-between font-bold text-lg">
                                    <span>Total:</span>
                                    <span id="sale-total">0 FCFA</span>
                                </div>
                            </div>
                            
                            <div class="cashier-actions">
                                <button class="btn btn-secondary flex-1" id="btn-cancel-sale">
                                    <i class="fas fa-times mr-2"></i> Annuler
                                </button>
                                <button class="btn btn-primary flex-1" id="btn-payment">
                                    <i class="fas fa-money-bill-wave mr-2"></i> Paiement
                                </button>
                            </div>
                        </div>
                        
                        <div class="cashier-summary mt-6">
                            <h3 class="text-xl font-bold mb-4 flex items-center gap-2">
                                <i class="fas fa-credit-card text-primary"></i>
                                Méthode de paiement
                            </h3>
                            <div class="grid grid-cols-2 gap-3">
                                <button class="btn btn-secondary payment-method active" data-method="cash">
                                    <i class="fas fa-money-bill-wave mr-2"></i> Espèces
                                </button>
                                <button class="btn btn-secondary payment-method" data-method="mobile">
                                    <i class="fas fa-mobile-alt mr-2"></i> Mobile
                                </button>
                                <button class="btn btn-secondary payment-method" data-method="card">
                                    <i class="fas fa-credit-card mr-2"></i> Carte
                                </button>
                                <button class="btn btn-secondary payment-method" data-method="cheque">
                                    <i class="fas fa-file-invoice mr-2"></i> Chèque
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Section Commandes en Ligne -->
            <div class="cashier-content" id="commandes-content">
                <div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <h3 class="text-xl font-bold flex items-center gap-2">
                        <i class="fas fa-laptop text-primary"></i>
                        Commandes en ligne
                    </h3>
                    <div class="flex flex-wrap gap-2">
                        <button class="btn btn-secondary">
                            <i class="fas fa-sync mr-2"></i> Actualiser
                        </button>
                        <div class="relative">
                            <select class="appearance-none bg-white border border-gray-300 rounded-lg py-2 px-4 pr-8">
                                <option>Toutes les commandes</option>
                                <option>En attente</option>
                                <option>En préparation</option>
                                <option>Prêtes</option>
                                <option>Livrées</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="orders-grid">
                    <?php foreach ($commandes as $commande): 
                        // Déterminer le statut
                        $statusClass = '';
                        $statusText = '';
                        switch ($commande['statut']) {
                            case 'pending':
                                $statusClass = 'status-pending';
                                $statusText = 'En attente';
                                break;
                            case 'preparation':
                                $statusClass = 'status-preparation';
                                $statusText = 'En préparation';
                                break;
                            case 'ready':
                                $statusClass = 'status-ready';
                                $statusText = 'Prête';
                                break;
                            case 'delivered':
                                $statusClass = 'status-delivered';
                                $statusText = 'Livrée';
                                break;
                            default:
                                $statusClass = 'status-pending';
                                $statusText = 'En attente';
                        }
                    ?>
                    <div class="order-card">
                        <div class="flex justify-between items-start">
                            <div>
                                <div class="order-status <?= $statusClass ?>"><?= $statusText ?></div>
                                <h4 class="font-bold text-lg">Commande #<?= htmlspecialchars($commande['id_commande']) ?></h4>
                                <div class="text-sm text-gray-600"><?= date('d/m/Y H:i', strtotime($commande['date_commande'])) ?></div>
                            </div>
                            <div class="text-right">
                                <div class="font-bold text-primary"><?= number_format($commande['montant_total'], 0, ',', ' ') ?> FCFA</div>
                                <div class="text-sm"><?= htmlspecialchars($commande['nom_client']) ?></div>
                                <div class="text-xs text-gray-500"><?= htmlspecialchars($commande['telephone_client']) ?></div>
                            </div>
                        </div>
                        
                        <div class="order-items">
                            <div class="order-item">
                                <span>2 Pots Glace</span>
                                <span>5 000 FCFA</span>
                            </div>
                            <div class="order-item">
                                <span>3 Cookies</span>
                                <span>1 500 FCFA</span>
                            </div>
                            <div class="order-item">
                                <span>Livraison</span>
                                <span>1 000 FCFA</span>
                            </div>
                        </div>
                        
                        <div class="order-actions">
                            <button class="btn btn-secondary btn-sm">
                                <i class="fas fa-eye mr-1"></i> Détails
                            </button>
                            <?php if ($commande['statut'] == 'pending'): ?>
                            <button class="btn btn-primary btn-sm update-status" data-status="preparation">
                                <i class="fas fa-play mr-1"></i> Commencer
                            </button>
                            <?php elseif ($commande['statut'] == 'preparation'): ?>
                            <button class="btn btn-primary btn-sm update-status" data-status="ready">
                                <i class="fas fa-check mr-1"></i> Prête
                            </button>
                            <?php elseif ($commande['statut'] == 'ready'): ?>
                            <button class="btn btn-success btn-sm update-status" data-status="delivered">
                                <i class="fas fa-truck mr-1"></i> Livrer
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Section Historique des Ventes -->
            <div class="cashier-content" id="historique-content">
                <div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <h3 class="text-xl font-bold flex items-center gap-2">
                        <i class="fas fa-history text-primary"></i>
                        Historique des ventes
                    </h3>
                    <div class="flex flex-wrap gap-2">
                        <div class="relative">
                            <input type="date" class="appearance-none bg-white border border-gray-300 rounded-lg py-2 px-4">
                        </div>
                        <button class="btn btn-secondary">
                            <i class="fas fa-print mr-2"></i> Imprimer
                        </button>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white rounded-lg overflow-hidden">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="py-3 px-4 text-left">ID</th>
                                <th class="py-3 px-4 text-left">Date</th>
                                <th class="py-3 px-4 text-left">Caissière</th>
                                <th class="py-3 px-4 text-left">Montant</th>
                                <th class="py-3 px-4 text-left">Méthode</th>
                                <th class="py-3 px-4 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ventes as $vente): ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="py-3 px-4">V-<?= htmlspecialchars($vente['id_vente']) ?></td>
                                <td class="py-3 px-4"><?= date('d/m/Y H:i', strtotime($vente['date_vente'])) ?></td>
                                <td class="py-3 px-4"><?= htmlspecialchars($vente['caissiere']) ?></td>
                                <td class="py-3 px-4 font-bold"><?= number_format($vente['montant_total'], 0, ',', ' ') ?> FCFA</td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs">
                                        <?= htmlspecialchars(ucfirst($vente['methode_paiement'])) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <button class="btn btn-secondary btn-sm view-receipt" data-id="<?= $vente['id_vente'] ?>">
                                        <i class="fas fa-receipt mr-1"></i> Reçu
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-6 flex justify-center">
                    <button class="btn btn-secondary">
                        <i class="fas fa-history mr-2"></i> Voir plus d'historique
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modale de paiement -->
    <div class="modal" id="payment-modal">
        <div class="modal-content">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold">Finalisation du paiement</h3>
                <button class="text-gray-500 hover:text-gray-700" id="close-payment-modal">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="mb-4">
                <div class="font-bold text-lg text-center mb-2">Total à payer: <span id="payment-total">0 FCFA</span></div>
                
                <div id="cash-payment" class="payment-section">
                    <div class="form-group mb-4">
                        <label class="block text-gray-700 mb-2">Montant reçu</label>
                        <input type="number" id="amount-received" class="w-full p-3 border border-gray-300 rounded-lg" placeholder="Entrez le montant">
                    </div>
                    <div class="form-group">
                        <label class="block text-gray-700 mb-2">Monnaie rendue</label>
                        <input type="text" id="change-amount" class="w-full p-3 border border-gray-300 rounded-lg bg-gray-100" readonly>
                    </div>
                </div>
                
                <div id="mobile-payment" class="payment-section hidden">
                    <div class="form-group mb-4">
                        <label class="block text-gray-700 mb-2">Opérateur</label>
                        <select class="w-full p-3 border border-gray-300 rounded-lg">
                            <option>Togocel</option>
                            <option>Moov</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="block text-gray-700 mb-2">Numéro de téléphone</label>
                        <input type="text" class="w-full p-3 border border-gray-300 rounded-lg" placeholder="Numéro du client">
                    </div>
                </div>
                
                <div id="card-payment" class="payment-section hidden">
                    <div class="form-group mb-4">
                        <label class="block text-gray-700 mb-2">Numéro de carte</label>
                        <input type="text" class="w-full p-3 border border-gray-300 rounded-lg" placeholder="1234 5678 9012 3456">
                    </div>
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div class="form-group">
                            <label class="block text-gray-700 mb-2">Date d'expiration</label>
                            <input type="text" class="w-full p-3 border border-gray-300 rounded-lg" placeholder="MM/AA">
                        </div>
                        <div class="form-group">
                            <label class="block text-gray-700 mb-2">CVV</label>
                            <input type="text" class="w-full p-3 border border-gray-300 rounded-lg" placeholder="123">
                        </div>
                    </div>
                </div>
                
                <div id="cheque-payment" class="payment-section hidden">
                    <div class="form-group mb-4">
                        <label class="block text-gray-700 mb-2">Numéro de chèque</label>
                        <input type="text" class="w-full p-3 border border-gray-300 rounded-lg" placeholder="Entrez le numéro">
                    </div>
                    <div class="form-group">
                        <label class="block text-gray-700 mb-2">Banque émettrice</label>
                        <input type="text" class="w-full p-3 border border-gray-300 rounded-lg" placeholder="Nom de la banque">
                    </div>
                </div>
            </div>
            
            <div class="flex justify-between gap-3">
                <button class="btn btn-secondary flex-1" id="btn-cancel-payment">
                    <i class="fas fa-times mr-2"></i> Annuler
                </button>
                <button class="btn btn-success flex-1" id="btn-confirm-payment">
                    <i class="fas fa-check mr-2"></i> Confirmer
                </button>
            </div>
        </div>
    </div>
    
    <!-- Modale de reçu -->
    <div class="modal" id="receipt-modal">
        <div class="modal-content">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold">Reçu de vente</h3>
                <button class="text-gray-500 hover:text-gray-700" id="close-receipt-modal">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="receipt">
                <div class="receipt-header">
                    <h3 class="font-bold text-lg">MOVEMENTO Crèmerie</h3>
                    <p class="text-sm">123 Avenue des Glaciers, Lomé</p>
                    <p class="text-sm">Tél: +228 90 12 34 56</p>
                    <p class="text-sm mt-1"><?= date('d/m/Y H:i') ?></p>
                    <p class="text-sm">Vente #V-<?= rand(1000, 9999) ?></p>
                </div>
                
                <div class="receipt-items" id="receipt-items">
                    <!-- Les éléments du reçu seront générés ici -->
                </div>
                
                <div class="receipt-total">
                    <div>Total: <span id="receipt-total">0 FCFA</span></div>
                    <div>Payé en: <span id="receipt-method">Espèces</span></div>
                    <div class="mt-2">Merci pour votre visite!</div>
                </div>
            </div>
            
            <div class="flex justify-center gap-3 mt-6">
                <button class="btn btn-secondary" id="btn-print-receipt">
                    <i class="fas fa-print mr-2"></i> Imprimer
                </button>
                <button class="btn btn-primary" id="btn-download-receipt">
                    <i class="fas fa-download mr-2"></i> Télécharger
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Gestion des onglets
            const tabs = document.querySelectorAll('.cashier-tab');
            const contents = document.querySelectorAll('.cashier-content');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    tabs.forEach(t => t.classList.remove('active'));
                    tab.classList.add('active');
                    
                    contents.forEach(content => content.classList.remove('active'));
                    
                    const tabId = tab.getAttribute('data-tab');
                    document.getElementById(`${tabId}-content`).classList.add('active');
                });
            });
            
            // Gestion des méthodes de paiement
            const paymentMethods = document.querySelectorAll('.payment-method');
            paymentMethods.forEach(method => {
                method.addEventListener('click', () => {
                    paymentMethods.forEach(m => m.classList.remove('active'));
                    method.classList.add('active');
                    
                    // Mettre à jour l'affichage dans la modale de paiement
                    const methodType = method.getAttribute('data-method');
                    document.querySelectorAll('.payment-section').forEach(section => {
                        section.classList.add('hidden');
                    });
                    document.getElementById(`${methodType}-payment`).classList.remove('hidden');
                });
            });
            
            // Simulation de panier pour la vente en boutique
            let currentSale = {
                items: [],
                paymentMethod: 'cash',
                get total() {
                    return this.items.reduce((sum, item) => sum + item.prix * item.quantity, 0);
                }
            };
            
            // Ajout de produits au panier
            const productCards = document.querySelectorAll('.product-card');
            const saleSummary = document.getElementById('sale-summary');
            const emptySale = document.getElementById('empty-sale');
            const saleTotal = document.getElementById('sale-total');
            const paymentTotal = document.getElementById('payment-total');
            
            productCards.forEach(card => {
                card.addEventListener('click', () => {
                    const product = JSON.parse(card.dataset.product);
                    
                    // Vérifier si le produit est déjà dans le panier
                    const existingItem = currentSale.items.find(item => item.id === product.id);
                    
                    if (existingItem) {
                        existingItem.quantity += 1;
                    } else {
                        currentSale.items.push({
                            ...product,
                            quantity: 1
                        });
                    }
                    
                    updateSaleSummary();
                    card.classList.add('selected');
                    setTimeout(() => card.classList.remove('selected'), 300);
                });
            });
            
            // Fonction pour mettre à jour le récapitulatif de vente
            function updateSaleSummary() {
                if (currentSale.items.length === 0) {
                    emptySale.classList.remove('hidden');
                    saleSummary.innerHTML = '';
                    saleTotal.textContent = '0 FCFA';
                    return;
                }
                
                emptySale.classList.add('hidden');
                
                let html = '';
                currentSale.items.forEach(item => {
                    html += `
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <div>
                                <div class="font-medium">${item.nom}</div>
                                <div class="text-sm text-gray-500">${formatPrice(item.prix)} × ${item.quantity}</div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="font-bold">${formatPrice(item.prix * item.quantity)}</div>
                                <div class="flex items-center">
                                    <button class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center decrease-item" data-id="${item.id}">
                                        <i class="fas fa-minus text-xs"></i>
                                    </button>
                                    <span class="mx-2">${item.quantity}</span>
                                    <button class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center increase-item" data-id="${item.id}">
                                        <i class="fas fa-plus text-xs"></i>
                                    </button>
                                </div>
                                <button class="text-red-500 remove-item" data-id="${item.id}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    `;
                });
                
                saleSummary.innerHTML = html;
                saleTotal.textContent = formatPrice(currentSale.total);
                
                // Ajout des écouteurs d'événements pour les boutons
                document.querySelectorAll('.decrease-item').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        const id = btn.dataset.id;
                        const item = currentSale.items.find(item => item.id == id);
                        if (item) {
                            if (item.quantity > 1) {
                                item.quantity -= 1;
                            } else {
                                currentSale.items = currentSale.items.filter(i => i.id != id);
                            }
                            updateSaleSummary();
                        }
                    });
                });
                
                document.querySelectorAll('.increase-item').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        const id = btn.dataset.id;
                        const item = currentSale.items.find(item => item.id == id);
                        if (item) {
                            item.quantity += 1;
                            updateSaleSummary();
                        }
                    });
                });
                
                document.querySelectorAll('.remove-item').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        const id = btn.dataset.id;
                        currentSale.items = currentSale.items.filter(item => item.id != id);
                        updateSaleSummary();
                    });
                });
            }
            
            // Formatage du prix
            function formatPrice(price) {
                return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
            }
            
            // Annulation de la vente
            document.getElementById('btn-cancel-sale').addEventListener('click', () => {
                if (currentSale.items.length > 0) {
                    if (confirm('Voulez-vous vraiment annuler cette vente ?')) {
                        currentSale.items = [];
                        updateSaleSummary();
                    }
                }
            });
            
            // Ouverture de la modale de paiement
            document.getElementById('btn-payment').addEventListener('click', () => {
                if (currentSale.items.length === 0) {
                    alert('Veuillez ajouter au moins un produit');
                    return;
                }
                
                paymentTotal.textContent = formatPrice(currentSale.total);
                document.getElementById('amount-received').value = '';
                document.getElementById('change-amount').value = '';
                
                // Afficher la méthode de paiement sélectionnée
                const activeMethod = document.querySelector('.payment-method.active');
                currentSale.paymentMethod = activeMethod.dataset.method;
                
                document.querySelectorAll('.payment-section').forEach(section => {
                    section.classList.add('hidden');
                });
                document.getElementById(`${currentSale.paymentMethod}-payment`).classList.remove('hidden');
                
                document.getElementById('payment-modal').classList.add('active');
            });
            
            // Calcul de la monnaie rendue
            document.getElementById('amount-received').addEventListener('input', function() {
                const received = parseFloat(this.value) || 0;
                const change = received - currentSale.total;
                
                if (change >= 0) {
                    document.getElementById('change-amount').value = formatPrice(change);
                } else {
                    document.getElementById('change-amount').value = 'Montant insuffisant';
                }
            });
            
            // Fermeture des modales
            document.getElementById('close-payment-modal').addEventListener('click', () => {
                document.getElementById('payment-modal').classList.remove('active');
            });
            
            document.getElementById('btn-cancel-payment').addEventListener('click', () => {
                document.getElementById('payment-modal').classList.remove('active');
            });
            
            document.getElementById('close-receipt-modal').addEventListener('click', () => {
                document.getElementById('receipt-modal').classList.remove('active');
            });
            
            // Confirmation de paiement
            document.getElementById('btn-confirm-payment').addEventListener('click', () => {
                if (currentSale.paymentMethod === 'cash') {
                    const received = parseFloat(document.getElementById('amount-received').value) || 0;
                    if (received < currentSale.total) {
                        alert('Le montant reçu est insuffisant');
                        return;
                    }
                }
                
                // Générer le reçu
                generateReceipt();
                
                // Fermer la modale de paiement et ouvrir celle du reçu
                document.getElementById('payment-modal').classList.remove('active');
                document.getElementById('receipt-modal').classList.add('active');
                
                // Réinitialiser le panier
                setTimeout(() => {
                    currentSale.items = [];
                    updateSaleSummary();
                }, 1000);
            });
            
            // Génération du reçu
            function generateReceipt() {
                let itemsHtml = '';
                currentSale.items.forEach(item => {
                    itemsHtml += `
                        <div class="receipt-item">
                            <div>${item.nom} x${item.quantity}</div>
                            <div>${formatPrice(item.prix * item.quantity)}</div>
                        </div>
                    `;
                });
                
                document.getElementById('receipt-items').innerHTML = itemsHtml;
                document.getElementById('receipt-total').textContent = formatPrice(currentSale.total);
                
                // Obtenir le nom de la méthode de paiement
                let methodName = '';
                switch(currentSale.paymentMethod) {
                    case 'cash': methodName = 'Espèces'; break;
                    case 'mobile': methodName = 'Mobile Money'; break;
                    case 'card': methodName = 'Carte Bancaire'; break;
                    case 'cheque': methodName = 'Chèque'; break;
                }
                document.getElementById('receipt-method').textContent = methodName;
            }
            
            // Impression du reçu
            document.getElementById('btn-print-receipt').addEventListener('click', () => {
                window.print();
            });
            
            // Téléchargement du reçu en PDF
            document.getElementById('btn-download-receipt').addEventListener('click', () => {
                alert('Fonction de téléchargement activée!');
                // En production, on utiliserait jsPDF pour générer un PDF
            });
            
            // Mise à jour du statut des commandes
            document.querySelectorAll('.update-status').forEach(btn => {
                btn.addEventListener('click', () => {
                    const newStatus = btn.dataset.status;
                    const orderCard = btn.closest('.order-card');
                    const statusBadge = orderCard.querySelector('.order-status');
                    
                    // Mise à jour du statut visuel
                    if (newStatus === 'preparation') {
                        statusBadge.className = 'order-status status-preparation';
                        statusBadge.textContent = 'En préparation';
                        btn.className = 'btn btn-primary btn-sm update-status';
                        btn.innerHTML = '<i class="fas fa-check mr-1"></i> Prête';
                        btn.dataset.status = 'ready';
                    } else if (newStatus === 'ready') {
                        statusBadge.className = 'order-status status-ready';
                        statusBadge.textContent = 'Prête';
                        btn.className = 'btn btn-success btn-sm update-status';
                        btn.innerHTML = '<i class="fas fa-truck mr-1"></i> Livrer';
                        btn.dataset.status = 'delivered';
                    } else if (newStatus === 'delivered') {
                        statusBadge.className = 'order-status status-delivered';
                        statusBadge.textContent = 'Livrée';
                        btn.remove();
                    }
                    
                    // Afficher une notification
                    alert('Statut de la commande mis à jour avec succès!');
                });
            });
            
            // Affichage des reçus dans l'historique
            document.querySelectorAll('.view-receipt').forEach(btn => {
                btn.addEventListener('click', () => {
                    // Ici, on simule un reçu pour une vente historique
                    // En production, on chargerait les données réelles
                    
                    // Générer un reçu factice
                    document.getElementById('receipt-items').innerHTML = `
                        <div class="receipt-item">
                            <div>Pot Glace x1</div>
                            <div>2 400 FCFA</div>
                        </div>
                        <div class="receipt-item">
                            <div>Cookie x2</div>
                            <div>1 000 FCFA</div>
                        </div>
                    `;
                    document.getElementById('receipt-total').textContent = '3 400 FCFA';
                    document.getElementById('receipt-method').textContent = 'Carte Bancaire';
                    
                    document.getElementById('receipt-modal').classList.add('active');
                });
            });
        });
    </script>
    <?php  require_once './includes/footer.php';
?>
</body>
</html>