<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'producteur') {
    header('Location: login.php');
    exit;
}

$user_id    = $_SESSION['user_id'];
$product_id = intval($_POST['product_id'] ?? 0);
$conn       = getDBConnection();

$stmt = $conn->prepare("SELECT image FROM products WHERE id = ? AND producteur_id = ?");
$stmt->bind_param("ii", $product_id, $user_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($product) {
    if (!empty($product['image']) && file_exists('images/' . $product['image'])) {
        unlink('images/' . $product['image']);
    }
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ? AND producteur_id = ?");
    $stmt->bind_param("ii", $product_id, $user_id);
    $stmt->execute();
    $stmt->close();
}

$conn->close();
header('Location: producteur.php?success=product_deleted');
exit;
?>
