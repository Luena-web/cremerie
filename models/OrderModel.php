<?php
class OrderModel {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function createOrder($customerInfo, $items, $total) {
        try {
            $this->db->beginTransaction();

            // Création de la commande
            $stmt = $this->db->prepare("
                INSERT INTO commandes (
                    reference, nom_client, email, telephone, adresse, 
                    montant_total, date_commande, statut
                ) VALUES (
                    :reference, :nom, :email, :telephone, :adresse, 
                    :total, NOW(), 'en_attente'
                )
            ");

            $reference = $this->generateReference();
            $stmt->execute([
                ':reference' => $reference,
                ':nom' => $customerInfo['nom'],
                ':email' => $customerInfo['email'],
                ':telephone' => $customerInfo['telephone'],
                ':adresse' => $customerInfo['adresse'],
                ':total' => $total
            ]);

            $orderId = $this->db->lastInsertId();

            // Ajout des articles
            foreach ($items as $item) {
                if ($item['type'] === 'pot') {
                    $this->addPotToOrder($orderId, $item);
                } else {
                    $this->addExtraToOrder($orderId, $item);
                }
            }

            $this->db->commit();
            return ['success' => true, 'orderId' => $orderId, 'reference' => $reference];

        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private function addPotToOrder($orderId, $pot) {
        $stmt = $this->db->prepare("
            INSERT INTO commande_pots (
                id_commande, taille_pot, prix_pot
            ) VALUES (
                :orderId, :taille, :prix
            )
        ");

        $stmt->execute([
            ':orderId' => $orderId,
            ':taille' => $pot['size'],
            ':prix' => $pot['price']
        ]);

        $potId = $this->db->lastInsertId();

        // Ajout des saveurs du pot
        foreach ($pot['saveurs'] as $saveur) {
            $this->addFlavorToPot($potId, $saveur);
        }
    }

    private function addFlavorToPot($potId, $saveurNom) {
        $stmt = $this->db->prepare("
            INSERT INTO pot_saveurs (
                id_pot, id_saveur
            ) VALUES (
                :potId, (SELECT id_saveur FROM saveurs WHERE nom = :saveurNom)
            )
        ");

        $stmt->execute([
            ':potId' => $potId,
            ':saveurNom' => $saveurNom
        ]);
    }

    private function addExtraToOrder($orderId, $extra) {
        $stmt = $this->db->prepare("
            INSERT INTO commande_extras (
                id_commande, id_produit, prix_unitaire, quantite
            ) VALUES (
                :orderId, :productId, :price, 1
            )
        ");

        $stmt->execute([
            ':orderId' => $orderId,
            ':productId' => $extra['id'],
            ':price' => $extra['price']
        ]);
    }

    private function generateReference() {
        return 'CMD-' . date('Ymd') . '-' . substr(uniqid(), -5);
    }

    public function getOrder($orderId) {
        $stmt = $this->db->prepare("
            SELECT * FROM commandes 
            WHERE id_commande = :id
        ");
        $stmt->execute([':id' => $orderId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateOrderStatus($orderId, $status) {
        $stmt = $this->db->prepare("
            UPDATE commandes 
            SET statut = :status 
            WHERE id_commande = :id
        ");
        return $stmt->execute([
            ':id' => $orderId,
            ':status' => $status
        ]);
    }
}