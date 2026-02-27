<?php
// callback-flooz.php
require_once './includes/db.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if ($data['status'] === 'success') {
    // Mettre à jour la commande dans la base de données
    $transactionId = $data['transaction_id'];
    $commandeRef = $data['merchant_reference'];
    
    // Extraire l'ID de commande from merchant_reference (ex: CMD_123)
    $commandeId = str_replace('CMD_', '', $commandeRef);
    
    $stmt = $pdo->prepare("UPDATE commandes SET statut_paiement = 'payé', transaction_id = ? WHERE id_commande = ?");
    $stmt->execute([$transactionId, $commandeId]);
    
    // Envoyer un email de confirmation
    // ...
    
    http_response_code(200);
    echo json_encode(['status' => 'success']);
} else {
    // Paiement échoué
    $stmt = $pdo->prepare("UPDATE commandes SET statut_paiement = 'échoué' WHERE id_commande = ?");
    $stmt->execute([$commandeId]);
    
    http_response_code(400);
    echo json_encode(['status' => 'error']);
}