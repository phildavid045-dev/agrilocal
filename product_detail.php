<?php
session_start();
require_once 'config/config.php';

$product_id = intval($_GET['id'] ?? 0);
if (!$product_id) {
    header('Location: index.php');
    exit;
}

$conn = getDBConnection();

$stmt = $conn->prepare("
    SELECT p.*, u.name as producteur_name, u.id as producteur_id
    FROM products p
    LEFT JOIN users u ON u.id = p.producteur_id
    WHERE p.id = ?
");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    header('Location: index.php');
    exit;
}

$stmt = $conn->prepare("
    SELECT a.*, u.name as client_name, u.photo as client_photo
    FROM avis a
    JOIN users u ON u.id = a.user_id
    WHERE a.product_id = ?
    ORDER BY a.created_at DESC
");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$avis = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$note_moyenne = 0;
$nb_avis = count($avis);
if ($nb_avis > 0) {
    $note_moyenne = array_sum(array_column($avis, 'note')) / $nb_avis;
}

$peut_laisser_avis = false;
$a_deja_laisse_avis = false;

if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'client') {
    $stmt = $conn->prepare("SELECT id FROM avis WHERE product_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $product_id, $_SESSION['user_id']);
    $stmt->execute();
    $stmt->store_result();
    $a_deja_laisse_avis = $stmt->num_rows > 0;
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT cd.id FROM commande_details cd
        JOIN commandes c ON c.id = cd.commande_id
        WHERE cd.product_id = ? AND c.user_id = ? AND c.statut = 'delivered'
    ");
    $stmt->bind_param("ii", $product_id, $_SESSION['user_id']);
    $stmt->execute();
    $stmt->store_result();
    $peut_laisser_avis = $stmt->num_rows > 0 && !$a_deja_laisse_avis;
    $stmt->close();
}

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['note'])) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $note        = intval($_POST['note'] ?? 0);
    $commentaire = trim($_POST['commentaire'] ?? '');

    if ($note < 1 || $note > 5) $errors[] = "Please select a rating between 1 and 5.";
    if (empty($commentaire))    $errors[] = "Please write a comment.";

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO avis (product_id, user_id, note, commentaire) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $product_id, $_SESSION['user_id'], $note, $commentaire);
        $stmt->execute();
        $stmt->close();
        header('Location: product_detail.php?id=' . $product_id . '&success=1');
        exit;
    }
}

$conn->close();

function renderStars($note, $interactive = false) {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($interactive) {
            $html .= '<i class="' . ($i <= $note ? 'fas' : 'far') . ' fa-star star-interactive" data-value="' . $i . '"></i>';
        } else {
            if ($i <= floor($note)) {
                $html .= '<i class="fas fa-star"></i>';
            } elseif ($i - $note < 1 && $i - $note > 0) {
                $html .= '<i class="fas fa-star-half-alt"></i>';
            } else {
                $html .= '<i class="far fa-star"></i>';
            }
        }
    }
    return $html;
}

$page_title  = htmlspecialchars($product['name']);
$active_page = 'home';
require_once 'header.php';
?>
<link rel="stylesheet" href="assets/css/product_detail.css">

<div class="product-detail-wrapper">
    <div class="container">
        <a href="index.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to shop
        </a>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i> Your review has been submitted successfully!
            </div>
        <?php endif; ?>

        <div class="product-detail-grid">

            <div class="product-detail-img">
                <?php if (!empty($product['image'])): ?>
                    <img src="images/<?php echo htmlspecialchars($product['image']); ?>"
                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                <?php else: ?>
                    <i class="fas <?php echo getProductIcon($product['category'] ?? ''); ?>"></i>
                <?php endif; ?>
            </div>

            <div class="product-detail-info">
                <span class="product-category"><?php echo ucfirst($product['category'] ?? 'Product'); ?></span>
                <h1 class="product-detail-name"><?php echo htmlspecialchars($product['name']); ?></h1>

                <div class="product-detail-rating">
                    <span class="stars"><?php echo renderStars($note_moyenne); ?></span>
                    <span class="rating-text">
                        <?php if ($nb_avis > 0): ?>
                            <?php echo number_format($note_moyenne, 1); ?>/5 (<?php echo $nb_avis; ?> review<?php echo $nb_avis > 1 ? 's' : ''; ?>)
                        <?php else: ?>
                            No reviews yet
                        <?php endif; ?>
                    </span>
                </div>

                <div class="product-detail-price"><?php echo number_format($product['price'], 0); ?> FCFA</div>

                <?php if (!empty($product['description'])): ?>
                    <p class="product-detail-desc"><?php echo htmlspecialchars($product['description']); ?></p>
                <?php endif; ?>

                <div class="product-meta">
                    <?php if (!empty($product['producteur_name'])): ?>
                    <div class="meta-item">
                        <i class="fas fa-tractor"></i>
                        <span>Producer : <strong><a href="nos_producteurs.php?id=<?php echo $product['producteur_id']; ?>" style="color:#2e7d32;text-decoration:none;"><?php echo htmlspecialchars($product['producteur_name']); ?></a></strong></span>
                    </div>
                    <?php endif; ?>
                    <div class="meta-item">
                        <i class="fas fa-leaf"></i>
                        <span>Category : <strong><?php echo ucfirst($product['category'] ?? 'N/A'); ?></strong></span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-box"></i>
                        <?php if ($product['stock'] <= 0): ?>
                            <span class="stock-badge out-of-stock"><i class="fas fa-times-circle"></i> Out of stock</span>
                        <?php elseif ($product['stock'] <= 3): ?>
                            <span class="stock-badge low-stock"><i class="fas fa-exclamation-triangle"></i> Only <?php echo $product['stock']; ?> left!</span>
                        <?php else: ?>
                            <span class="stock-badge in-stock"><i class="fas fa-check-circle"></i> In stock (<?php echo $product['stock']; ?>)</span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($product['stock'] > 0): ?>
                    <form method="POST" action="cart_action.php">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <input type="hidden" name="action" value="add">
                        <button type="submit" class="btn-add-detail">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                    </form>
                <?php else: ?>
                    <button class="btn-add-detail" disabled>
                        <i class="fas fa-times-circle"></i> Out of Stock
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="avis-section">
            <h2><i class="fas fa-star"></i> Customer Reviews</h2>

            <div class="avis-summary">
                <div class="big-note"><?php echo $nb_avis > 0 ? number_format($note_moyenne, 1) : '—'; ?></div>
                <div>
                    <div class="stars"><?php echo renderStars($note_moyenne); ?></div>
                    <div class="nb-avis"><?php echo $nb_avis; ?> review<?php echo $nb_avis != 1 ? 's' : ''; ?></div>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert-error">
                    <?php foreach ($errors as $e): ?><div><?php echo $e; ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($peut_laisser_avis): ?>
                <div class="avis-form">
                    <h3><i class="fas fa-pen"></i> Leave a Review</h3>
                    <form method="POST" action="product_detail.php?id=<?php echo $product_id; ?>">
                        <p style="font-size:14px;color:#666;margin-bottom:10px;">Your rating :</p>
                        <div class="star-rating">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="note" id="star<?php echo $i; ?>" value="<?php echo $i; ?>" required>
                                <label for="star<?php echo $i; ?>">&#9733;</label>
                            <?php endfor; ?>
                        </div>
                        <textarea name="commentaire" placeholder="Share your experience with this product..."></textarea>
                        <button type="submit" class="btn-submit-avis">
                            <i class="fas fa-paper-plane"></i> Submit Review
                        </button>
                    </form>
                </div>

            <?php elseif ($a_deja_laisse_avis): ?>
                <div style="background:#e8f5e9;padding:14px 18px;border-radius:10px;margin-bottom:24px;font-size:14px;color:#2e7d32;font-weight:600;">
                    <i class="fas fa-check-circle"></i> You have already reviewed this product.
                </div>

            <?php elseif (!isset($_SESSION['user_id'])): ?>
                <div style="background:#f9f9f9;padding:14px 18px;border-radius:10px;margin-bottom:24px;font-size:14px;color:#666;">
                    <i class="fas fa-info-circle"></i>
                    <a href="login.php" style="color:#2e7d32;font-weight:700;">Log in</a> to leave a review.
                </div>

            <?php else: ?>
                <div style="background:#f9f9f9;padding:14px 18px;border-radius:10px;margin-bottom:24px;font-size:14px;color:#666;">
                    <i class="fas fa-info-circle"></i> You can only review products you have purchased and received.
                </div>
            <?php endif; ?>

            <?php if (empty($avis)): ?>
                <div class="no-avis">
                    <i class="fas fa-comment-slash"></i>
                    No reviews yet. Be the first to review this product!
                </div>
            <?php else: ?>
                <div class="avis-liste">
                    <?php foreach ($avis as $a): ?>
                    <div class="avis-card">
                        <div class="avis-header">
                            <div class="avis-avatar">
                                <?php if (!empty($a['client_photo'])): ?>
                                    <img src="<?php echo htmlspecialchars($a['client_photo']); ?>">
                                <?php else: ?>
                                    <?php echo strtoupper(substr($a['client_name'], 0, 1)); ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="avis-client-name"><?php echo htmlspecialchars($a['client_name']); ?></div>
                                <div class="avis-stars"><?php echo renderStars($a['note']); ?></div>
                            </div>
                            <div class="avis-date"><?php echo date('d/m/Y', strtotime($a['created_at'])); ?></div>
                        </div>
                        <p class="avis-commentaire"><?php echo htmlspecialchars($a['commentaire']); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require_once 'footer.php'; ?>
