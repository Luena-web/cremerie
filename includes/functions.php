<?php
// Fonction pour générer un chemin d'image valide
function get_image_url($image_path) {
    if (empty($image_path)) return null;
    
    // Si le chemin est déjà une URL complète
    if (filter_var($image_path, FILTER_VALIDATE_URL)) {
        return $image_path;
    }
    
    // Construire le chemin absolu
    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
    
    // Si le chemin commence par un slash, c'est un chemin absolu
    if (strpos($image_path, '/') === 0) {
        return $base_url . $image_path;
    }
    
    // Par défaut, on considère que c'est un chemin relatif
    return $base_url . '/' . ltrim($image_path, '/');
}

// Nettoyer les données de sortie
function clean_output($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}


?>