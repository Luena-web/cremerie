<?php
// update_stock.php
session_start();

// Vérifier si l'utilisateur est administrateur
if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

// Vérifier que la requête est bien de type POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Récupérer les données JSON de la requête
$input = json_decode(file_get_contents('php://input'), true);

// Valider les données
if (!isset($input['product_id']) || !isset($input['quantity']) || !isset($input['seuil'])) {
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit;
}

$product_id = intval($input['product_id']);
$quantity = intval($input['quantity']);
$seuil = intval($input['seuil']);

// Inclure la connexion à la base de données
require_once '../includes/db.php';

try {
    // Vérifier si le produit existe déjà dans la table stock
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM stock WHERE id_produit = ?");
    $stmt->execute([$product_id]);
    $exists = $stmt->fetchColumn();
    
    if ($exists) {
        // Mettre à jour le stock existant
        $stmt = $pdo->prepare("UPDATE stock SET quantite = ?, seuil_alerte = ? WHERE id_produit = ?");
        $stmt->execute([$quantity, $seuil, $product_id]);
    } else {
        // Insérer un nouveau stock
        $stmt = $pdo->prepare("INSERT INTO stock (id_produit, quantite, seuil_alerte) VALUES (?, ?, ?)");
        $stmt->execute([$product_id, $quantity, $seuil]);
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Stock mis à jour avec succès']);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données: ' . $e->getMessage()]);
}
?>