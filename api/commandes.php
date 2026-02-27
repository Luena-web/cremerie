// Dans votre code après validation de la commande
if ($paiement_method === 'flooz') {
    $apiKey = 'VOTRE_CLE_API_FLOOZ';
    $merchantCode = 'VOTRE_CODE_MARCHAND';
    $amount = $_SESSION['panier']['total'];
    $customerPhone = $_POST['mobile_number'];
    
    // Appel à l'API Flooz
    $url = 'https://api.flooz.tg/payment/request';
    $data = [
        'merchant_code' => $merchantCode,
        'api_key' => $apiKey,
        'amount' => $amount,
        'customer_phone' => $customerPhone,
        'transaction_id' => 'CMD_' . $commande_id, // Référence unique
        'callback_url' => 'https://votresite.com/callback-flooz.php'
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    
    if ($result['status'] === 'success') {
        // Rediriger l'utilisateur vers la page de paiement Flooz
        header('Location: ' . $result['payment_url']);
        exit();
    } else {
        // Gérer l'erreur
        $errors[] = "Erreur lors de l'initialisation du paiement Flooz: " . $result['message'];
    }
}