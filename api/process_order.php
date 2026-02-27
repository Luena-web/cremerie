<?php
header('Content-Type: application/json');
session_start();

require_once '../includes/db.php';

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        throw new Exception('Invalid data received');
    }
    
    $pdo->beginTransaction();
    
    // Insert order
    $stmt = $pdo->prepare("INSERT INTO commandes (client_nom, client_tel, adresse_livraison, montant_total, statut) VALUES (?, ?, ?, ?, 'pending')");
    $stmt->execute([
        $data['customerName'],
        $data['customerPhone'],
        $data['deliveryAddress'],
        $data['total']
    ]);
    
    $orderId = $pdo->lastInsertId();
    
    // Insert order items
    $stmt = $pdo->prepare("INSERT INTO commande_items (id_commande, id_produit, quantite, saveurs) VALUES (?, ?, ?, ?)");
    
    foreach ($data['items'] as $item) {
        $stmt->execute([
            $orderId,
            $item['product']['id'],
            $item['quantity'],
            json_encode($item['flavors'])
        ]);
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'orderId' => $orderId
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}