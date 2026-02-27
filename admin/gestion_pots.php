<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/header.php';

// Vérifier si l'utilisateur est connecté et est administrateur

// Récupérer la liste des pots depuis la table "pots"
$pots = $pdo->query("SELECT * FROM pots ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Traitement du formulaire d'ajout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_pot'])) {
    $nom = $_POST['nom'];
    $description = $_POST['description'];
    $prix = $_POST['prix'];
    
    // Validation des données
    $errors = [];
    if (empty($nom)) $errors[] = "Le nom est obligatoire";
    if (!is_numeric($prix) || $prix <= 0) $errors[] = "Le prix doit être un nombre positif";
    
    if (empty($errors)) {
        try {
            // Insérer dans la table "pots"
            $stmt = $pdo->prepare("INSERT INTO pots (nom, description, prix) VALUES (?, ?, ?)");
            $stmt->execute([$nom, $description, $prix]);
            $_SESSION['success'] = "Pot ajouté avec succès!";
            header('Location: gestion_pots.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = "Erreur lors de l'ajout: " . $e->getMessage();
        }
    }
}

// Traitement de la suppression
if (isset($_GET['supprimer'])) {
    $id = $_GET['supprimer'];
    try {
        $stmt = $pdo->prepare("DELETE FROM pots WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Pot supprimé avec succès!";
        header('Location: gestion_pots.php');
        exit;
    } catch (PDOException $e) {
        $errors[] = "Erreur lors de la suppression: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Pots - MOVEMENTO Crèmerie</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Header Admin (identique à celui du dashboard) -->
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
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Gestion des Pots</h1>
                <p class="text-gray-600">Ajouter, modifier ou supprimer des pots</p>
            </div>
            <button id="toggleForm" class="bg-primary text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fas fa-plus"></i> Nouveau Pot
            </button>
        </div>

        <!-- Messages d'alerte -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6">
                <p><?= $_SESSION['success']; unset($_SESSION['success']); ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6">
                <?php foreach ($errors as $error): ?>
                    <p><?= $error ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Formulaire d'ajout -->
        <div id="formContainer" class="bg-white p-6 rounded-xl shadow mb-8 <?php echo empty($errors) ? 'hidden' : ''; ?>">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Ajouter un nouveau pot</h2>
            <form method="POST" action="">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="nom" class="block text-sm font-medium text-gray-700 mb-1">Nom du pot</label>
                        <input type="text" id="nom" name="nom" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    <div>
                        <label for="prix" class="block text-sm font-medium text-gray-700 mb-1">Prix (CFA)</label>
                        <input type="number" id="prix" name="prix" step="0.01" min="0" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    <div class="md:col-span-2">
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea id="description" name="description" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"></textarea>
                    </div>
                </div>
                <div class="mt-6 flex gap-4">
                    <button type="submit" name="ajouter_pot" class="bg-primary text-white px-6 py-2 rounded-lg flex items-center gap-2">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                    <button type="button" id="cancelForm" class="bg-gray-200 text-gray-800 px-6 py-2 rounded-lg">
                        Annuler
                    </button>
                </div>
            </form>
        </div>

        <!-- Tableau des pots -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Liste des pots</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="py-3 px-4 text-left">ID</th>
                                <th class="py-3 px-4 text-left">Nom</th>
                                <th class="py-3 px-4 text-left">Description</th>
                                <th class="py-3 px-4 text-left">Prix</th>
                                <th class="py-3 px-4 text-left">Image</th>
                                <th class="py-3 px-4 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pots)): ?>
                                <tr>
                                    <td colspan="6" class="py-4 px-4 text-center text-gray-500">Aucun pot enregistré</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pots as $pot): ?>
                                <tr class="border-b">
                                    <td class="py-3 px-4 font-medium"><?= htmlspecialchars($pot['id']) ?></td>
                                    <td class="py-3 px-4 font-medium"><?= htmlspecialchars($pot['nom']) ?></td>
                                    <td class="py-3 px-4"><?= htmlspecialchars($pot['description']) ?></td>
                                    <td class="py-3 px-4"><?= number_format($pot['prix'], 0, ',', ' ') ?> CFA</td>
                                    <td class="py-3 px-4">
                                        <?php if (!empty($pot['image_url'])): ?>
                                            <img src="<?= htmlspecialchars($pot['image_url']) ?>" alt="<?= htmlspecialchars($pot['nom']) ?>" class="w-16 h-16 object-cover rounded">
                                        <?php else: ?>
                                            <span class="text-gray-400">Aucune image</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4 flex gap-2">
                                        <a href="modifier_pot.php?id=<?= $pot['id'] ?>" class="text-blue-600 hover:text-blue-800">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="gestion_pots.php?supprimer=<?= $pot['id'] ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce pot?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <!-- Footer Admin -->
    <?php require_once "../includes/footer.php" ?>

    <script>
        
        document.getElementById('toggleForm').addEventListener('click', function() {
            document.getElementById('formContainer').classList.toggle('hidden');
        });

        document.getElementById('cancelForm').addEventListener('click', function() {
            document.getElementById('formContainer').classList.add('hidden');
            
            document.querySelector('form').reset();
        });
    </script>
</body>
</html>