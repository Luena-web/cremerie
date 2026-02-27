<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Vérification de l'authentification


// Générer un token CSRF si nécessaire
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Déterminer la page active
$active_page = isset($_GET['page']) ? $_GET['page'] : 'saveurs';

// Inclure le fichier spécifique selon la page active
$included_file = '';
switch ($active_page) {
    case 'saveurs':
        $included_file = 'gestion_saveur.php';
        break;
    case 'pots':
        $included_file = 'gestion_pots.php';
        break;
    case 'accompagnements':
        $included_file = 'gestion_accompagnement.php';
        break;
    default:
        $included_file = 'gestion_saveur.php';
        break;
}

// Inclure le fichier spécifique
if (file_exists($included_file)) {
    include $included_file;
} else {
    echo "<div class='container mx-auto px-4 py-8'><div class='bg-red-100 border-l-4 border-red-500 text-red-700 p-4'>Fichier de gestion introuvable.</div></div>";
}
?>