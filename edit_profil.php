<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'producteur') {
    header('Location: login.php');
    exit;
}

$conn    = getDBConnection();
$user_id = $_SESSION['user_id'];
$errors  = [];

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken($_POST['csrf_token'] ?? '');
    $action = $_POST['action'] ?? '';

    if ($action === 'update_info') {
        $name        = trim($_POST['name'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $localisation = trim($_POST['localisation'] ?? '');
        $telephone   = trim($_POST['telephone'] ?? '');
        $histoire    = trim($_POST['histoire'] ?? '');
        $philosophie = trim($_POST['philosophie'] ?? '');

        if (empty($name))  $errors[] = "Name is required.";
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))
            $errors[] = "Valid email is required.";

        if (empty($errors)) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->bind_param("si", $email, $user_id);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) $errors[] = "This email is already used.";
            $stmt->close();
        }

        if (empty($errors)) {
           $lat = $_POST['latitude'] ?? null;
            $lng = $_POST['longitude'] ?? null;
            $stmt = $conn->prepare("UPDATE users SET name=?, email=?, localisation=?, telephone=?, histoire=?, philosophie=?, latitude=?, longitude=? WHERE id=?");
            $stmt->bind_param("ssssssddi", $name, $email, $localisation, $telephone, $histoire, $philosophie, $lat, $lng, $user_id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['user_name'] = $name;
            $user['name']        = $name;
            $user['email']       = $email;
            $user['localisation'] = $localisation;
            $user['telephone']   = $telephone;
            $user['histoire']    = $histoire;
            $user['philosophie'] = $philosophie;
            header('Location: producteur.php?success=profil_updated');
            exit;
        }
    }

    if ($action === 'update_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!password_verify($current, $row['password']))
            $errors[] = "Current password is incorrect.";
        if (strlen($new) < 6)
            $errors[] = "New password must be at least 6 characters.";
        if ($new !== $confirm)
            $errors[] = "Passwords do not match.";

        if (empty($errors)) {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed, $user_id);
            $stmt->execute();
            $stmt->close();
            header('Location: producteur.php?success=profil_updated');
            exit;
        }
    }

    if (!empty($_FILES['photo']['name'])) {
        $file    = $_FILES['photo'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];

        if (!in_array($file['type'], $allowed)) {
            $errors[] = "Format not supported.";
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = "Photo must be under 2MB.";
        } else {
            if (!empty($user['photo']) && file_exists($user['photo'])) unlink($user['photo']);
            $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
            $path     = 'uploads/photos/' . $filename;
            if (move_uploaded_file($file['tmp_name'], $path)) {
                $stmt = $conn->prepare("UPDATE users SET photo = ? WHERE id = ?");
                $stmt->bind_param("si", $path, $user_id);
                $stmt->execute();
                $stmt->close();
                $user['photo'] = $path;
                header('Location: producteur.php?success=profil_updated');
                exit;
            }
        }
    }
}
$page_title = 'shop';
$active_page = 'home';
require_once 'header.php';

$conn->close();
?>
<link rel="stylesheet" href="assets/css/edit_profil.css">
    <main class="container">
        <a href="producteur.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>

        <?php if (!empty($errors)): ?>
            <div class="alert-error">
                <?php foreach ($errors as $e): ?>
                    <div><i class="fas fa-exclamation-circle"></i> <?php echo $e; ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="edit-grid">

            <div>
                <div class="form-card" style="margin-bottom:24px;text-align:center;">
                    <h2 style="justify-content:center;"><i class="fas fa-camera"></i> Profile Photo</h2>
                    <form method="POST" action="edit_profil.php" enctype="multipart/form-data" id="photo-form">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFTOKEN(); ?>">
                        <div class="photo-wrapper" onclick="document.getElementById('photo-input').click()">
                            <div class="avatar-circle">
                                <?php if (!empty($user['photo'])): ?>
                                    <img src="<?php echo htmlspecialchars($user['photo']); ?>">
                                <?php else: ?>
                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                <?php endif; ?>
                            </div>
                            <div class="photo-overlay">
                                <i class="fas fa-camera"></i>
                                <span>Change</span>
                            </div>
                        </div>
                        <input type="file" name="photo" id="photo-input" accept="image/*"
                               onchange="document.getElementById('photo-form').submit()">
                    </form>
                    <p style="color:#aaa;font-size:13px;margin-top:8px;">Click on the photo to change it</p>
                </div>

                <div class="form-card">
                    <h2><i class="fas fa-edit"></i> My Information</h2>
                    <form method="POST" action="edit_profil.php">
                        <input type="hidden" name="action" value="update_info">
                         <input type="hidden" name="csrf_token" value="<?php echo generateCSRFTOKEN(); ?>">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <div class="input-wrapper">
                                <i class="fas fa-user ico"></i>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <div class="input-wrapper">
                                <i class="fas fa-envelope ico"></i>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Location</label>
                            <div class="form-group">
                              <label>Latitude</label>
                               <div class="input-wrapper">
                             <i class="fas fa-map-marker-alt ico"></i>
                         <input type="text" name="latitude" placeholder="Ex: 4.0511"
                      value="<?php echo htmlspecialchars($user['latitude'] ?? ''); ?>">
                    </div>
                    </div>

                        <div class="form-group">
                              <label>Longitude</label>
                                   <div class="input-wrapper">
                            <i class="fas fa-map-marker-alt ico"></i>
                             <input type="text" name="longitude" placeholder="Ex: 9.7679"
                            value="<?php echo htmlspecialchars($user['longitude'] ?? ''); ?>">
                          </div>
                        </div>
                            <div class="input-wrapper">
                                <i class="fas fa-map-marker-alt ico"></i>
                                <input type="text" name="localisation" placeholder="Ex: Douala, Cameroon"
                                       value="<?php echo htmlspecialchars($user['localisation'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <div class="input-wrapper">
                                <i class="fas fa-phone ico"></i>
                                <input type="text" name="telephone" placeholder="Ex: +237 600 00 00 00"
                                       value="<?php echo htmlspecialchars($user['telephone'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Our Story</label>
                            <textarea name="histoire" placeholder="Tell us about your farm..."><?php echo htmlspecialchars($user['histoire'] ?? ''); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Our Philosophy</label>
                            <textarea name="philosophie" placeholder="Your farming philosophy..."><?php echo htmlspecialchars($user['philosophie'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" class="btn-save"><i class="fas fa-save"></i> Save Changes</button>
                    </form>
                </div>
            </div>

            <div class="form-card" style="align-self:start;">
                <h2><i class="fas fa-lock"></i> Change Password</h2>
                <form method="POST" action="edit_profil.php">
                    <input type="hidden" name="action" value="update_password">
                    <div class="form-group">
                        <label>Current Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock ico"></i>
                            <input type="password" id="cur" name="current_password" placeholder="••••••••" required>
                            <i class="fas fa-eye eye-toggle" onclick="toggle('cur',this)"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock ico"></i>
                            <input type="password" id="newp" name="new_password" placeholder="Min. 6 characters" required>
                            <i class="fas fa-eye eye-toggle" onclick="toggle('newp',this)"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock ico"></i>
                            <input type="password" id="conf" name="confirm_password" placeholder="Repeat password" required>
                            <i class="fas fa-eye eye-toggle" onclick="toggle('conf',this)"></i>
                        </div>
                    </div>
                    <button type="submit" class="btn-save"><i class="fas fa-key"></i> Change Password</button>
                </form>
            </div>

        </div>
    </main>

    <footer>
        <div class="container">
            <p class="copyright">&copy; 2026 AgriLocal</p>
        </div>
    </footer>

    <script>
        function toggle(id, icon) {
            const f = document.getElementById(id);
            f.type = f.type === 'password' ? 'text' : 'password';
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        }
    </script>