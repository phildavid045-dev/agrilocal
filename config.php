<?php
define('DB_HOST', 'localhost:3308');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'agrilocalc');

function getDBConnection() {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
   
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }
   
    mysqli_set_charset($conn, "utf8");
    return $conn;
}

function getProductIcon($category) {
    $icons = [
        'vegetables' => 'fa-carrot',
        'fruits' => 'fa-apple-alt',
        'nuts' => 'fa-seedling',
        'juices' => 'fa-wine-bottle',
        'eggs' => 'fa-egg',
        'healthy' => 'fa-heart'
    ];
    return $icons[$category] ?? 'fa-shopping-basket';
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])){
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token){
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die("Security error. Please go back and try again.");
    }
}

?>