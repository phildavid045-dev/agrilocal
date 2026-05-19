<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'producteur') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken($_POST['csrf_token'] ?? '');
    $conn = getDBConnection();

    $name     = trim($_POST['name'] ?? '');
    $price    = floatval($_POST['price'] ?? 0);
    $stock    = intval($_POST['stock'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($name))     $errors[] = "Product name is required.";
    if ($price <= 0)      $errors[] = "Price must be greater than 0.";
    if (empty($category)) $errors[] = "Category is required.";

    $image = '';
    if (!empty($_FILES['image']['name'])) {
        $allowed  = ['image/jpeg', 'image/png', 'image/webp'];
        $max_size = 2 * 1024 * 1024;

        if (!in_array($_FILES['image']['type'], $allowed)) {
            $errors[] = "Image format not supported. Use JPG, PNG or WEBP.";
        } elseif ($_FILES['image']['size'] > $max_size) {
            $errors[] = "Image must be under 2MB.";
        } else {
            $ext      = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = 'prod_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], 'images/' . $filename)) {
                $image = $filename;
            } else {
                $errors[] = "Image upload failed. Check folder permissions.";
            }
        }
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO products (name, price, category, description, image, producteur_id, stock) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sdsssii", $name, $price, $category, $description, $image, $user_id, $stock);
        $stmt->execute();
        $stmt->close();
        $conn->close();
        header('Location: producteur.php?success=product_added');
        exit;
    }

    $conn->close();
}
$page_title = 'Add product';
$active_page = 'add_product';
require_once 'header.php';
?>
 <link rel="stylesheet" href="assets/css/add_produit.css">
    <main class="container">
        <a href="producteur.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>

        <div class="form-card">
            <h1><i class="fas fa-plus-circle"></i> Add a Product</h1>

            <?php if (!empty($errors)): ?>
                <div class="alert-error">
                    <?php foreach ($errors as $e): ?>
                        <div><i class="fas fa-exclamation-circle"></i> <?php echo $e; ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="add_produit.php" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFTOKEN(); ?>">
                <div class="form-group">
                    <label>Product Name *</label>
                    <input type="text" name="name" placeholder="Ex: Fresh Tomatoes"
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label>Price (FCFA) *</label>
                    <input type="number" name="price" placeholder="Ex: 500" min="1"
                           value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label>Stock (quantity available) *</label>
                    <input type="number" name="stock" placeholder="Ex: 50" min="0"
                           value="<?php echo htmlspecialchars($_POST['stock'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" required>
                        <option value="">-- Select a category --</option>
                        <option value="vegetables" <?php echo (($_POST['category'] ?? '') === 'vegetables') ? 'selected' : ''; ?>>Vegetables</option>
                        <option value="fruits"     <?php echo (($_POST['category'] ?? '') === 'fruits')     ? 'selected' : ''; ?>>Fruits</option>
                        <option value="nuts"       <?php echo (($_POST['category'] ?? '') === 'nuts')       ? 'selected' : ''; ?>>Nuts</option>
                        <option value="juices"     <?php echo (($_POST['category'] ?? '') === 'juices')     ? 'selected' : ''; ?>>Juices</option>
                        <option value="eggs"       <?php echo (($_POST['category'] ?? '') === 'eggs')       ? 'selected' : ''; ?>>Eggs</option>
                        <option value="healthy"    <?php echo (($_POST['category'] ?? '') === 'healthy')    ? 'selected' : ''; ?>>Healthy</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" placeholder="Describe your product..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Product Image</label>
                    <div class="image-upload" onclick="document.getElementById('image-input').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to upload an image</p>
                        <p style="font-size:12px;color:#bbb;">JPG, PNG, WEBP — Max 2MB</p>
                        <input type="file" id="image-input" name="image" accept="image/*"
                               onchange="previewImage(this)">
                        <img id="preview" src="" alt="Preview">
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-plus"></i> Add Product
                </button>
            </form>
        </div>
    </main>

    <footer>
        <div class="container">
            <p class="copyright">&copy; 2026 AgriLocal</p>
        </div>
    </footer>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>

