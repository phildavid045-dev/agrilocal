<?php
// header.php — Header commun pour toutes les pages
$page_title  = $page_title ?? 'AgriLocal';
$active_page = $active_page ?? '';
$base_path   = $base_path ?? '';

$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) $cart_count += $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> – AgriLocal</title>
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/styles.css">
</head>
<body>

<header>
    <div class="container header-content">
        <div class="logo">
            <i class="fas fa-leaf"></i>
            <span>AgriLocal</span>
        </div>

        <nav id="main-nav">
            <ul>
                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'producteur'): ?>
                    <li><a href="producteur.php" class="<?php echo $active_page === 'dashboard' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                     <li><a href="avis_producteur.php" class="<?php echo $active_page === 'reviews' ? 'active' : ''; ?>"> Reviews</a></li>
                    <li><a href="commandes_producteur.php" class="<?php echo $active_page === 'orders' ? 'active' : ''; ?>"><i class="fas fa-shopping-bag"></i> Orders</a></li>
                    <li><a href="add_produit.php" class="<?php echo $active_page === 'add_product' ? 'active' : ''; ?>"><i class="fas fa-plus"></i> Add Product</a></li>
                     <li><a href="stats_producteur.php" class="<?php echo $active_page === 'stats_producteur' ? 'active' : ''; ?>"><i class="fas fa-plus"></i> Statistics</a></li>
                       <li><a href="carte_producteurs.php" class="<?php echo $active_page === 'producers' ? 'active' : ''; ?>"><i class="fas fa-plus"></i> localisation</a></li>
                <?php elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <li><a href="admin.php" class="<?php echo $active_page === 'admin' ? 'active' : ''; ?>"><i class="fas fa-shield-alt"></i> Admin Panel</a></li>
                    <li><a href="index.php"><i class="fas fa-store"></i> View Site</a></li>
                <?php else: ?>
                    <li><a href="index.php" class="<?php echo $active_page === 'home' ? 'active' : ''; ?>">Home</a></li>
                    <li><a href="nos_producteurs.php" class="<?php echo $active_page === 'producers' ? 'active' : ''; ?>">Producers</a></li>
                    <li><a href="cart.php" class="<?php echo $active_page === 'cart' ? 'active' : ''; ?>">Cart</a></li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="mes_commandes.php" class="<?php echo $active_page === 'orders' ? 'active' : ''; ?>">My Orders</a></li>
                    <?php else: ?>
                        <li><a href="login.php" class="<?php echo $active_page === 'login' ? 'active' : ''; ?>">Login</a></li>
                        <li><a href="register.php" class="<?php echo $active_page === 'register' ? 'active' : ''; ?>">Register</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="header-right">
            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="user-menu">
                <div class="user-trigger" id="user-trigger">
                    <?php if (!empty($_SESSION['user_photo'] ?? '')): ?>
                        <img src="<?php echo htmlspecialchars($_SESSION['user_photo']); ?>"
                             style="width:30px;height:30px;border-radius:50%;object-fit:cover;border:2px solid #ffcc00;">
                    <?php else: ?>
                        <i class="fas fa-user-circle"></i>
                    <?php endif; ?>
                    <span class="user-name-header"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="user-dropdown" id="user-dropdown">
                    <?php if ($_SESSION['user_role'] === 'client'): ?>
                        <a href="profil.php"><i class="fas fa-user"></i> My Profile</a>
                        <a href="mes_commandes.php"><i class="fas fa-box"></i> My Orders</a>
                    <?php elseif ($_SESSION['user_role'] === 'producteur'): ?>
                        <a href="producteur.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                        <a href="edit_profil.php"><i class="fas fa-edit"></i> Edit Profile</a>
                    <?php elseif ($_SESSION['user_role'] === 'admin'): ?>
                        <a href="admin.php"><i class="fas fa-shield-alt"></i> Admin Panel</a>
                    <?php endif; ?>
                    <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'client'): ?>
            <div class="cart-icon">
                <a href="cart.php" style="color:white;text-decoration:none;">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count"><?php echo $cart_count; ?></span>
                </a>
            </div>
            <?php endif; ?>

            <button class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
     <script src="assets/js/script.js">
    </script>
</header>
