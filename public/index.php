<?php
session_start();

// Configuration
$config = require '../config/app.php';
$routes = require '../config/routes.php';

// Router simple
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (isset($routes[$requestUri])) {
    $route = $routes[$requestUri];
    list($controllerName, $methodName) = explode('@', $route);
    
    require_once "../app/Controllers/$controllerName.php";
    $controller = new $controllerName();
    $controller->$methodName();
} else {
    http_response_code(404);
    echo "Page non trouvée: $requestUri";
}
?>
