<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'ID de commande manquant']);
    exit();
}

$commande_id = $_GET['id'];

try {
    // Récupérer les détails de la commande
    $stmt = $pdo->prepare("
        SELECT c.*, cl.nom as nom_client, cl.telephone, cl.email, l.nom as nom_livreur
        FROM commandes c 
        JOIN clients cl ON c.id_client = cl.id_client 
        LEFT JOIN livreurs l ON c.id_livreur = l.id_livreur
        WHERE c.id_commande = ?
    ");
    $stmt->execute([$commande_id]);
    $commande = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les articles de la commande
    $stmt = $pdo->prepare("
        SELECT a.nom, a.prix, dc.quantite 
        FROM details_commande dc 
        JOIN articles a ON dc.id_article = a.id_article 
        WHERE dc.id_commande = ?
    ");
    $stmt->execute([$commande_id]);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'commande' => $commande,
        'client' => [
            'nom' => $commande['nom_client'],
            'telephone' => $commande['telephone'],
            'email' => $commande['email']
        ],
        'articles' => $articles
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Erreur de base de données: ' . $e->getMessage()]);
}