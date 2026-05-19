<?php

session_start();
require_once 'config/config.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$product_id = $_POST['product_id'] ?? 0;
$action = $_POST['action'] ?? 'add';

if ($product_id > 0) {
    
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, name, price , image FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
   
    if ($product = $result->fetch_assoc()) {
        if ($action === 'add') {
            
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id]['quantity']++;
            } else {
                $_SESSION['cart'][$product_id] = [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image' => $product['image'] ??'',
                    'quantity' => 1
                ];
            }
        }
        elseif ($action === 'remove') {
            
            unset($_SESSION['cart'][$product_id]);
        }
        elseif ($action === 'update') {
            
            $quantity = $_POST['quantity'] ?? 1;
            if ($quantity > 0) {
                $_SESSION['cart'][$product_id]['quantity'] = $quantity;
            } else {
                unset($_SESSION['cart'][$product_id]);
            }
        }
    }
    $conn->close();
}


header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
exit();
?>