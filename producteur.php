<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'producteur') {
    header('Location: login.php');
    exit;
}

$conn    = getDBConnection();
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM products WHERE producteur_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$produits = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("
    SELECT DISTINCT c.id, c.total, c.statut, c.created_at, u.name as client_name
    FROM commandes c
    JOIN commande_details cd ON cd.commande_id = c.id
    JOIN products p ON p.id = cd.product_id
    JOIN users u ON u.id = c.user_id
    WHERE p.producteur_id = ?
    ORDER BY c.created_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$commandes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();

function statutColor($statut) {
    return match($statut) {
        'pending'   => '#ff9800',
        'confirm' => '#2e7d32',
        'delivered' => '#1565c0',
        'cancel' => '#c62828',
        default     => '#888'
    };
}
$page_title = 'Producer';
$active_page = 'dashboard';
require_once 'header.php';
?>
 <link rel="stylesheet" href="assets/css/prod.css">
    <main>
        <div class="dashboard-hero">
            <div class="container">
                <div class="hero-content">
                    <div class="hero-avatar">
                        <?php if (!empty($user['photo'])): ?>
                            <img src="<?php echo htmlspecialchars($user['photo']); ?>">
                        <?php else: ?>
                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <div class="hero-info">
                        <h1>Welcome, <?php echo htmlspecialchars($user['name']); ?> !</h1>
                        <p>
                            <?php if (!empty($user['localisation'])): ?>
                                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($user['localisation']); ?> &nbsp;·&nbsp;
                            <?php endif; ?>
                            <i class="fas fa-box"></i> <?php echo count($produits); ?> product<?php echo count($produits) > 1 ? 's' : ''; ?>
                        </p>
                    </div>
                    <div class="hero-actions">
                        <a href="add_produit.php" class="btn-hero btn-hero-yellow">
                            <i class="fas fa-plus"></i> Add Product
                        </a>
                        <a href="edit_profil.php" class="btn-hero btn-hero-white">
                            <i class="fas fa-edit"></i> Edit Profile
                        </a>
                        <a href="logout.php" class="btn-hero btn-hero-red">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="container">

            <?php if (isset($_GET['success'])): ?>
                <div class="alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php
                    $msg = match($_GET['success']) {
                        'product_added'   => 'Product added successfully!',
                        'product_updated' => 'Product updated successfully!',
                        'product_deleted' => 'Product deleted successfully!',
                        'profil_updated'  => 'Profile updated successfully!',
                        default           => 'Action completed successfully!'
                    };
                    echo $msg;
                    ?>
                </div>
            <?php endif; ?>

            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-box"></i></div>
                    <div>
                        <span class="stat-num"><?php echo count($produits); ?></span>
                        <span class="stat-lbl">Products</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-shopping-bag"></i></div>
                    <div>
                        <span class="stat-num"><?php echo count($commandes); ?></span>
                        <span class="stat-lbl">Recent Orders</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-star"></i></div>
                    <div>
                        <span class="stat-num">AgriLocal</span>
                        <span class="stat-lbl">Verified Producer</span>
                    </div>
                </div>
            </div>

            <div class="profil-card">
                <h2><i class="fas fa-user"></i> My Profile</h2>
                <div class="profil-info-grid">
                    <div class="info-item">
                        <label>Name</label>
                        <p><?php echo htmlspecialchars($user['name']); ?></p>
                    </div>
                    <div class="info-item">
                        <label>Email</label>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    <div class="info-item">
                        <label>Location</label>
                        <p><?php echo !empty($user['localisation']) ? htmlspecialchars($user['localisation']) : '<span style="color:#ccc">Not specified</span>'; ?></p>
                    </div>
                    <div class="info-item">
                        <label>Phone</label>
                        <p><?php echo !empty($user['telephone']) ? htmlspecialchars($user['telephone']) : '<span style="color:#ccc">Not specified</span>'; ?></p>
                    </div>
                    <?php if (!empty($user['histoire'])): ?>
                    <div class="info-item full">
                        <label>Our Story</label>
                        <p><?php echo htmlspecialchars($user['histoire']); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($user['philosophie'])): ?>
                    <div class="info-item full">
                        <label>Our Philosophy</label>
                        <p><?php echo htmlspecialchars($user['philosophie']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="section-header">
                <h2><i class="fas fa-shopping-basket"></i> My Products</h2>
                <a href="add_produit.php" class="btn-add">
                    <i class="fas fa-plus"></i> Add Product
                </a>
            </div>

            <?php if (empty($produits)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <p>No products yet. <a href="add_produit.php" style="color:#2e7d32;font-weight:700;">Add your first product!</a></p>
                </div>
            <?php else: ?>
                <div class="produits-grid">
                    <?php foreach ($produits as $p): ?>
                    <div class="produit-card">
                        <div class="produit-img">
                            <?php if (!empty($p['image'])): ?>
                                <img src="images/<?php echo htmlspecialchars($p['image']); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
                            <?php else: ?>
                                <i class="fas fa-carrot"></i>
                            <?php endif; ?>
                        </div>
                        <div class="produit-body">
                            <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                            <p class="prix"><?php echo number_format($p['price'], 0); ?> FCFA</p>
                            <div class="produit-actions">
                                <a href="edit_produit.php?id=<?php echo $p['id']; ?>" class="btn-edit">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form method="POST" action="supprimer_produit.php" style="flex:1;">
                                    <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                    <button type="submit" class="btn-delete" style="width:100%;"
                                            onclick="return confirm('Delete this product?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="section-header">
                <h2><i class="fas fa-shopping-bag"></i> Recent Orders</h2>
                <a href="commandes_producteur.php" style="color:#2e7d32;font-weight:600;text-decoration:none;font-size:14px;">
                    See all <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <div class="commandes-table">
                <?php if (empty($commandes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No orders yet</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Client</th>
                                <th>Total</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandes as $c): ?>
                            <tr>
                                <td><strong>#<?php echo $c['id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($c['client_name']); ?></td>
                                <td><?php echo number_format($c['total'], 0); ?> FCFA</td>
                                <td><?php echo date('d/m/Y', strtotime($c['created_at'])); ?></td>
                                <td>
                                    <span class="statut-badge" style="background:<?php echo statutColor($c['statut']); ?>;">
                                        <?php echo ucfirst($c['statut']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

        </div>
    </main>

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
