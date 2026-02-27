<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

require_once '../includes/db.php';
require_once '../includes/functions.php';

$pageTitle = "Admin - Movemento Crèmerie";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
  <div class="dashboard-layout">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-brand">
        <i class="fas fa-ice-cream"></i>
        <span>Movemento</span>
      </div>
      
      <ul class="sidebar-menu">
        <li class="menu-title">Menu Principal</li>
        <li class="menu-item">
          <a href="?page=dashboard" class="menu-link active">
            <i class="fas fa-home"></i>
            <span>Tableau de bord</span>
          </a>
        </li>
        <li class="menu-item">
          <a href="?page=products" class="menu-link">
            <i class="fas fa-shopping-basket"></i>
            <span>Produits</span>
          </a>
        </li>
        <li class="menu-item">
          <a href="?page=orders" class="menu-link">
            <i class="fas fa-shopping-cart"></i>
            <span>Commandes</span>
          </a>
        </li>
        <li class="menu-item">
          <a href="?page=customers" class="menu-link">
            <i class="fas fa-users"></i>
            <span>Clients</span>
          </a>
        </li>
        <li class="menu-item">
          <a href="?page=analytics" class="menu-link">
            <i class="fas fa-chart-line"></i>
            <span>Analytics</span>
          </a>
        </li>
        
        <li class="menu-title">Autres</li>
        <li class="menu-item">
          <a href="?page=settings" class="menu-link">
            <i class="fas fa-cog"></i>
            <span>Paramètres</span>
          </a>
        </li>
        <li class="menu-item">
          <a href="logout.php" class="menu-link">
            <i class="fas fa-sign-out-alt"></i>
            <span>Déconnexion</span>
          </a>
        </li>
      </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
      <!-- Topbar -->
      <header class="topbar">
        <button class="toggle-btn" id="toggle-btn">
          <i class="fas fa-bars"></i>
        </button>
        
        <div class="search-box">
          <i class="fas fa-search"></i>
          <input type="text" placeholder="Rechercher...">
        </div>
        
        <div class="user-menu">
          <div class="notifications">
            <i class="fas fa-bell"></i>
            <span class="badge">3</span>
          </div>
          
          <div class="user-profile">
            <img src="https://images.unsplash.com/photo-1494790108377-be9c29b29330?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=774&q=80" 
                 alt="User" class="user-avatar">
            <span class="user-name"><?= htmlspecialchars($_SESSION['admin']['name']) ?></span>
          </div>
        </div>
      </header>

      <!-- Dashboard Content -->
      <div class="dashboard-content">
        <h1 class="section-title">Tableau de Bord</h1>
        
        <!-- Stats Section -->
        <div class="stats-container">
          <!-- ... cartes de statistiques ... -->
        </div>
        
        <!-- Section d'ajout d'images -->
        <div class="card mt-5">
          <div class="card-header">
            <h2 class="card-title">Gestion des Images</h2>
          </div>
          <div class="card-body">
            <form id="image-upload-form" enctype="multipart/form-data">
              <div class="row">
                <div class="col-md-4 mb-3">
                  <label class="form-label">Type de produit:</label>
                  <select id="image-type" class="form-select" required>
                    <option value="format">Format de pot</option>
                    <option value="savor">Saveur</option>
                    <option value="accompagnement">Accompagnement</option>
                  </select>
                </div>
                
                <div class="col-md-4 mb-3">
                  <label class="form-label">Nom du produit:</label>
                  <input type="text" id="product-name" class="form-control" placeholder="Nom du produit" required>
                </div>
                
                <div class="col-md-4 mb-3">
                  <label class="form-label">Image:</label>
                  <input type="file" id="image-file" class="form-control" accept="image/*" required>
                </div>
              </div>
              
              <div class="mb-3">
                <label class="form-label">Aperçu de l'image:</label>
                <div class="image-preview border p-3 text-center" id="image-preview">
                  <p class="text-muted">Aucune image sélectionnée</p>
                </div>
              </div>
              
              <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-2"></i> Enregistrer l'image
              </button>
            </form>
          </div>
        </div>
        
        <!-- Products Section -->
        <div class="card mt-5">
          <div class="card-header">
            <h2 class="card-title">Produits Populaires</h2>
            <button class="btn btn-primary">
              <i class="fas fa-plus me-2"></i> Ajouter
            </button>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table">
                <!-- ... tableau des produits ... -->
              </table>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/admin.js"></script>
</body>
</html>