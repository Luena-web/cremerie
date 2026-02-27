<?php
// Script pour créer un utilisateur administrateur
require_once '../includes/db.php'; // Ajustez le chemin selon votre structure

try {
    // Données de l'administrateur
    $nom = "Admin";
    $prenom = "S";
    $email = "admin1@movemento.com";
    $mot_de_passe_clair = "Admin1234"; // Changez ce mot de passe
    $telephone = "96444090";
    $role = "admin";
    
    // Hachage du mot de passe
    $mot_de_passe_hache = password_hash($mot_de_passe_clair, PASSWORD_DEFAULT);
    
    // Vérifier si l'email existe déjà
    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ?");
    $stmt_check->execute([$email]);
    
    if ($stmt_check->fetchColumn() > 0) {
        echo "❌ Un utilisateur avec cet email existe déjà !\n";
        exit;
    }
    
    // Préparer la requête d'insertion
    $sql = "INSERT INTO utilisateurs (
        nom, 
        prenom, 
        email, 
        mot_de_passe, 
        telephone, 
        role, 
        date_creation, 
        actif, 
        tentatives_connexion, 
        compte_bloque
    ) VALUES (?, ?, ?, ?, ?, ?, NOW(), 1, 0, 0)";
    
    $stmt = $pdo->prepare($sql);
    
    // Exécuter l'insertion
    $resultat = $stmt->execute([
        $nom,
        $prenom,
        $email,
        $mot_de_passe_hache,
        $telephone,
        $role
    ]);
    
    if ($resultat) {
        echo "✅ Administrateur créé avec succès !\n";
        echo "📧 Email: " . $email . "\n";
        echo "🔑 Mot de passe: " . $mot_de_passe_clair . "\n";
        echo "⚠️  IMPORTANT: Changez ce mot de passe après la première connexion !\n";
    } else {
        echo "❌ Erreur lors de la création de l'administrateur\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Erreur de base de données: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
?>