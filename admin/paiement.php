<?php
require_once 'includes/db.php';

class PaymentProcessor {
    private $conn;
    
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    public function processPayment($commande_id, $montant, $methode, $details) {
        try {
            // Enregistrer la transaction
            $stmt = $this->conn->prepare("INSERT INTO transactions (commande_id, montant, methode, details, statut) 
                                         VALUES (:commande_id, :montant, :methode, :details, 'en_attente')");
            $stmt->bindParam(':commande_id', $commande_id);
            $stmt->bindParam(':montant', $montant);
            $stmt->bindParam(':methode', $methode);
            $stmt->bindParam(':details', json_encode($details));
            $stmt->execute();
            
            $transaction_id = $this->conn->lastInsertId();
            
            // Traitement selon la méthode de paiement
            if ($methode === 'mobile_money') {
                return $this->processMobileMoney($transaction_id, $details);
            } elseif ($methode === 'carte') {
                return $this->processCard($transaction_id, $details);
            } elseif ($methode === 'especes') {
                return $this->processCash($transaction_id);
            }
            
        } catch (Exception $e) {
            error_log("Erreur traitement paiement: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors du traitement du paiement'];
        }
    }
    
    private function processMobileMoney($transaction_id, $details) {
        // Intégration avec l'API de paiement mobile (ex: Flooz, T-Money)
        // Code d'intégration à implémenter selon l'API choisie
        
        // Simulation de succès pour le développement
        $this->updateTransactionStatus($transaction_id, 'success');
        return ['success' => true, 'message' => 'Paiement mobile effectué avec succès'];
    }
    
    private function processCard($transaction_id, $details) {
        // Intégration avec une passerelle de paiement par carte
        // Code d'intégration à implémenter
        
        // Simulation de succès pour le développement
        $this->updateTransactionStatus($transaction_id, 'success');
        return ['success' => true, 'message' => 'Paiement par carte effectué avec succès'];
    }
    
    private function processCash($transaction_id) {
        // Pour les paiements en espèces, marquer simplement comme succès
        $this->updateTransactionStatus($transaction_id, 'success');
        return ['success' => true, 'message' => 'Paiement en espèces enregistré'];
    }
    
    private function updateTransactionStatus($transaction_id, $status) {
        $stmt = $this->conn->prepare("UPDATE transactions SET statut = :statut WHERE id = :id");
        $stmt->bindParam(':statut', $status);
        $stmt->bindParam(':id', $transaction_id);
        $stmt->execute();
        
        // Si le paiement est réussi, mettre à jour le statut de la commande
        if ($status === 'success') {
            $stmt = $this->conn->prepare("UPDATE commandes SET statut = 'payee' WHERE id = 
                                         (SELECT commande_id FROM transactions WHERE id = :id)");
            $stmt->bindParam(':id', $transaction_id);
            $stmt->execute();
        }
    }
}

// Traitement des requêtes de paiement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $processor = new PaymentProcessor();
    $result = $processor->processPayment(
        $input['commande_id'],
        $input['montant'],
        $input['methode'],
        $input['details']
    );
    
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}
?>