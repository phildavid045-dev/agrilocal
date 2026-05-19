<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=cart.php');
    exit;
}

if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$conn    = getDBConnection();
$user_id = $_SESSION['user_id'];
$cart    = $_SESSION['cart'];

$stock_errors = [];

foreach ($cart as $product_id => $item) {
    $stmt = $conn->prepare("SELECT stock, name FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$product) {
        $stock_errors[] = "Product \"" . htmlspecialchars($item['name']) . "\" no longer exists.";
    } elseif ($product['stock'] < $item['quantity']) {
        if ($product['stock'] == 0) {
            $stock_errors[] = "\"" . htmlspecialchars($item['name']) . "\" is out of stock.";
        } else {
            $stock_errors[] = "Only " . $product['stock'] . " unit(s) of \"" . htmlspecialchars($item['name']) . "\" available.";
        }
    }
}

if (!empty($stock_errors)) {
    $_SESSION['stock_errors'] = $stock_errors;
    header('Location: cart.php?stock_error=1');
    exit;
}

$sous_total = 0;
foreach ($cart as $item) {
    $sous_total += $item['price'] * $item['quantity'];
}
$livraison = 3000;
$total     = $sous_total + $livraison;

$stmt = $conn->prepare("INSERT INTO commandes (user_id, total, livraison, statut) VALUES (?, ?, ?, 'pending')");
$stmt->bind_param("idd", $user_id, $total, $livraison);
$stmt->execute();
$commande_id = $stmt->insert_id;
$stmt->close();

foreach ($cart as $product_id => $item) {
    $stmt = $conn->prepare("INSERT INTO commande_details (commande_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisdi", $commande_id, $item['id'], $item['name'], $item['price'], $item['quantity']);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
    $stmt->bind_param("ii", $item['quantity'], $product_id);
    $stmt->execute();
    $stmt->close();
}

$_SESSION['cart'] = [];

$conn->close();

header('Location: mes_commandes.php?success=' . $commande_id);
exit;
?>
