<?php
class ExtrasModel {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function getAllExtras() {
        $stmt = $this->db->query("
            SELECT * FROM produits 
            WHERE categorie IN ('chips', 'cake', 'ahayoe', 'toppings')
            AND disponible = 1
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateStock($extraId, $quantity) {
        $stmt = $this->db->prepare("
            UPDATE stock 
            SET quantite = quantite - :quantity 
            WHERE id_produit = :id AND quantite >= :quantity
        ");
        return $stmt->execute([
            ':quantity' => $quantity,
            ':id' => $extraId
        ]);
    }
}