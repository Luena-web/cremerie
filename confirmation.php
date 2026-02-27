<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'models/OrderModel.php';

if (!isset($_GET['commande'])) {
    header('Location: index.php');
    exit;
}

$orderModel = new OrderModel();
$order = $orderModel->getOrder($_GET['commande']);

if (!$order) {
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white rounded-xl shadow-lg p-8 max-w-2xl mx-auto">
            <div class="text-center mb-8">
                <i class="fas fa-check-circle text-5xl text-green-500 mb-4"></i>
                <h1 class="text-3xl font-bold mb-2">Commande Confirmée !</h1>
                <p class="text-gray-600">Référence : <?= htmlspecialchars($order['reference']) ?></p>
            </div>
            
            <div class="border-t border-b py-4 my-4">
                <p class="font-medium">Détails de la commande :</p>
                <p>Montant total : <?= number_format($order['montant_total'], 0, ',', ' ') ?> CFA</p>
                <p>Date : <?= date('d/m/Y H:i', strtotime($order['date_commande'])) ?></p>
            </div>

            <div class="text-center mt-8">
                <a href="index.php" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-primaryDark">
                    Retour à l'accueil
                </a>
            </div>
        </div>
    </div>
</body>
</html>