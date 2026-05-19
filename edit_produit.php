<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'producteur') {
    header('Location: login.php');
    exit;
}

$conn       = getDBConnection();
$user_id    = $_SESSION['user_id'];
$product_id = intval($_GET['id'] ?? $_POST['product_id'] ?? 0);
$errors     = [];

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND producteur_id = ?");
$stmt->bind_param("ii", $product_id, $user_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    header('Location: producteur.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken($_POST['csrf_token'] ?? '');
    $name        = trim($_POST['name'] ?? '');
    $price       = floatval($_POST['price'] ?? 0);
     $stock    = intval($_POST['stock'] ?? 0);
    $category    = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($name))     $errors[] = "Product name is required.";
    if ($price <= 0)      $errors[] = "Price must be greater than 0.";
    if (empty($category)) $errors[] = "Category is required.";

    $image = $product['image'];
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($_FILES['image']['type'], $allowed)) {
            $errors[] = "Image format not supported.";
        } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
            $errors[] = "Image must be under 2MB.";
        } else {
            if (!empty($product['image']) && file_exists('images/' . $product['image'])) {
                unlink('images/' . $product['image']);
            }
            $ext      = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = 'prod_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], 'images/' . $filename)) {
                $image = $filename;
            }
        }
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE products SET name=?, price=?, category=?, description=?, image=?, stock=? WHERE id=? AND producteur_id=?");
        $stmt->bind_param("sdsssiii", $name, $price, $category, $description, $image, $stock, $product_id, $user_id,);
        $stmt->execute();
        $stmt->close();
        $conn->close();
        header('Location: producteur.php?success=product_updated');
        exit;
    }
}

$page_title = 'shop';
$active_page = 'home';
require_once 'header.php';

$conn->close();
?>
<link rel="stylesheet" href="assets/css/edit_produit.css">
    <main class="container">
        <a href="producteur.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

        <div class="form-card">
            <h1><i class="fas fa-edit"></i> Edit Product</h1>

            <?php if (!empty($errors)): ?>
                <div class="alert-error">
                    <?php foreach ($errors as $e): ?><div><?php echo $e; ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="edit_produit.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFTOKEN(); ?>">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">

                <div class="form-group">
                    <label>Product Name *</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Price (FCFA) *</label>
                    <input type="number" name="price" value="<?php echo $product['price']; ?>" min="1" required>
                </div>
                 <div class="form-group">
                    <label>Stock (quantity available) *</label>
                    <input type="number" name="stock" placeholder="Ex: 50" min="0"
                           value="<?php echo htmlspecialchars($_POST['stock'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" required>
                        <option value="">-- Select --</option>
                        <?php foreach (['vegetables','fruits','nuts','juices','eggs','healthy'] as $cat): ?>
                        <option value="<?php echo $cat; ?>" <?php echo ($product['category'] === $cat) ? 'selected' : ''; ?>>
                            <?php echo ucfirst($cat); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Product Image</label>
                    <?php if (!empty($product['image'])): ?>
                        <div class="current-image">
                            <p style="font-size:13px;color:#888;margin-bottom:6px;">Current image:</p>
                            <img src="images/<?php echo htmlspecialchars($product['image']); ?>">
                        </div>
                    <?php endif; ?>
                    <div class="image-upload" onclick="document.getElementById('image-input').click()">
                        <i class="fas fa-cloud-upload-alt" style="font-size:28px;color:#a5d6a7;"></i>
                        <p style="color:#888;font-size:13px;margin-top:6px;">Click to change image</p>
                        <input type="file" id="image-input" name="image" accept="image/*" onchange="previewImage(this)">
                        <img id="preview" src="" alt="Preview">
                    </div>
                </div>

                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Save Changes</button>
            </form>
        </div>
    </main>

    <footer><div class="container"><p class="copyright">&copy; 2026 AgriLocal</p></div></footer>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => { preview.src = e.target.result; preview.style.display = 'block'; };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>