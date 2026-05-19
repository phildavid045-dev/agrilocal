<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

verifyCSRFToken($_POST['csrf_token'] ?? '');
$commande_id = intval($_POST['commande_id']);
$user_id     = $_SESSION['user_id'];
$conn        = getDBConnection();

$stmt = $conn->prepare("SELECT id FROM commandes WHERE id = ? AND user_id = ? AND statut = 'pending'");
$stmt->bind_param("ii", $commande_id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();

    $stmt = $conn->prepare("SELECT product_id, quantity FROM commande_details WHERE commande_id = ?");
    $stmt->bind_param("i", $commande_id);
    $stmt->execute();
    $details = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($details as $detail) {
        $stmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
        $stmt->bind_param("ii", $detail['quantity'], $detail['product_id']);
        $stmt->execute();
        $stmt->close();
    }

    $stmt = $conn->prepare("UPDATE commandes SET statut = 'cancel' WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $commande_id, $user_id);
    $stmt->execute();
    $stmt->close();
}

$conn->close();
header('Location: mes_commandes.php');
exit;
?>