<?php
require_once 'app/Controllers/BaseController.php';
require_once 'app/Models/Commande.php';

class CommandeController extends BaseController {
    
    public function index() {
        $commandeModel = new Commande();
        $commandes = $commandeModel->getAll();
        
        $this->render('commandes/index', [
            'title' => 'Mes Commandes',
            'commandes' => $commandes
        ]);
    }
    
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->validateCommande($_POST);
            
            if (empty($errors)) {
                $commandeModel = new Commande();
                $commandeId = $commandeModel->create($_POST);
                
                if ($commandeId) {
                    $_SESSION['success'] = 'Commande créée avec succès!';
                    $this->redirect('/commandes/checkout?id=' . $commandeId);
                } else {
                    $errors[] = 'Erreur lors de la création de la commande';
                }
            }
            
            $_SESSION['errors'] = $errors;
        }
        
        $this->render('commandes/create', [
            'title' => 'Nouvelle Commande'
        ]);
    }
    
    public function checkout() {
        $commandeId = $_GET['id'] ?? null;
        
        if (!$commandeId) {
            $this->redirect('/commandes');
        }
        
        $commandeModel = new Commande();
        $commande = $commandeModel->getById($commandeId);
        
        if (!$commande) {
            $_SESSION['error'] = 'Commande introuvable';
            $this->redirect('/commandes');
        }
        
        $this->render('commandes/checkout', [
            'title' => 'Finaliser la commande',
            'commande' => $commande
        ]);
    }
    
    private function validateCommande($data) {
        $errors = [];
        $required = ['nom', 'telephone', 'adresse'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $errors[] = "Le champ $field est obligatoire";
            }
        }
        
        return $errors;
    }
}
?>
