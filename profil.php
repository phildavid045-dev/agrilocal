<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$conn    = getDBConnection();
$user_id = $_SESSION['user_id'];
$errors  = [];
$success = '';


$stmt = $conn->prepare("SELECT name, email, photo, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['photo']['name'])) {
    $file     = $_FILES['photo'];
    $allowed  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 2 * 1024 * 1024; 

    if ($file['error'] === UPLOAD_ERR_OK) {
        if (!in_array($file['type'], $allowed)) {
            $errors[] = "Format non supporté. Utilisez JPG, PNG, GIF ou WEBP.";
        } elseif ($file['size'] > $max_size) {
            $errors[] = "La photo ne doit pas dépasser 2MB.";
        } else {
            if (!empty($user['photo']) && file_exists($user['photo'])) {
                unlink($user['photo']);
            }
            $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
            $path     = 'uploads/photos/' . $filename;

            if (move_uploaded_file($file['tmp_name'], $path)) {
                $stmt = $conn->prepare("UPDATE users SET photo = ? WHERE id = ?");
                $stmt->bind_param("si", $path, $user_id);
                $stmt->execute();
                $stmt->close();
                $user['photo'] = $path;
                $success = "Photo de profil mise à jour !";
            } else {
                $errors[] = "Erreur lors de l'upload. Vérifiez les permissions du dossier.";
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verifyCSRFToken($_POST['csrf_token'] ?? '');
    $action = $_POST['action'];

    if ($action === 'update_info') {
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($name))  $errors[] = "Le nom est obligatoire.";
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))
            $errors[] = "Email invalide.";

        if (empty($errors)) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->bind_param("si", $email, $user_id);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) $errors[] = "Cet email est déjà utilisé.";
            $stmt->close();
        }

        if (empty($errors)) {
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $email, $user_id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['user_name'] = $name;
            $user['name']  = $name;
            $user['email'] = $email;
            $success = "Profil mis à jour avec succès !";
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
            $errors[] = "Mot de passe actuel incorrect.";
        if (strlen($new) < 6)
            $errors[] = "Le nouveau mot de passe doit avoir au moins 6 caractères.";
        if ($new !== $confirm)
            $errors[] = "Les mots de passe ne correspondent pas.";

        if (empty($errors)) {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed, $user_id);
            $stmt->execute();
            $stmt->close();
            $success = "Mot de passe modifié avec succès !";
        }
    }
}
$page_title = 'shop';
$active_page = 'home';
require_once 'header.php';

$stmt = $conn->prepare("SELECT COUNT(*) as total, COALESCE(SUM(total),0) as total_depense FROM commandes WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$conn->close();
?>
 <link rel="stylesheet" href="assets/css/profil.css">
    <main class="container">
        <h1 class="page-title"><i class="fas fa-user"></i> My Profil</h1>

        <div class="nav-client">
            <a href="profil.php" class="active">My Profil</a>
            <a href="mes_commandes.php">My Commands</a>
            <a href="index.php">Home</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e): ?>
                    <div><i class="fas fa-exclamation-circle"></i> <?php echo $e; ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php endif; ?>

        <div class="profil-grid">

            <div class="profil-card">
                <form method="POST" action="profil.php" enctype="multipart/form-data" id="photo-form">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFTOKEN(); ?>">
                    <div class="photo-wrapper" onclick="document.getElementById('photo-input').click()">
                        <div class="avatar-circle">
                            <?php if (!empty($user['photo'])): ?>
                                <img src="<?php echo htmlspecialchars($user['photo']); ?>" alt="Photo de profil">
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

                <div class="user-fullname"><?php echo htmlspecialchars($user['name']); ?></div>
                <div class="user-email-display"><?php echo htmlspecialchars($user['email']); ?></div>

                <div class="stats-grid">
                    <div class="stat-box">
                        <span class="stat-number"><?php echo $stats['total']; ?></span>
                        <span class="stat-label">Commands</span>
                    </div>
                    <div class="stat-box">
                        <span class="stat-number"><?php echo number_format($stats['total_depense'], 0); ?></span>
                        <span class="stat-label">FCFA spend</span>
                    </div>
                </div>

                <p class="member-since">
                    <i class="fas fa-calendar-alt"></i>
                    Member since <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                </p>
            </div>

            <div>
                <div class="profil-card" style="margin-bottom:24px;">
                    <h3><i class="fas fa-edit"></i> Modify my informations</h3>
                    <form method="POST" action="profil.php">
                        <input type="hidden" name="action" value="update_info">
                        <div class="form-group">
                            <label>complet name</label>
                            <div class="input-wrapper">
                                <i class="fas fa-user ico"></i>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <div class="input-wrapper">
                                <i class="fas fa-envelope ico"></i>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>
                        <button type="submit" class="btn-save"><i class="fas fa-save"></i> save</button>
                    </form>
                </div>

                <div class="profil-card">
                    <h3><i class="fas fa-lock"></i> Change password</h3>
                    <form method="POST" action="profil.php">
                        <input type="hidden" name="action" value="update_password">
                         <input type="hidden" name="csrf_token" value="<?php echo generateCSRFTOKEN(); ?>">
                        <div class="form-group">
                            <label>Actual pasword</label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock ico"></i>
                                <input type="password" id="cur" name="current_password" placeholder="••••••••" required>
                                <i class="fas fa-eye eye-toggle" onclick="toggle('cur',this)"></i>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>New password</label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock ico"></i>
                                <input type="password" id="newp" name="new_password" placeholder="At least 6 character" required>
                                <i class="fas fa-eye eye-toggle" onclick="toggle('newp',this)"></i>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Confirm password</label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock ico"></i>
                                <input type="password" id="conf" name="confirm_password" placeholder="Repeat password" required>
                                <i class="fas fa-eye eye-toggle" onclick="toggle('conf',this)"></i>
                            </div>
                        </div>
                        <button type="submit" class="btn-save"><i class="fas fa-key"></i> Change password</button>
                    </form>
                </div>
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
