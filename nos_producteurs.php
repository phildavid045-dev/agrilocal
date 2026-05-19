<?php
session_start();
require_once 'config/config.php';

$conn = getDBConnection();

$stmt = $conn->prepare("
    SELECT u.id, u.name, u.email, u.photo, u.created_at,
           COUNT(p.id) as nb_produits
    FROM users u
    LEFT JOIN products p ON p.producteur_id = u.id
    WHERE u.role = 'producteur'
    GROUP BY u.id
");
$stmt->execute();
$producteurs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$producteur_selectionne = null;
$produits_producteur    = [];

if (isset($_GET['id'])) {
    $pid = intval($_GET['id']);

    $stmt = $conn->prepare("SELECT id, name, email, photo, created_at FROM users WHERE id = ? AND role = 'producteur'");
    $stmt->bind_param("i", $pid);
    $stmt->execute();
    $producteur_selectionne = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($producteur_selectionne) {
        $stmt = $conn->prepare("SELECT * FROM products WHERE producteur_id = ?");
        $stmt->bind_param("i", $pid);
        $stmt->execute();
        $produits_producteur = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

$conn->close();

$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) $cart_count += $item['quantity'];
}
$page_title = 'Producers';
$active_page = 'producers';
require_once 'header.php';
?>
<link rel="stylesheet" href="assets/css/nos_producteurs.css">
    <?php if ($producteur_selectionne): ?>
    <main>
        <div class="page-hero">
            <i class="fas fa-tractor"></i>
            <h1><?php echo htmlspecialchars($producteur_selectionne['name']); ?></h1>
            <p>Discover the fresh products from this producer</p>
        </div>

        <div class="container">
            <a href="nos_producteurs.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to producers
            </a>

            <div class="producteur-profile">
                <div class="big-avatar">
                    <?php if (!empty($producteur_selectionne['photo'])): ?>
                        <img src="<?php echo htmlspecialchars($producteur_selectionne['photo']); ?>">
                    <?php else: ?>
                        <?php echo strtoupper(substr($producteur_selectionne['name'], 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <div class="info">
                    <h2><?php echo htmlspecialchars($producteur_selectionne['name']); ?></h2>
                    <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($producteur_selectionne['email']); ?></p>
                    <p><i class="fas fa-calendar-alt"></i> Member since <?php echo date('d/m/Y', strtotime($producteur_selectionne['created_at'])); ?></p>
                    <span class="producteur-badge">
                        <i class="fas fa-check-circle"></i>
                        <?php echo count($produits_producteur); ?> product<?php echo count($produits_producteur) > 1 ? 's' : ''; ?> available
                    </span>
                </div>
            </div>

            <?php if (empty($produits_producteur)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h2>No products yet</h2>
                    <p>This producer hasn't added any products yet.</p>
                </div>
            <?php else: ?>
                <h2 class="produits-titre">
                    <i class="fas fa-shopping-basket"></i>
                    Products
                </h2>
                <div class="produits-grid">
                    <?php foreach ($produits_producteur as $produit): ?>
                    <div class="produit-card">
                        <div class="produit-img">
                            <?php if (!empty($produit['image'])): ?>
                                <img src="images/<?php echo htmlspecialchars($produit['image']); ?>"
                                     alt="<?php echo htmlspecialchars($produit['name']); ?>">
                            <?php else: ?>
                                <i class="fas <?php echo getProductIcon($produit['category'] ?? ''); ?>"></i>
                            <?php endif; ?>
                        </div>
                        <div class="produit-info">
                            <h3><?php echo htmlspecialchars($produit['name']); ?></h3>
                            <p class="prix"><?php echo number_format($produit['price'], 0); ?> FCFA</p>
                            <form method="POST" action="cart_action.php">
                                <input type="hidden" name="product_id" value="<?php echo $produit['id']; ?>">
                                <input type="hidden" name="action" value="add">
                                <button type="submit" class="btn-ajouter">
                                    <i class="fas fa-cart-plus"></i> Add to cart
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php else: ?>
    <main>
        <div class="page-hero">
            <i class="fas fa-users"></i>
            <h1>Our Producers</h1>
            <p>Discover the local farmers behind your fresh organic products</p>
        </div>

        <div class="container">
            <?php if (empty($producteurs)): ?>
                <div class="empty-state">
                    <i class="fas fa-tractor"></i>
                    <h2>No producers yet</h2>
                    <p>No producers have registered on the platform yet.</p>
                </div>
            <?php else: ?>
                <div class="producteurs-grid">
                    <?php foreach ($producteurs as $producteur): ?>
                    <div class="producteur-card">
                        <div class="producteur-avatar">
                            <?php if (!empty($producteur['photo'])): ?>
                                <img src="<?php echo htmlspecialchars($producteur['photo']); ?>">
                            <?php else: ?>
                                <?php echo strtoupper(substr($producteur['name'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <div class="producteur-name"><?php echo htmlspecialchars($producteur['name']); ?></div>
                        <div class="producteur-email"><?php echo htmlspecialchars($producteur['email']); ?></div>
                        <div class="producteur-stats">
                            <div class="stat-item">
                                <span class="num"><?php echo $producteur['nb_produits']; ?></span>
                                <span class="lbl">Products</span>
                            </div>
                        </div>
                        <div class="producteur-member">
                            <i class="fas fa-calendar-alt"></i>
                            Member since <?php echo date('d/m/Y', strtotime($producteur['created_at'])); ?>
                        </div>
                        <a href="nos_producteurs.php?id=<?php echo $producteur['id']; ?>" class="btn-voir">
                            <i class="fas fa-eye"></i> See products
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
    <?php endif; ?>

    <footer>
        <div class="container">
            <p class="copyright">&copy; 2026 AgriLocal</p>
        </div>
    </footer>

    <script>
        const trigger  = document.querySelector('.user-trigger');
        const dropdown = document.querySelector('.user-dropdown');
        if (trigger) {
            trigger.addEventListener('click', () => {
                dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
            });
            document.addEventListener('click', (e) => {
                if (!trigger.contains(e.target)) dropdown.style.display = 'none';
            });
        }
         
    </script>

