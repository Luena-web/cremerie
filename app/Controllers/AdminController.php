<?php
require_once 'app/Controllers/BaseController.php';
require_once 'app/Models/Commande.php';
require_once 'app/Models/Produit.php';

class AdminController extends BaseController {
    
    public function __construct() {
        // Vérifier si l'utilisateur est admin
        session_start();
        if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
            $this->redirect('/login');
        }
    }
    
    public function dashboard() {
        $commandeModel = new Commande();
        $produitModel = new Produit();
        
        $stats = [
            'total_commandes' => $commandeModel->count(),
            'total_produits' => $produitModel->count(),
            'commandes_recentes' => $commandeModel->getRecent(5)
        ];
        
        $this->render('admin/dashboard', [
            'title' => 'Dashboard Admin',
            'stats' => $stats
        ]);
    }
}
?>
