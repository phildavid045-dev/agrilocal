<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'producteur') {
    header('Location: login.php');
    exit;
}

$conn    = getDBConnection();
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['commande_id'], $_POST['statut'])) {
    $commande_id = intval($_POST['commande_id']);
    $statut      = $_POST['statut'];
    $allowed     = ['pending', 'confirm', 'delivered', 'cancel'];

    if (in_array($statut, $allowed)) {
        $stmt = $conn->prepare("UPDATE commandes SET statut = ? WHERE id = ?");
        $stmt->bind_param("si", $statut, $commande_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: commandes_producteur.php?success=1');
    exit;
}

$stmt = $conn->prepare("
    SELECT DISTINCT c.id, c.total, c.statut, c.created_at,
                    u.name as client_name, u.email as client_email
    FROM commandes c
    JOIN commande_details cd ON cd.commande_id = c.id
    JOIN products p ON p.id = cd.product_id
    JOIN users u ON u.id = c.user_id
    WHERE p.producteur_id = ?
    ORDER BY c.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$commandes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

foreach ($commandes as &$commande) {
    $stmt = $conn->prepare("
        SELECT cd.product_name, cd.quantity, cd.price
        FROM commande_details cd
        JOIN products p ON p.id = cd.product_id
        WHERE cd.commande_id = ? AND p.producteur_id = ?
    ");
    $stmt->bind_param("ii", $commande['id'], $user_id);
    $stmt->execute();
    $commande['details'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
unset($commande);

$conn->close();

function statutColor($s) {
    return match($s) {
        'pending'   => '#ff9800',
        'confirm' => '#2e7d32',
        'delivered' => '#1565c0',
        'cancel' => '#c62828',
        default     => '#888'
    };
}
$page_title = 'Commandes';
$active_page = 'orders';
require_once 'header.php';
?>
<link rel="stylesheet" href="assets/css/commandes_producteur.css">
    <main class="container">
        <h1 class="page-title"><i class="fas fa-shopping-bag"></i> Orders Management</h1>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert-success"><i class="fas fa-check-circle"></i> Order status updated successfully!</div>
        <?php endif; ?>

        <?php $filtre = $_GET['filtre'] ?? 'all'; ?>
        <div class="filtres">
            <a href="?filtre=all"       class="filtre-btn <?php echo $filtre === 'all'       ? 'active' : ''; ?>">All</a>
            <a href="?filtre=pending"   class="filtre-btn <?php echo $filtre === 'pending'   ? 'active' : ''; ?>">Pending</a>
            <a href="?filtre=confirm" class="filtre-btn <?php echo $filtre === 'confirm' ? 'active' : ''; ?>">Confirm</a>
            <a href="?filtre=delivered" class="filtre-btn <?php echo $filtre === 'delivered' ? 'active' : ''; ?>">Delivered</a>
            <a href="?filtre=cancel" class="filtre-btn <?php echo $filtre === 'cancel' ? 'active' : ''; ?>">Cancel</a>
        </div>

        <?php
        $filtered = $filtre === 'all' ? $commandes : array_filter($commandes, fn($c) => $c['statut'] === $filtre);
        ?>

        <?php if (empty($filtered)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h2>No orders found</h2>
                <p>No orders match this filter yet.</p>
            </div>
        <?php else: ?>
            <div class="commandes-liste">
                <?php foreach ($filtered as $commande): ?>
                <div class="commande-card">
                    <div class="commande-header">
                        <div>
                            <span class="cmd-id">Order #<?php echo $commande['id']; ?></span>
                            <span class="cmd-date"> · <?php echo date('d/m/Y H:i', strtotime($commande['created_at'])); ?></span>
                        </div>
                        <span class="statut-badge" style="background:<?php echo statutColor($commande['statut']); ?>;">
                            <?php echo ucfirst($commande['statut']); ?>
                        </span>
                    </div>

                    <div class="commande-body">
                        <div class="client-info">
                            <div class="client-avatar">
                                <?php echo strtoupper(substr($commande['client_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <div class="client-name"><?php echo htmlspecialchars($commande['client_name']); ?></div>
                                <div class="client-email"><?php echo htmlspecialchars($commande['client_email']); ?></div>
                            </div>
                        </div>

                        <?php foreach ($commande['details'] as $detail): ?>
                        <div class="detail-ligne">
                            <span><?php echo htmlspecialchars($detail['product_name']); ?> <span style="color:#aaa;">x<?php echo $detail['quantity']; ?></span></span>
                            <span style="font-weight:700;color:#ff5722;"><?php echo number_format($detail['price'] * $detail['quantity'], 0); ?> FCFA</span>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="commande-footer">
                        <span class="total-amount"><?php echo number_format($commande['total'], 0); ?> FCFA</span>

                        <?php if ($commande['statut'] !== 'delivered' && $commande['statut'] !== 'cancel'): ?>
                        <form method="POST" action="commandes_producteur.php" class="statut-form">
                            <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
                            <select name="statut" class="statut-select">
                                <option value="pending"   <?php echo $commande['statut'] === 'pending'   ? 'selected' : ''; ?>>Pending</option>
                                <option value="confirm" <?php echo $commande['statut'] === 'confirm' ? 'selected' : ''; ?>>Confirm</option>
                                <option value="delivered" <?php echo $commande['statut'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancel" <?php echo $commande['statut'] === 'cancel' ? 'selected' : ''; ?>>Cancel</option>
                            </select>
                            <button type="submit" class="btn-update">
                                <i class="fas fa-sync-alt"></i> Update
                            </button>
                        </form>
                        <?php else: ?>
                            <span style="color:#aaa;font-size:13px;font-style:italic;">
                                <?php echo $commande['statut'] === 'delivered' ? 'Order delivered' : 'Order cancel'; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer><div class="container"><p class="copyright">&copy; 2026 AgriLocal</p></div></footer>