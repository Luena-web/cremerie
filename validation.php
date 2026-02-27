<?php
session_start();
require_once './includes/db.php';
require_once './includes/functions.php';




try {
    $checkTable = $pdo->query("SELECT 1 FROM lignes_commande LIMIT 1");
} catch (Exception $e) {
    
    $createTableSQL = "
        CREATE TABLE lignes_commande (
            id INT PRIMARY KEY AUTO_INCREMENT,
            commande_id INT NOT NULL,
            produit_id INT,
            nom_produit VARCHAR(255) NOT NULL,
            quantite INT NOT NULL DEFAULT 1,
            prix_unitaire DECIMAL(10, 2) NOT NULL,
            saveurs TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (commande_id) REFERENCES commande(id_commande) ON DELETE CASCADE
        )
    ";
    
    try {
        $pdo->exec($createTableSQL);
        error_log("Table lignes_commande créée avec succès");
    } catch (Exception $createException) {
        error_log("Erreur lors de la création de la table: " . $createException->getMessage());
        die("Erreur de configuration de la base de données. Veuillez contacter l'administrateur.");
    }
}

try {
    $checkColumns = $pdo->query("SHOW COLUMNS FROM commandes LIKE 'operateur_paiement'");
    if ($checkColumns->rowCount() == 0) {
      
        $alterTableSQL = "
            ALTER TABLE commandes 
            ADD operateur_paiement VARCHAR(50) NULL AFTER mode_paiement,
            ADD numero_paiement VARCHAR(50) NULL AFTER operateur_paiement,
            ADD transaction_id VARCHAR(100) NULL AFTER numero_paiement
        ";
        $pdo->exec($alterTableSQL);
        error_log("Colonnes de paiement mobile ajoutées à la table commandes");
    }
} catch (Exception $e) {
    error_log("Erreur vérification colonnes: " . $e->getMessage());
}


if (!isset($_SESSION['panier']) || count($_SESSION['panier']['items']) === 0) {
    header("Location: commander.php");
    exit();
}


function formatPrice($price) {
    return number_format($price, 0, ',', ' ') . ' FCFA';
}


$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $ville = trim($_POST['ville'] ?? '');
    $paiement_method = $_POST['paiement_method'] ?? '';
    
   
    if (empty($nom)) $errors[] = "Le nom est obligatoire";
    if (empty($prenom)) $errors[] = "Le prénom est obligatoire";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "L'email est invalide";
    if (empty($telephone)) $errors[] = "Le téléphone est obligatoire";
    if (empty($adresse)) $errors[] = "L'adresse est obligatoire";
    if (empty($ville)) $errors[] = "La ville est obligatoire";
    if (empty($paiement_method)) $errors[] = "Veuillez sélectionner un mode de paiement";
    
    
    $operateur_paiement = null;
    $numero_paiement = null;
    $transaction_id = $_POST['transaction_id'] ?? null;
    
    if (in_array($paiement_method, ['flooz', 'tmoney'])) {
        if (empty($_POST['mobile_number'])) {
            $errors[] = "Le numéro de téléphone pour le paiement mobile est obligatoire";
        } elseif (!preg_match('/^(\+228|00228|228)?[9][0-9]{7}$/', $_POST['mobile_number'])) {
            $errors[] = "Le numéro de téléphone doit être un numéro togolais valide (commençant par 9)";
        } else {
            $operateur_paiement = $paiement_method;
            $numero_paiement = $_POST['mobile_number'];
            $paiement_method = 'mobile'; 
        }
    }
    
 
    if (empty($errors)) {
        try {
            
            $pdo->beginTransaction();
            
            
            $adresse_complete = $adresse . ', ' . $ville;
            $nom_complet = $prenom . ' ' . $nom;
            
           
            $stmt = $pdo->prepare("INSERT INTO commandes (nom_client, telephone_client, email_client, adresse_client, mode_paiement, operateur_paiement, numero_paiement, transaction_id, montant_total, statut, statut_paiement, frais_livraison) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'en attente', 'en attente', 0)");
            $stmt->execute([
                $nom_complet, 
                $telephone, 
                $email, 
                $adresse_complete, 
                $paiement_method,
                $operateur_paiement,
                $numero_paiement,
                $transaction_id,
                $_SESSION['panier']['total']
            ]);
            
            $commande_id = $pdo->lastInsertId();
            
            // Récupérer tous les IDs de saveurs pour optimiser les requêtes
            $all_saveur_ids = [];
            foreach ($_SESSION['panier']['items'] as $item) {
                if (!empty($item['saveurs'])) {
                    $all_saveur_ids = array_merge($all_saveur_ids, $item['saveurs']);
                }
            }
            
            // Charger toutes les saveurs en une seule requête
            $saveurs_map = [];
            if (!empty($all_saveur_ids)) {
                $in_query = implode(',', array_fill(0, count($all_saveur_ids), '?'));
                $stmt_saveur = $pdo->prepare("SELECT id_saveur, nom FROM saveurs WHERE id_saveur IN ($in_query)");
                $stmt_saveur->execute($all_saveur_ids);
                while ($saveur = $stmt_saveur->fetch()) {
                    $saveurs_map[$saveur['id_saveur']] = $saveur['nom'];
                }
            }
            
            // Insérer les articles de la commande
            $stmt = $pdo->prepare("INSERT INTO lignes_commande (commande_id, produit_id, nom_produit, quantite, prix_unitaire, saveurs) 
                                   VALUES (?, ?, ?, ?, ?, ?)");
            
            foreach ($_SESSION['panier']['items'] as $item) {
                $saveurs_text = '';
                if (!empty($item['saveurs'])) {
                    $saveur_names = [];
                    foreach ($item['saveurs'] as $saveur_id) {
                        if (isset($saveurs_map[$saveur_id])) {
                            $saveur_names[] = $saveurs_map[$saveur_id];
                        }
                    }
                    $saveurs_text = implode(', ', $saveur_names);
                }
                
                $stmt->execute([
                    $commande_id, 
                    $item['produit_id'] ?? null, 
                    $item['nom'], 
                    $item['quantite'], 
                    $item['prix'],
                    $saveurs_text
                ]);
            }
            
            // Valider la transaction
            $pdo->commit();
            
            // Envoyer un email de confirmation (à implémenter)
            // ...
            
            // Vider le panier et afficher le message de succès
            $success = true;
            $_SESSION['commande_id'] = $commande_id;
            unset($_SESSION['panier']);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Une erreur s'est produite lors de l'enregistrement de votre commande. Veuillez réessayer.";
            // Pour le débogage, afficher l'erreur SQL (à retirer en production)
            $errors[] = "Détails: " . $e->getMessage();
            error_log("Erreur commande: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validation de commande - MOVEMENTO Crèmerie</title>
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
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
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light);
            color: var(--dark);
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Playfair Display', serif;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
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
        
        .card {
            background: white;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .card:hover {
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-5px);
        }
        
        .header {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
            color: #1a202c;
        }
      
        .form-input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            transition: border-color 0.3s;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.1);
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .border-red-500 {
            border-color: #f56565;
        }
        
        .hidden {
            display: none;
        }
    </style>
</head>

<body class="bg-gray-50">
    <!-- Header -->
    <header class="header">
        <div class="container mx-auto px-4 py-3 flex justify-between items-center">
            <a href="./index.php" class="flex items-center gap-2 text-xl font-bold text-primary">
                <img src="./assets/img/logo2.jpg" alt="Logo Movemento" class="h-16 w-16 object-contain">
                <span class="hidden sm:inline">MOVEMENTO</span>
            </a>
            
            <nav class="hidden md:flex space-x-6">
                <a href="./index.php" class="text-dark hover:text-primary font-medium">Accueil</a>
                <a href="./about.php" class="text-dark hover:text-primary font-medium">À propos</a>
                <a href="./produit.php" class="text-dark hover:text-primary font-medium">Nos produits</a>
                <a href="./saveurs.php" class="text-dark hover:text-primary font-medium">Saveurs</a>
                <a href="./commander.php" class="text-dark hover:text-primary font-medium">Commander</a>
                <a href="./index.php#contact" class="text-dark hover:text-primary font-medium">Contact</a>
            </nav>
            
            <div class="flex items-center gap-4">
                <a href="./commander.php#panier" class="btn btn-primary relative">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="hidden lg:inline">Panier</span>
                    <?php if (isset($_SESSION['panier']) && count($_SESSION['panier']['items']) > 0): ?>
                    <span class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs">
                        <?php echo count($_SESSION['panier']['items']); ?>
                    </span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </header>

    <main class="container mx-auto px-4 py-8">
        <?php if ($success): ?>
            <!-- Message de succès -->
            <div class="max-w-2xl mx-auto text-center">
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-check-circle mr-2"></i>
                    Votre commande a été passée avec succès! Numéro de commande: #<?php echo $_SESSION['commande_id']; ?>
                </div>
                
                <h1 class="text-3xl font-bold mb-4">Merci pour votre commande!</h1>
                <p class="text-gray-600 mb-6">Nous avons envoyé un email de confirmation à l'adresse fournie. Vous recevrez un appel pour confirmer votre commande.</p>
                
                <div class="flex justify-center gap-4">
                    <a href="./index.php" class="btn btn-primary">
                        <i class="fas fa-home"></i> Retour à l'accueil
                    </a>
                    <a href="./produit.php" class="btn btn-outline">
                        <i class="fas fa-ice-cream"></i> Voir nos produits
                    </a>
                </div>
            </div>
        <?php else: ?>
            <h1 class="text-3xl md:text-4xl font-bold text-center mb-8">Finaliser votre commande</h1>
            
            <!-- Messages d'erreur -->
            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Récapitulatif de la commande -->
                <div class="card p-6">
                    <h2 class="text-2xl font-bold mb-6">Récapitulatif de la commande</h2>
                    
                    <div class="space-y-4 mb-6">
                        <?php 
                        // Précharger toutes les saveurs pour optimisation
                        $all_saveur_ids = [];
                        foreach ($_SESSION['panier']['items'] as $item) {
                            if (!empty($item['saveurs'])) {
                                $all_saveur_ids = array_merge($all_saveur_ids, $item['saveurs']);
                            }
                        }
                        
                        $saveurs_map = [];
                        if (!empty($all_saveur_ids)) {
                            $in_query = implode(',', array_fill(0, count($all_saveur_ids), '?'));
                            $stmt_saveur = $pdo->prepare("SELECT id_saveur, nom FROM saveurs WHERE id_saveur IN ($in_query)");
                            $stmt_saveur->execute($all_saveur_ids);
                            while ($saveur = $stmt_saveur->fetch()) {
                                $saveurs_map[$saveur['id_saveur']] = $saveur['nom'];
                            }
                        }
                        
                        foreach ($_SESSION['panier']['items'] as $item): 
                            $saveur_names = [];
                            if (!empty($item['saveurs'])) {
                                foreach ($item['saveurs'] as $saveur_id) {
                                    if (isset($saveurs_map[$saveur_id])) {
                                        $saveur_names[] = $saveurs_map[$saveur_id];
                                    }
                                }
                            }
                        ?>
                        <div class="flex justify-between items-center border-b pb-4">
                            <div>
                                <h3 class="font-bold"><?php echo htmlspecialchars($item['nom']); ?></h3>
                                <p class="text-sm text-gray-600">
                                    <?php 
                                    if (!empty($saveur_names)) {
                                        echo "Saveurs: " . implode(", ", $saveur_names);
                                    } elseif (isset($item['type']) && $item['type'] === 'accompagnement') {
                                        echo "Accompagnement";
                                    }
                                    ?>
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold"><?php echo formatPrice($item['prix'] * $item['quantite']); ?></p>
                                <p class="text-sm text-gray-600">x<?php echo $item['quantite']; ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="border-t border-gray-200 pt-4">
                        <div class="flex justify-between items-center mb-2">
                            <span class="font-bold">Sous-total:</span>
                            <span class="font-bold"><?php echo formatPrice($_SESSION['panier']['total']); ?></span>
                        </div>
                        <div class="flex justify-between items-center mb-2">
                            <span>Livraison:</span>
                            <span>Gratuite</span>
                        </div>
                        <div class="flex justify-between items-center text-xl font-bold mt-4 pt-4 border-t border-gray-200">
                            <span>Total:</span>
                            <span class="text-primary"><?php echo formatPrice($_SESSION['panier']['total']); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Formulaire de livraison et paiement -->
                <div class="card p-6">
                    <h2 class="text-2xl font-bold mb-6">Informations de livraison</h2>
                    
                    <form method="POST" id="validation-form">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div class="form-group">
                                <label class="form-label" for="nom">Nom *</label>
                                <input type="text" id="nom" name="nom" class="form-input" required 
                                       value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="prenom">Prénom *</label>
                                <input type="text" id="prenom" name="prenom" class="form-input" required 
                                       value="<?php echo htmlspecialchars($_POST['prenom'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div class="form-group">
                                <label class="form-label" for="email">Email *</label>
                                <input type="email" id="email" name="email" class="form-input" required 
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="telephone">Téléphone *</label>
                                <input type="tel" id="telephone" name="telephone" class="form-input" required 
                                       value="<?php echo htmlspecialchars($_POST['telephone'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group mb-4">
                            <label class="form-label" for="adresse">Adresse *</label>
                            <input type="text" id="adresse" name="adresse" class="form-input" required 
                                   value="<?php echo htmlspecialchars($_POST['adresse'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group mb-6">
                            <label class="form-label" for="ville">Ville *</label>
                            <input type="text" id="ville" name="ville" class="form-input" required 
                                   value="<?php echo htmlspecialchars($_POST['ville'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group mb-6">
                            <h3 class="text-xl font-bold mb-4">Méthode de paiement *</h3>
                            <div class="space-y-2">
                                <div class="flex items-center">
                                    <input type="radio" id="paiement_especes" name="paiement_method" value="especes" class="mr-2" required
                                           <?php echo (isset($_POST['paiement_method']) && $_POST['paiement_method'] === 'especes') ? 'checked' : ''; ?>>
                                    <label for="paiement_especes">Paiement en espèces à la livraison</label>
                                </div>
                                <div class="flex items-center">
                                    <input type="radio" id="paiement_flooz" name="paiement_method" value="flooz" class="mr-2"
                                           <?php echo (isset($_POST['paiement_method']) && $_POST['paiement_method'] === 'flooz') ? 'checked' : ''; ?>>
                                    <label for="paiement_flooz">Paiement par Flooz (Togocom)</label>
                                </div>
                                <div class="flex items-center">
                                    <input type="radio" id="paiement_tmoney" name="paiement_method" value="tmoney" class="mr-2"
                                           <?php echo (isset($_POST['paiement_method']) && $_POST['paiement_method'] === 'tmoney') ? 'checked' : ''; ?>>
                                    <label for="paiement_tmoney">Paiement par TMoney (Moov)</label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Champs supplémentaires pour les paiements mobiles -->
                        <div id="mobile_payment_fields" class="hidden">
                            <div class="form-group mb-4">
                                <label class="form-label" for="mobile_number">Numéro de téléphone pour le paiement *</label>
                                <input type="tel" id="mobile_number" name="mobile_number" class="form-input" 
                                       value="<?php echo htmlspecialchars($_POST['mobile_number'] ?? ''); ?>"
                                       placeholder="Ex: 90123456">
                                <p class="text-sm text-gray-600 mt-1">Entrez votre numéro Flooz ou TMoney</p>
                            </div>
                            <div class="form-group mb-4">
                                <label class="form-label" for="transaction_id">ID de transaction (si déjà effectué)</label>
                                <input type="text" id="transaction_id" name="transaction_id" class="form-input" 
                                       value="<?php echo htmlspecialchars($_POST['transaction_id'] ?? ''); ?>"
                                       placeholder="Ex: TXN123456789">
                                <p class="text-sm text-gray-600 mt-1">L'ID de transaction vous est envoyé par SMS après paiement</p>
                            </div>
                            
                            <!-- Instructions de paiement -->
                            <div id="payment_instructions" class="mt-4 p-4 bg-blue-50 rounded-lg">
                                <h4 class="font-bold mb-2">Instructions pour le paiement mobile:</h4>
                                <div id="flooz_instructions" class="hidden">
                                    <p>Pour payer avec Flooz:</p>
                                    <ol class="list-decimal list-inside ml-4">
                                        <li>Composez *144*5*1*[VOTRE_NUMÉRO]#</li>
                                        <li>Entrez le montant: <?php echo formatPrice($_SESSION['panier']['total']); ?></li>
                                        <li>Confirmez avec votre code secret</li>
                                        <li>Notez l'ID de transaction reçu par SMS</li>
                                    </ol>
                                    <p class="mt-2 text-sm">Numéro du marchand: [VOTRE NUMÉRO FLOOZ]</p>
                                </div>
                                <div id="tmoney_instructions" class="hidden">
                                    <p>Pour payer avec TMoney:</p>
                                    <ol class="list-decimal list-inside ml-4">
                                        <li>Composez *544#</li>
                                        <li>Sélectionnez l'option "Paiement de factures"</li>
                                        <li>Entrez le code marchand: [VOTRE CODE MARCHAND]</li>
                                        <li>Entrez le montant: <?php echo formatPrice($_SESSION['panier']['total']); ?></li>
                                        <li>Confirmez avec votre code secret</li>
                                        <li>Notez l'ID de transaction reçu par SMS</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-full">
                            <i class="fas fa-check"></i> Confirmer la commande
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mobilePaymentFields = document.getElementById('mobile_payment_fields');
            const paymentMethods = document.querySelectorAll('input[name="paiement_method"]');
            const paymentInstructions = document.getElementById('payment_instructions');
            const floozInstructions = document.getElementById('flooz_instructions');
            const tmoneyInstructions = document.getElementById('tmoney_instructions');
            
            function toggleMobileFields() {
                const selectedMethod = document.querySelector('input[name="paiement_method"]:checked');
                if (selectedMethod && (selectedMethod.value === 'flooz' || selectedMethod.value === 'tmoney')) {
                    mobilePaymentFields.classList.remove('hidden');
                    document.getElementById('mobile_number').setAttribute('required', 'required');
                    
                    // Afficher les instructions appropriées
                    paymentInstructions.classList.remove('hidden');
                    if (selectedMethod.value === 'flooz') {
                        floozInstructions.classList.remove('hidden');
                        tmoneyInstructions.classList.add('hidden');
                    } else {
                        floozInstructions.classList.add('hidden');
                        tmoneyInstructions.classList.remove('hidden');
                    }
                } else {
                    mobilePaymentFields.classList.add('hidden');
                    paymentInstructions.classList.add('hidden');
                    document.getElementById('mobile_number').removeAttribute('required');
                }
            }
            
            paymentMethods.forEach(method => {
                method.addEventListener('change', toggleMobileFields);
            });
            
            // Initialiser l'état au chargement
            toggleMobileFields();
            
            // Validation du formulaire
            const form = document.getElementById('validation-form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    let valid = true;
                    
                    // Vérifier que tous les champs requis sont remplis
                    const requiredFields = form.querySelectorAll('[required]');
                    requiredFields.forEach(field => {
                        if (!field.value.trim()) {
                            valid = false;
                            field.classList.add('border-red-500');
                        } else {
                            field.classList.remove('border-red-500');
                        }
                    });
                    
                    // Vérifier l'email
                    const emailField = document.getElementById('email');
                    if (emailField.value && !isValidEmail(emailField.value)) {
                        valid = false;
                        emailField.classList.add('border-red-500');
                    }
                    
                    // Vérifier le numéro de mobile si paiement mobile
                    const selectedMethod = document.querySelector('input[name="paiement_method"]:checked');
                    if (selectedMethod && (selectedMethod.value === 'flooz' || selectedMethod.value === 'tmoney')) {
                        const mobileField = document.getElementById('mobile_number');
                        if (mobileField.value && !isValidTogoPhone(mobileField.value)) {
                            valid = false;
                            mobileField.classList.add('border-red-500');
                        }
                    }
                    
                    // Vérifier qu'une méthode de paiement est sélectionnée
                    const paymentMethods = form.querySelectorAll('input[name="paiement_method"]');
                    let paymentSelected = false;
                    paymentMethods.forEach(method => {
                        if (method.checked) {
                            paymentSelected = true;
                        }
                    });
                    
                    if (!paymentSelected) {
                        valid = false;
                        document.querySelector('input[name="paiement_method"]').closest('.form-group').classList.add('border', 'border-red-500', 'p-2', 'rounded');
                    } else {
                        document.querySelector('input[name="paiement_method"]').closest('.form-group').classList.remove('border', 'border-red-500', 'p-2', 'rounded');
                    }
                    
                    if (!valid) {
                        e.preventDefault();
                        alert('Veuillez remplir tous les champs obligatoires correctement.');
                    }
                });
            }
            
            function isValidEmail(email) {
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }
            
            function isValidTogoPhone(phone) {
                // Accepte les formats: 9xxxxxxx, +2289xxxxxxx, 002289xxxxxxx, 2289xxxxxxx
                const re = /^(\+228|00228|228)?[9][0-9]{7}$/;
                return re.test(phone.replace(/\s/g, ''));
            }
        });
    </script>
    <?php  require "./includes/footer.php" ?>
</body>
</html>