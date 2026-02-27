<?php
require_once 'app/Controllers/BaseController.php';
require_once 'app/Models/Produit.php';

class HomeController extends BaseController {
    
    public function index() {
        $produitModel = new Produit();
        $produits = $produitModel->getAll();
        
        $this->render('home/index', [
            'title' => 'Accueil - Crémerie',
            'produits' => $produits
        ]);
    }
    
    public function about() {
        $this->render('home/about', [
            'title' => 'À propos - Crémerie'
        ]);
    }
}
?>
