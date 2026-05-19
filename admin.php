<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$conn    = getDBConnection();
$user_id = $_SESSION['user_id'];

if (isset($_GET['toggle_user'])) {
    $target_id = intval($_GET['toggle_user']);
    $stmt = $conn->prepare("SELECT statut FROM users WHERE id = ?");
    $stmt->bind_param("i", $target_id);
    $stmt->execute();
    $target = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($target) {
        $new_statut = ($target['statut'] === 'actif') ? 'bloque' : 'actif';
        $stmt = $conn->prepare("UPDATE users SET statut = ? WHERE id = ?");
        $stmt->bind_param("si", $new_statut, $target_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: admin.php?tab=users&success=1');
    exit;
}

if (isset($_GET['delete_user'])) {
    $target_id = intval($_GET['delete_user']);
    if ($target_id !== $user_id) { 
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $stmt->bind_param("i", $target_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: admin.php?tab=users&success=1');
    exit;
}

if (isset($_GET['delete_product'])) {
    $product_id = intval($_GET['delete_product']);
    $stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($p && !empty($p['image']) && file_exists('images/' . $p['image'])) {
        unlink('images/' . $p['image']);
    }
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $stmt->close();
    header('Location: admin.php?tab=products&success=1');
    exit;
}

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
    header('Location: admin.php?tab=orders&success=1');
    exit;
}

if (isset($_GET['delete_review'])){
    $review_id = intval($_GET['delete_review']);
    $stmt = $conn->prepare("DELETE FROM avis WHERE id = ?");
    $stmt->bind_param("i", $review_id);
    $stmt->execute();
    $stmt->close();
    header('Location: admin.php?tab=orders&success=1');
    exit;
}

$stats = [];

$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'client'");
$stats['clients'] = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'producteur'");
$stats['producteurs'] = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total FROM products");
$stats['produits'] = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total, COALESCE(SUM(total),0) as chiffre FROM commandes");
$row = $result->fetch_assoc();
$stats['commandes']      = $row['total'];
$stats['chiffre_affaires'] = $row['chiffre'];

$result = $conn->query("SELECT COUNT(*) as total FROM commandes WHERE statut = 'pending'");
$stats['pending'] = $result->fetch_assoc()['total'];

$tab = $_GET['tab'] ?? 'dashboard';

$users     = [];
$products  = [];
$commandes = [];

if ($tab === 'users') {
    $result = $conn->query("SELECT id, name, email, role, photo, created_at, COALESCE(statut,'actif') as statut FROM users WHERE role != 'admin' ORDER BY created_at DESC");
    $users  = $result->fetch_all(MYSQLI_ASSOC);
}

if ($tab === 'products') {
    $result   = $conn->query("SELECT p.*, u.name as producteur_name FROM products p LEFT JOIN users u ON u.id = p.producteur_id ORDER BY p.id DESC");
    $products = $result->fetch_all(MYSQLI_ASSOC);
}

if ($tab === 'orders') {
    $result    = $conn->query("SELECT c.*, u.name as client_name FROM commandes c JOIN users u ON u.id = c.user_id ORDER BY c.created_at DESC");
    $commandes = $result->fetch_all(MYSQLI_ASSOC);
}

$avis = [];
if ($tab === 'reviews') {
    $result = $conn->query("
    SELECT a.*, u.name as client_name, p.name as product_name,
        prod.name as producteur_name
    FROM avis a
    JOIN users u on u.id = a.user_id
    JOIN products p ON p.id = a.product_id 
    LEFT JOIN users prod ON prod.id = p.producteur_id
    ORDER BY a.created_at DESC
    ");
    $avis = $result->fetch_all(MYSQLI_ASSOC);
}

$top_produits = [];
if ($tab === 'dashboard') {
    $result = $conn->query("
        SELECT cd.product_name, SUM(cd.quantity) as total_qty, SUM(cd.price * cd.quantity) as total_revenue
        FROM commande_details cd
        GROUP BY cd.product_name
        ORDER BY total_qty DESC
        LIMIT 5
    ");
    $top_produits = $result->fetch_all(MYSQLI_ASSOC);

    $result = $conn->query("SELECT c.*, u.name as client_name FROM commandes c JOIN users u ON u.id = c.user_id ORDER BY c.created_at DESC LIMIT 5");
    $dernieres_commandes = $result->fetch_all(MYSQLI_ASSOC);
}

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
$page_title = 'Admin';
$active_page = 'admin';
require_once 'header.php';
?>
<link rel="stylesheet" href="assets/css/admin.css">
    <div class="admin-layout">
        <aside class="sidebar">
            <div class="sidebar-title">Navigation</div>

            <a href="admin.php?tab=dashboard" class="sidebar-link <?php echo $tab === 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-chart-pie"></i> Dashboard
            </a>
            <a href="admin.php?tab=users" class="sidebar-link <?php echo $tab === 'users' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> Users
                <span class="sidebar-badge"><?php echo $stats['clients'] + $stats['producteurs']; ?></span>
            </a>
            <a href="admin.php?tab=products" class="sidebar-link <?php echo $tab === 'products' ? 'active' : ''; ?>">
                <i class="fas fa-box"></i> Products
                <span class="sidebar-badge"><?php echo $stats['produits']; ?></span>
            </a>
             <a href="admin.php?tab=reviews" class="sidebar-link <?php echo $tab === 'reviews' ? 'active' : ''; ?>">
                <i class="fas fa-star"></i> Reviews
            </a>
            <a href="admin.php?tab=orders" class="sidebar-link <?php echo $tab === 'orders' ? 'active' : ''; ?>">
                <i class="fas fa-shopping-bag"></i> Orders
                <?php if ($stats['pending'] > 0): ?>
                    <span class="sidebar-badge"><?php echo $stats['pending']; ?></span>
                <?php endif; ?>
            </a>

            <hr class="sidebar-divider">

            <div class="sidebar-title">Quick Links</div>
            <a href="index.php" class="sidebar-link">
                <i class="fas fa-store"></i> View Shop
            </a>
            <a href="logout.php" class="sidebar-link">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </aside>

        <main class="admin-content">

            <?php if (isset($_GET['success'])): ?>
                <div class="alert-success"><i class="fas fa-check-circle"></i> Action completed successfully!</div>
            <?php endif; ?>

            <?php if ($tab === 'dashboard'): ?>
            <div class="page-header">
                <h1><i class="fas fa-chart-pie"></i> Dashboard</h1>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                    <div>
                        <span class="stat-num"><?php echo $stats['clients']; ?></span>
                        <span class="stat-lbl">Clients</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-tractor"></i></div>
                    <div>
                        <span class="stat-num"><?php echo $stats['producteurs']; ?></span>
                        <span class="stat-lbl">Producers</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-box"></i></div>
                    <div>
                        <span class="stat-num"><?php echo $stats['produits']; ?></span>
                        <span class="stat-lbl">Products</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-shopping-bag"></i></div>
                    <div>
                        <span class="stat-num"><?php echo $stats['commandes']; ?></span>
                        <span class="stat-lbl">Orders</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-coins"></i></div>
                    <div>
                        <span class="stat-num" style="font-size:18px;"><?php echo number_format($stats['chiffre_affaires'], 0); ?></span>
                        <span class="stat-lbl">FCFA Revenue</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red"><i class="fas fa-clock"></i></div>
                    <div>
                        <span class="stat-num"><?php echo $stats['pending']; ?></span>
                        <span class="stat-lbl">Pending Orders</span>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;flex-wrap:wrap;">
                <div class="table-card">
                    <div class="table-card-header">
                        <h2><i class="fas fa-star"></i> Top Products</h2>
                    </div>
                    <?php if (empty($top_produits)): ?>
                        <div class="empty-state"><i class="fas fa-box-open"></i><p>No sales yet</p></div>
                    <?php else: ?>
                        <?php foreach ($top_produits as $i => $tp): ?>
                        <div class="top-produit">
                            <span class="rank"><?php echo $i + 1; ?></span>
                            <span class="name"><?php echo htmlspecialchars($tp['product_name']); ?></span>
                            <span class="qty"><?php echo $tp['total_qty']; ?> sold</span>
                            <span class="revenue"><?php echo number_format($tp['total_revenue'], 0); ?> FCFA</span>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="table-card">
                    <div class="table-card-header">
                        <h2><i class="fas fa-clock"></i> Latest Orders</h2>
                        <a href="admin.php?tab=orders" style="color:#2e7d32;font-size:13px;font-weight:600;text-decoration:none;">See all</a>
                    </div>
                    <?php if (empty($dernieres_commandes)): ?>
                        <div class="empty-state"><i class="fas fa-inbox"></i><p>No orders yet</p></div>
                    <?php else: ?>
                            <div style="overflow-x:auto;">
                        <table>
                            <thead>
                                <tr><th>#</th><th>Client</th><th>Total</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dernieres_commandes as $c): ?>
                                <tr>
                                    <td><strong>#<?php echo $c['id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($c['client_name']); ?></td>
                                    <td><?php echo number_format($c['total'], 0); ?> FCFA</td>
                                    <td><span class="statut-badge" style="background:<?php echo statutColor($c['statut']); ?>;"><?php echo ucfirst($c['statut']); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                             </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php elseif ($tab === 'users'): ?>
            <div class="page-header">
                <h1><i class="fas fa-users"></i> Users Management</h1>
            </div>

            <div class="table-card">
                <div class="table-card-header">
                    <h2><i class="fas fa-list"></i> All Users</h2>
                </div>
                <?php if (empty($users)): ?>
                    <div class="empty-state"><i class="fas fa-users"></i><p>No users yet</p></div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="user-mini">
                                    <div class="mini-avatar">
                                        <?php if (!empty($u['photo'])): ?>
                                            <img src="<?php echo htmlspecialchars($u['photo']); ?>">
                                        <?php else: ?>
                                            <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="mini-name"><?php echo htmlspecialchars($u['name']); ?></div>
                                        <div class="mini-email"><?php echo htmlspecialchars($u['email']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="role-badge <?php echo $u['role']; ?>"><?php echo ucfirst($u['role']); ?></span></td>
                            <td>
                                <span class="user-statut-badge <?php echo $u['statut']; ?>">
                                    <?php echo ucfirst($u['statut']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                            <td style="display:flex;gap:6px;flex-wrap:wrap;">
                                <a href="admin.php?toggle_user=<?php echo $u['id']; ?>&tab=users"
                                   class="btn-action <?php echo $u['statut'] === 'bloque' ? 'btn-unblock' : 'btn-block'; ?>"
                                   onclick="return confirm('<?php echo $u['statut'] === 'bloque' ? 'Unblock' : 'Block'; ?> this user?')">
                                    <i class="fas fa-<?php echo $u['statut'] === 'bloque' ? 'unlock' : 'ban'; ?>"></i>
                                    <?php echo $u['statut'] === 'bloque' ? 'Unblock' : 'Block'; ?>
                                </a>
                                <a href="admin.php?delete_user=<?php echo $u['id']; ?>&tab=users"
                                   class="btn-action btn-danger"
                                   onclick="return confirm('Delete this user permanently?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                                        </div>
                <?php endif; ?>
            </div>

            <?php elseif ($tab === 'products'): ?>
            <div class="page-header">
                <h1><i class="fas fa-box"></i> Products Management</h1>
            </div>

            <div class="table-card">
                <div class="table-card-header">
                    <h2><i class="fas fa-list"></i> All Products</h2>
                </div>
                <?php if (empty($products)): ?>
                    <div class="empty-state"><i class="fas fa-box-open"></i><p>No products yet</p></div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr><th>Product</th><th>Category</th><th>Price</th><th>Producer</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <?php if (!empty($p['image'])): ?>
                                        <img src="images/<?php echo htmlspecialchars($p['image']); ?>"
                                             style="width:40px;height:40px;border-radius:8px;object-fit:cover;">
                                    <?php else: ?>
                                        <div style="width:40px;height:40px;border-radius:8px;background:#f1f8e9;display:flex;align-items:center;justify-content:center;color:#a5d6a7;">
                                            <i class="fas fa-carrot"></i>
                                        </div>
                                    <?php endif; ?>
                                    <span style="font-weight:600;"><?php echo htmlspecialchars($p['name']); ?></span>
                                </div>
                            </td>
                            <td><?php echo ucfirst($p['category'] ?? 'N/A'); ?></td>
                            <td style="font-weight:700;color:#2e7d32;"><?php echo number_format($p['price'], 0); ?> FCFA</td>
                            <td><?php echo htmlspecialchars($p['producteur_name'] ?? 'N/A'); ?></td>
                            <td>
                                <a href="admin.php?delete_product=<?php echo $p['id']; ?>&tab=products"
                                   class="btn-action btn-danger"
                                   onclick="return confirm('Delete this product?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                                    </div>
                <?php endif; ?>
            </div>

            <?php elseif ($tab === 'orders'): ?>
            <div class="page-header">
                <h1><i class="fas fa-shopping-bag"></i> Orders Management</h1>
            </div>

            <div class="table-card">
                <div class="table-card-header">
                    <h2><i class="fas fa-list"></i> All Orders</h2>
                </div>
                <?php if (empty($commandes)): ?>
                    <div class="empty-state"><i class="fas fa-inbox"></i><p>No orders yet</p></div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr><th>Order</th><th>Client</th><th>Total</th><th>Date</th><th>Status</th><th>Update</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($commandes as $c): ?>
                        <tr>
                            <td><strong>#<?php echo $c['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($c['client_name']); ?></td>
                            <td style="font-weight:700;color:#2e7d32;"><?php echo number_format($c['total'], 0); ?> FCFA</td>
                            <td><?php echo date('d/m/Y H:i', strtotime($c['created_at'])); ?></td>
                            <td>
                                <span class="statut-badge" style="background:<?php echo statutColor($c['statut']); ?>;">
                                    <?php echo ucfirst($c['statut']); ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="admin.php?tab=orders" style="display:flex;gap:6px;align-items:center;">
                                    <input type="hidden" name="commande_id" value="<?php echo $c['id']; ?>">
                                    <select name="statut" class="statut-select">
                                        <option value="pending"   <?php echo $c['statut'] === 'pending'   ? 'selected' : ''; ?>>Pending</option>
                                        <option value="confirm" <?php echo $c['statut'] === 'confirm' ? 'selected' : ''; ?>>Confirm</option>
                                        <option value="delivered" <?php echo $c['statut'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                        <option value="cancel" <?php echo $c['statut'] === 'cancel' ? 'selected' : ''; ?>>Cancel</option>
                                    </select>
                                    <button type="submit" class="btn-update"><i class="fas fa-sync-alt"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                        </div>
                <?php endif; ?>
            </div>

            <?php elseif ($tab === 'reviews'): ?>
                <div class="page-header">
                    <h1><i class="fas-fa-star"></i>Reviews Management</h1>
            </div>
            <div class="table-card">
                <div class="table-card-header">
                    <h2><i class="fas fa-list"></i> All Reviews</h2>
                </div>
                <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Product</th>
                            <th>Producer</th>
                            <th>Rating</th>
                            <th>Comment</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                         <?php foreach ($avis as $a): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($a['client_name']); ?></td>
                                <td><?php echo htmlspecialchars($a['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($a['producteur_name'] ?? 'N/A'); ?></td>
                                <td style="color: #ffcc00; font-size: 16px;">
                                    <?php
                                    $note = intval($a['note']);
                                    echo str_repeat('&#9733;', $note) . str_repeat('&#9734;', 5 - $note);
                                     ?>
                                </td>
                                  <td style="max-width: 200px; font-size: 13px;"><?php echo htmlspecialchars($a['commentaire']); ?></td>
                                  <td><?php echo date('d/m/y', strtotime ($a['created_at'])); ?></td>
                                  <td>
                                    <a href="admin.php?delete_review=<?php echo $a['id']; ?>&tab=reviews"
                                        class="btn-action btn-danger"
                                        onclick="return confirm('Delete this review?')">
                                        <i class="fas fa-trash"></i>Delete
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                    </tbody>
                </table>
                    </div>
                     </div>
            <?php endif; ?>

        </main>
    </div>

    <footer>
        <div class="container">
            <p class="copyright">&copy; 2026 AgriLocal — Admin Panel</p>
        </div>
    </footer>

