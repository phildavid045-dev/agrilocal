<?php
session_start();
require_once 'config/config.php';

$cart_items = $_SESSION['cart'] ?? [];

$conn = getDBConnection();
$stocks = [];
if (!empty($cart_items)) {
    $ids = implode(',', array_map('intval', array_keys($cart_items)));
    $result = $conn->query("SELECT id, stock FROM products WHERE id IN ($ids)");
    while ($row = $result->fetch_assoc()) {
        $stocks[$row['id']] = $row['stock'];
    }
}
$conn->close();

$sous_total  = 0;
$has_stock_issue = false;
foreach ($cart_items as $id => $item) {
    $sous_total += $item['price'] * $item['quantity'];
    if (isset($stocks[$id]) && $stocks[$id] < $item['quantity']) {
        $has_stock_issue = true;
    }
}
$livraison   = 3000;
$total_fcfa  = $sous_total + $livraison;
$nb_articles = array_sum(array_column($cart_items, 'quantity'));

$stock_errors = $_SESSION['stock_errors'] ?? [];
unset($_SESSION['stock_errors']);

$page_title  = 'Cart';
$active_page = 'cart';
require_once 'header.php';
?>

<link rel="stylesheet" href="assets/css/cart.css">

<div class="cart-page-wrapper">
    <div class="container">

        <h1 class="cart-page-title">
            <i class="fas fa-shopping-cart"></i>
            My Cart
        </h1>
        <p class="cart-subtitle">
            <?php if ($nb_articles > 0): ?>
                You have <span><?php echo $nb_articles; ?> item<?php echo $nb_articles > 1 ? 's' : ''; ?></span> in your cart
            <?php else: ?>
                Your cart is empty
            <?php endif; ?>
        </p>

        <?php if (!empty($stock_errors)): ?>
            <div style="background:#fdecea;border-left:4px solid #e53935;padding:14px 18px;border-radius:8px;margin-bottom:20px;">
                <p style="font-weight:700;color:#c62828;margin-bottom:8px;"><i class="fas fa-exclamation-circle"></i> Stock issue :</p>
                <?php foreach ($stock_errors as $err): ?>
                    <p style="color:#c62828;font-size:14px;">• <?php echo $err; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <div class="cart-empty-state">
                <div class="empty-icon">
                    <i class="fas fa-shopping-basket"></i>
                </div>
                <h2>Your cart is empty!</h2>
                <p>Add fresh organic products directly from our local farmers.</p>
                <a href="index.php" class="btn-go-shop">
                    <i class="fas fa-store"></i> View products
                </a>
            </div>

        <?php else: ?>
            <div class="cart-layout">

                <div class="cart-items-section">
                    <div class="cart-items-header">
                        <h2>Items</h2>
                        <a href="cart_action.php?action=clear" class="clear-cart-btn">
                            <i class="fas fa-trash-alt"></i> Clear cart
                        </a>
                    </div>

                    <?php foreach ($cart_items as $id => $item):
                        $item_total   = $item['price'] * $item['quantity'];
                        $stock_dispo  = $stocks[$id] ?? 0;
                        $stock_faible = $stock_dispo <= 3 && $stock_dispo > 0;
                        $out_of_stock = $stock_dispo === 0;
                    ?>
                    <div class="cart-card" style="<?php echo $out_of_stock ? 'opacity:0.7;' : ''; ?>">
                        <div class="cart-card-img">
                            <?php if (!empty($item['image'])): ?>
                                <img src="images/<?php echo htmlspecialchars($item['image']); ?>"
                                     alt="<?php echo htmlspecialchars($item['name']); ?>">
                            <?php else: ?>
                                <i class="fas fa-carrot"></i>
                            <?php endif; ?>
                        </div>

                        <div class="cart-card-info">
                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                            <p class="unit-price">
                                Unit price : <span><?php echo number_format($item['price'], 0); ?> FCFA</span>
                            </p>

                            <?php if ($out_of_stock): ?>
                                <span style="background:#fdecea;color:#e53935;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:700;">
                                    <i class="fas fa-times-circle"></i> Out of stock
                                </span>
                            <?php elseif ($stock_faible): ?>
                                <span style="background:#fff3e0;color:#ff9800;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:700;">
                                    <i class="fas fa-exclamation-triangle"></i> Only <?php echo $stock_dispo; ?> left!
                                </span>
                            <?php else: ?>
                                <span style="background:#e8f5e9;color:#2e7d32;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:600;">
                                    <i class="fas fa-check-circle"></i> In stock (<?php echo $stock_dispo; ?>)
                                </span>
                            <?php endif; ?>

                            <div class="qty-control" style="margin-top:10px;">
                                <form method="POST" action="cart_action.php" style="display:contents;">
                                    <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="quantity" value="<?php echo max(0, $item['quantity'] - 1); ?>">
                                    <button type="submit">−</button>
                                </form>
                                <span class="qty-value"><?php echo $item['quantity']; ?></span>
                                <form method="POST" action="cart_action.php" style="display:contents;">
                                    <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="quantity" value="<?php echo $item['quantity'] + 1; ?>">
                                    <button type="submit" <?php echo ($item['quantity'] >= $stock_dispo) ? 'disabled style="opacity:0.4;cursor:not-allowed;"' : ''; ?>>+</button>
                                </form>
                            </div>
                        </div>

                        <div class="cart-card-price">
                            <span class="item-total-label">Total</span>
                            <span class="item-total"><?php echo number_format($item_total, 0); ?> FCFA</span>
                            <form method="POST" action="cart_action.php">
                                <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                                <input type="hidden" name="action" value="remove">
                                <button type="submit" class="delete-btn" title="Remove">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary-box">
                    <h2><i class="fas fa-receipt"></i> Summary</h2>

                    <div class="summary-line">
                        <span class="label"><i class="fas fa-box"></i> Subtotal</span>
                        <span class="value"><?php echo number_format($sous_total, 0); ?> FCFA</span>
                    </div>
                    <div class="summary-line livraison">
                        <span class="label"><i class="fas fa-truck"></i> Delivery</span>
                        <span class="value">3 000 FCFA</span>
                    </div>

                    <div class="summary-total">
                        <span class="total-label">Total</span>
                        <span class="total-amount"><?php echo number_format($total_fcfa, 0); ?> FCFA</span>
                    </div>

                    <div class="delivery-badge">
                        <i class="fas fa-shield-alt"></i>
                        100% Secure payment
                    </div>

                    <?php if ($has_stock_issue): ?>
                        <div style="background:#fdecea;color:#c62828;padding:12px;border-radius:8px;font-size:13px;font-weight:600;margin-bottom:14px;">
                            <i class="fas fa-exclamation-circle"></i> Some items have stock issues. Please update your cart.
                        </div>
                    <?php elseif (isset($_SESSION['user_id'])): ?>
                        <form method="POST" action="checkout.php">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFTOKEN(); ?>">
                        <button type="submit" class="btn-checkout">
                            <i class="fas fa-lock"></i> Confirm Order
                    </button>
                    </form>
                        </a>
                    <?php else: ?>
                        <a href="login.php?redirect=cart.php" class="btn-checkout-login">
                            <i class="fas fa-sign-in-alt"></i> Login to order
                        </a>
                    <?php endif; ?>

                    <a href="index.php" class="btn-continue">
                        <i class="fas fa-arrow-left"></i> Continue shopping
                    </a>
                </div>

            </div>
        <?php endif; ?>

    </div>
</div>
<footer>
        <div class="container">
            <p class="copyright">&copy; 2026 AgriLocal</p>
        </div>
    </footer>
