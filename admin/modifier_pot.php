<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/header.php';

// Vérifier si id est présent
if (!isset($_GET['id'])) {
    header("Location: gestion_pots.php");
    exit();
}

$id = $_GET['id'];

// Récupérer le pot à modifier
$stmt = $pdo->prepare("SELECT * FROM produits WHERE id_produit = ?");
$stmt->execute([$id]);
$pot = $stmt->fetch(PDO::FETCH_ASSOC);

// Si le pot n'existe pas
if (!$pot) {
    $_SESSION['error'] = "Pot introuvable.";
    header("Location: gestion_pots.php");
    exit();
}

$errors = [];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nom = $_POST['nom'];
    $prix = $_POST['prix'];
    $description = $_POST['description'];
    

    // Validation
    if (empty($nom)) $errors[] = "Le nom est obligatoire.";
    if (!is_numeric($prix) || $prix <= 0) $errors[] = "Le prix doit être un nombre positif.";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE produits 
                SET nom = ?, description = ?, prix = ?
                WHERE id_produit = ?
            ");
            $stmt->execute([$nom, $description, $prix, $id]);

            $_SESSION['success'] = "Pot modifié avec succès !";
            header("Location: gestion_pots.php");
            exit();

        } catch (PDOException $e) {
            $errors[] = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier un Pot - Movemento</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css">
</head>
<body class="bg-gray-100">

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-6">Modifier le Pot</h1>

    <!-- Afficher les erreurs -->
    <?php if (!empty($errors)): ?>
        <div class="bg-red-100 border-l-4 border-red-500 p-4 mb-6">
            <?php foreach ($errors as $error): ?>
                <p><?= $error ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="bg-white p-6 rounded-xl shadow-md">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            <div>
                <label class="block text-sm font-medium mb-1">Nom du Pot</label>
                <input type="text" name="nom" value="<?= htmlspecialchars($pot['nom']) ?>" 
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg" required>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Prix (CFA)</label>
                <input type="number" name="prix" step="0.01" min="0" 
                       value="<?= $pot['prix'] ?>" 
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg" required>
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium mb-1">Description</label>
                <textarea name="description" rows="3"
                          class="w-full px-4 py-2 border border-gray-300 rounded-lg"><?= htmlspecialchars($pot['description']) ?></textarea>
            </div>

           

        </div>

        <div class="mt-6 flex gap-4">
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg">
                Enregistrer les modifications
            </button>
            <a href="gestion_pots.php" class="bg-gray-300 px-6 py-2 rounded-lg">
                Annuler
            </a>
        </div>
    </form>

</div>

</body>
</html>
