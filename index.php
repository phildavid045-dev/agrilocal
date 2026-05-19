<?php
session_start();
require_once 'config/config.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'producteur') {
        header('Location: producteur.php'); exit;
    }
}

$conn = getDBConnection();

$producteurs_result = $conn->query("SELECT id, name FROM users WHERE role = 'producteur' ORDER BY name");
$producteurs_list   = $producteurs_result->fetch_all(MYSQLI_ASSOC);

$search        = trim($_GET['search']       ?? '');
$category      = trim($_GET['category']     ?? '');
$prix_min      = $_GET['prix_min']          ?? '';
$prix_max      = $_GET['prix_max']          ?? '';
$producteur_id = intval($_GET['producteur'] ?? 0);
$tri           = $_GET['tri']               ?? 'name';

$products_per_page = 8;
$page   = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $products_per_page;

$tris = [
    'name'       => 'p.name ASC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
];
$order_by = $tris[$tri] ?? 'p.name ASC';

$sql       = "SELECT p.*, u.name as producteur_name FROM products p LEFT JOIN users u ON u.id = p.producteur_id WHERE 1=1";
$sql_count = "SELECT COUNT(*) as total FROM products p LEFT JOIN users u ON u.id = p.producteur_id WHERE 1=1";
$params = [];
$types  = "";

if (!empty($search)) {
    $sql       .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $sql_count .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $t = "%$search%";
    $params[] = $t; $params[] = $t;
    $types .= "ss";
}

if (!empty($category)) {
    $sql       .= " AND p.category = ?";
    $sql_count .= " AND p.category = ?";
    $params[] = $category;
    $types .= "s";
}

if ($prix_min !== '') {
    $sql       .= " AND p.price >= ?";
    $sql_count .= " AND p.price >= ?";
    $params[] = floatval($prix_min);
    $types .= "d";
}

if ($prix_max !== '') {
    $sql       .= " AND p.price <= ?";
    $sql_count .= " AND p.price <= ?";
    $params[] = floatval($prix_max);
    $types .= "d";
}

if ($producteur_id > 0) {
    $sql       .= " AND p.producteur_id = ?";
    $sql_count .= " AND p.producteur_id = ?";
    $params[] = $producteur_id;
    $types .= "i";
}

$sql .= " ORDER BY $order_by LIMIT ? OFFSET ?";

if (!empty($params)) {
    $stmt = $conn->prepare($sql_count);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $total_products = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    $p2 = array_merge($params, [$products_per_page, $offset]);
    $t2 = $types . "ii";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($t2, ...$p2);
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $total_products = $conn->query("SELECT COUNT(*) as total FROM products")->fetch_assoc()['total'];
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $products_per_page, $offset);
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$total_pages = ceil($total_products / $products_per_page);
$conn->close();

$url_params = http_build_query(array_filter([
    'search'     => $search,
    'category'   => $category,
    'prix_min'   => $prix_min,
    'prix_max'   => $prix_max,
    'producteur' => $producteur_id ?: '',
    'tri'        => $tri !== 'name' ? $tri : '',
]));

$page_title  = 'Shop';
$active_page = 'home';
require_once 'header.php';
?>

<style>
.advanced-filters {
    background: white;
    border-radius: 14px;
    padding: 18px 22px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    margin-bottom: 22px;
}
.filters-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
    margin-bottom: 0;
}
.filters-header h3 {
    font-size: 15px;
    font-weight: 700;
    color: #2e7d32;
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
}
.filters-body {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 14px;
    align-items: end;
    margin-top: 18px;
}
.filter-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #555;
    margin-bottom: 6px;
}
.filter-group input,
.filter-group select {
    width: 100%;
    padding: 9px 12px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
    transition: border-color 0.3s;
    background: white;
}
.filter-group input:focus,
.filter-group select:focus { border-color: #2e7d32; }
.price-range { display: flex; gap: 8px; align-items: center; }
.price-range input { flex: 1; }
.price-range span { color: #aaa; font-size: 13px; flex-shrink: 0; }
.filter-actions { display: flex; gap: 8px; align-items: flex-end; }
.btn-filter {
    padding: 10px 18px;
    background: #2e7d32;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}
.btn-filter:hover { background: #1b5e20; }
.btn-reset-filter {
    padding: 10px 14px;
    background: #f5f5f5;
    color: #666;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
    transition: background 0.2s;
}
.btn-reset-filter:hover { background: #eee; }
.active-filters { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
.filter-tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #e8f5e9;
    color: #2e7d32;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
}
.pagination {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin: 30px 0;
    flex-wrap: wrap;
}
.pagination a {
    padding: 8px 14px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 700;
    border: 2px solid #2e7d32;
    font-size: 14px;
    transition: all 0.2s;
}
.pagination a.active { background: #2e7d32; color: white; }
.pagination a:not(.active) { background: white; color: #2e7d32; }
.pagination a:not(.active):hover { background: #f1f8e9; }
@media (max-width: 768px) {
    .filters-body { grid-template-columns: 1fr; }
    .filter-actions { flex-direction: column; }
    .btn-filter, .btn-reset-filter { width: 100%; justify-content: center; }
}
</style>

<section class="hero">
    <div class="container">
        <h1>Shop Our Organic Products</h1>
        <div class="category-badges">
            <a href="index.php" class="badge <?php echo empty($category) ? 'active' : ''; ?>">All</a>
            <a href="index.php?category=vegetables" class="badge <?php echo $category === 'vegetables' ? 'active' : ''; ?>">Vegetables</a>
            <a href="index.php?category=fruits"     class="badge <?php echo $category === 'fruits'     ? 'active' : ''; ?>">Fruits</a>
            <a href="index.php?category=nuts"       class="badge <?php echo $category === 'nuts'       ? 'active' : ''; ?>">Nuts</a>
            <a href="index.php?category=juices"     class="badge <?php echo $category === 'juices'     ? 'active' : ''; ?>">Juices</a>
            <a href="index.php?category=eggs"       class="badge <?php echo $category === 'eggs'       ? 'active' : ''; ?>">Eggs</a>
            <a href="index.php?category=healthy"    class="badge <?php echo $category === 'healthy'    ? 'active' : ''; ?>">Healthy</a>
        </div>
    </div>
</section>

<main class="container">
    <h2 class="section-title">Our Products</h2>
    <p class="catalogue-count"><?php echo $total_products; ?> product<?php echo $total_products > 1 ? 's' : ''; ?></p>

    <div class="catalogue-search">
        <form method="GET" action="index.php">
            <?php if (!empty($category)): ?>
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
            <?php endif; ?>
            <input type="text" name="search" placeholder="Search products..."
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit"><i class="fas fa-search"></i> Search</button>
        </form>
    </div>

    <div class="advanced-filters">
        <div class="filters-header" onclick="toggleFilters()">
            <h3><i class="fas fa-sliders-h"></i> Advanced Filters</h3>
            <i class="fas fa-chevron-down" id="filter-icon"></i>
        </div>
        <form method="GET" action="index.php" id="filters-body" class="filters-body" style="display:none;">
            <?php if (!empty($search)):   ?><input type="hidden" name="search"   value="<?php echo htmlspecialchars($search); ?>"><?php endif; ?>
            <?php if (!empty($category)): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>"><?php endif; ?>

            <div class="filter-group">
                <label><i class="fas fa-coins"></i> Price (FCFA)</label>
                <div class="price-range">
                    <input type="number" name="prix_min" placeholder="Min" value="<?php echo htmlspecialchars($prix_min); ?>" min="0">
                    <span>—</span>
                    <input type="number" name="prix_max" placeholder="Max" value="<?php echo htmlspecialchars($prix_max); ?>" min="0">
                </div>
            </div>

            <div class="filter-group">
                <label><i class="fas fa-tractor"></i> Producer</label>
                <select name="producteur">
                    <option value="0">All producers</option>
                    <?php foreach ($producteurs_list as $p): ?>
                        <option value="<?php echo $p['id']; ?>" <?php echo $producteur_id === $p['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($p['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label><i class="fas fa-sort"></i> Sort by</label>
                <select name="tri">
                    <option value="name"       <?php echo $tri === 'name'       ? 'selected' : ''; ?>>Name (A-Z)</option>
                    <option value="price_asc"  <?php echo $tri === 'price_asc'  ? 'selected' : ''; ?>>Price (Low to High)</option>
                    <option value="price_desc" <?php echo $tri === 'price_desc' ? 'selected' : ''; ?>>Price (High to Low)</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-filter">
                    <i class="fas fa-filter"></i> Apply
                </button>
                <a href="index.php" class="btn-reset-filter">
                    <i class="fas fa-times"></i> Reset
                </a>
            </div>
        </form>
    </div>

    <?php if (!empty($search) || !empty($category) || $prix_min !== '' || $prix_max !== '' || $producteur_id > 0 || $tri !== 'name'): ?>
    <div class="active-filters">
        <?php if (!empty($search)): ?>
            <span class="filter-tag"><i class="fas fa-search"></i> "<?php echo htmlspecialchars($search); ?>"</span>
        <?php endif; ?>
        <?php if (!empty($category)): ?>
            <span class="filter-tag"><i class="fas fa-tag"></i> <?php echo ucfirst($category); ?></span>
        <?php endif; ?>
        <?php if ($prix_min !== ''): ?>
            <span class="filter-tag"><i class="fas fa-coins"></i> Min: <?php echo number_format($prix_min, 0); ?> FCFA</span>
        <?php endif; ?>
        <?php if ($prix_max !== ''): ?>
            <span class="filter-tag"><i class="fas fa-coins"></i> Max: <?php echo number_format($prix_max, 0); ?> FCFA</span>
        <?php endif; ?>
        <?php if ($producteur_id > 0):
            $prod_name = array_column($producteurs_list, 'name', 'id')[$producteur_id] ?? ''; ?>
            <span class="filter-tag"><i class="fas fa-tractor"></i> <?php echo htmlspecialchars($prod_name); ?></span>
        <?php endif; ?>
        <a href="index.php" style="color:#e53935;font-size:13px;font-weight:600;text-decoration:none;">
            <i class="fas fa-times-circle"></i> Clear all
        </a>
    </div>
    <?php endif; ?>

    <div class="products-grid">
        <?php if (!empty($products)): ?>
            <?php foreach ($products as $product): ?>
            <div class="product-card">
                <div class="product-img">
                    <?php if (!empty($product['image'])): ?>
                        <img src="images/<?php echo htmlspecialchars($product['image']); ?>"
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                        <i class="fas <?php echo getProductIcon($product['category']); ?>"></i>
                    <?php endif; ?>
                    <span class="organic-badge">ORGANIC</span>
                </div>
                <div class="product-info">
                    <h3>
                        <a href="product_detail.php?id=<?php echo $product['id']; ?>"
                           style="color:#2e7d32;text-decoration:none;">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </a>
                    </h3>
                    <p class="product-description">
                        <?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 50)); ?>...
                    </p>
                    <div class="price"><?php echo number_format($product['price'], 0); ?> FCFA</div>
                    <div class="rating">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i>
                        <i class="fas fa-star"></i><i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>

                    <?php if ($product['stock'] <= 0): ?>
                        <button class="add-to-cart" disabled style="background:#ccc;cursor:not-allowed;opacity:0.7;">
                            <i class="fas fa-times-circle"></i> Out of Stock
                        </button>
                    <?php else: ?>
                        <?php if ($product['stock'] <= 3): ?>
                            <p style="color:#ff9800;font-size:12px;font-weight:700;margin-bottom:6px;">
                                <i class="fas fa-exclamation-triangle"></i> Only <?php echo $product['stock']; ?> left!
                            </p>
                        <?php endif; ?>
                        <form method="POST" action="cart_action.php">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <input type="hidden" name="action" value="add">
                            <button type="submit" class="add-to-cart">
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="grid-column:1/-1;text-align:center;padding:40px;color:#888;">
                <i class="fas fa-search" style="font-size:40px;color:#ddd;margin-bottom:16px;display:block;"></i>
                <p>No products found.</p>
                <a href="index.php" style="color:#2e7d32;font-weight:600;text-decoration:none;">View all products</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page-1; ?>&<?php echo $url_params; ?>">&larr; Prev</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&<?php echo $url_params; ?>" class="<?php echo $i === $page ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page+1; ?>&<?php echo $url_params; ?>">Next &rarr;</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</main>

<script src="assets/js/script.js"></script>
<script>
function toggleFilters() {
    const body = document.getElementById('filters-body');
    const icon = document.getElementById('filter-icon');
    if (body.style.display === 'none') {
        body.style.display = 'grid';
        icon.classList.replace('fa-chevron-down', 'fa-chevron-up');
    } else {
        body.style.display = 'none';
        icon.classList.replace('fa-chevron-up', 'fa-chevron-down');
    }
}
<?php if ($prix_min !== '' || $prix_max !== '' || $producteur_id > 0 || $tri !== 'name'): ?>
toggleFilters();
<?php endif; ?>
</script>

<?php require_once 'footer.php'; ?>