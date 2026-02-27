<?php
session_start();
require_once '../includes/db.php';

// Vérifier si un code d'invitation est requis
$invitation_required = true;
$invitation_code = "MOVEMENTO-ADMIN-2025"; // Code à changer en production

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $invitation = $_POST['invitation'] ?? '';
    
    // Validation
    if (empty($nom) || empty($prenom) || empty($email) || empty($password) || empty($confirm_password)) {
        $erreur = "Tous les champs sont obligatoires.";
    } elseif ($password !== $confirm_password) {
        $erreur = "Les mots de passe ne correspondent pas.";
    } elseif ($invitation_required && $invitation !== $invitation_code) {
        $erreur = "Code d'invitation invalide.";
    } else {
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            $erreur = "Cet email est déjà utilisé.";
        } else {
            // Hasher le mot de passe
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insérer le nouvel administrateur
            $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) 
                                   VALUES (?, ?, ?, ?, 'admin')");
            if ($stmt->execute([$nom, $prenom, $email, $hashed_password])) {
                $_SESSION['message'] = "Compte créé avec succès! Vous pouvez vous connecter.";
                header('Location: login.php');
                exit;
            } else {
                $erreur = "Une erreur s'est produite lors de la création du compte.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription Admin - MOVEMENTO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f7f9fc;
            background-image: linear-gradient(120deg, #fdfbfb 0%, #ebedee 100%);
        }
        .signup-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            background: white;
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo-icon {
            display: inline-block;
            width: 80px;
            height: 80px;
            background: linear-gradient(45deg, #FF6B6B, #FF8E53);
            border-radius: 50%;
            color: white;
            font-size: 36px;
            line-height: 80px;
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 3px;
            transition: width 0.3s, background-color 0.3s;
        }
        .strength-0 { width: 20%; background-color: #ff4d4d; }
        .strength-1 { width: 40%; background-color: #ff9966; }
        .strength-2 { width: 60%; background-color: #ffcc00; }
        .strength-3 { width: 80%; background-color: #99cc33; }
        .strength-4 { width: 100%; background-color: #4CAF50; }
    </style>
</head>
<body>
    <div class="signup-container">
        <div class="logo">
            <div class="logo-icon">
                <i class="fas fa-ice-cream"></i>
            </div>
            <h2 class="mt-3">Création de compte administrateur</h2>
            <p class="text-muted">Accès réservé au personnel autorisé</p>
        </div>
        
        <?php if ($erreur): ?>
            <div class="alert alert-danger"><?= $erreur ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="prenom" class="form-label">Prénom</label>
                    <input type="text" class="form-control" id="prenom" name="prenom" required>
                </div>
                <div class="col-md-6">
                    <label for="nom" class="form-label">Nom</label>
                    <input type="text" class="form-control" id="nom" name="nom" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="email" class="form-label">Email professionnel</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="password" name="password" required>
                <div class="password-strength strength-0" id="password-strength"></div>
                <small class="form-text text-muted">Minimum 8 caractères, avec majuscules, minuscules et chiffres</small>
            </div>
            
            <div class="mb-3">
                <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
            </div>
            
            <?php if ($invitation_required): ?>
            <div class="mb-4">
                <label for="invitation" class="form-label">Code d'invitation</label>
                <input type="text" class="form-control" id="invitation" name="invitation" required>
                <small class="form-text text-muted">Demandez ce code à votre administrateur système</small>
            </div>
            <?php endif; ?>
            
            <div class="d-grid">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-user-plus me-2"></i> Créer le compte administrateur
                </button>
            </div>
            
            <div class="mt-4 text-center">
                <p>Déjà un compte? <a href="login.php">Connectez-vous ici</a></p>
            </div>
        </form>
    </div>
    
    <script>
        // Vérification de la force du mot de passe
        const passwordInput = document.getElementById('password');
        const passwordStrength = document.getElementById('password-strength');
        
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            // Longueur minimale
            if (password.length >= 8) strength += 1;
            
            // Contient des lettres minuscules
            if (/[a-z]/.test(password)) strength += 1;
            
            // Contient des lettres majuscules
            if (/[A-Z]/.test(password)) strength += 1;
            
            // Contient des chiffres
            if (/[0-9]/.test(password)) strength += 1;
            
            // Contient des caractères spéciaux
            if (/[^a-zA-Z0-9]/.test(password)) strength += 1;
            
            // Limiter à 5 niveaux max
            strength = Math.min(strength, 4);
            
            // Mettre à jour l'indicateur visuel
            passwordStrength.className = 'password-strength strength-' + strength;
        });
        
        // Validation de la confirmation de mot de passe
        const confirmPasswordInput = document.getElementById('confirm_password');
        
        confirmPasswordInput.addEventListener('input', function() {
            if (passwordInput.value !== this.value) {
                this.setCustomValidity("Les mots de passe ne correspondent pas.");
            } else {
                this.setCustomValidity("");
            }
        });
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>