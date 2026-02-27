<?php
class BaseController {
    
    protected function render($view, $data = []) {
        extract($data);
        
        ob_start();
        include "app/Views/$view.php";
        $content = ob_get_clean();
        
        include 'app/Views/layouts/main.php';
    }
    
    protected function redirect($url) {
        header("Location: $url");
        exit();
    }
    
    protected function json($data) {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}
?>
