<?php
session_start();
require_once 'config/config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken($_POST['csrf_token'] ?? '');
    $conn = getDBConnection();

    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $role     = $_POST['role'] ?? 'client';

    if (empty($name))                          $errors[] = "Full name is required.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))
                                               $errors[] = "A valid email address is required.";
    if (strlen($password) < 6)                 $errors[] = "Password must be at least 6 characters.";
    if ($password !== $confirm)                $errors[] = "Passwords do not match.";
    if (!in_array($role, ['client','producteur'])) $errors[] = "Invalid account type.";

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = "This email is already registered. <a href='login.php'>Log in</a>?";
        }
        $stmt->close();
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssss", $name, $email, $hashed, $role);

        if ($stmt->execute()) {
            $success = "Account created successfully! <a href='login.php'>Log in now</a>.";
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
        $stmt->close();
    }

    $conn->close();
}
$page_title = 'register';
$active_page = 'register';
require_once 'header.php';
?>
<link rel="stylesheet" href="assets/css/register.css">
    <section class="auth-section">
        <div class="auth-card">
            <div class="auth-logo">
                <i class="fas fa-leaf"></i>
                <span>AgriLocal</span>
            </div>
            <h2>Create your account</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $e): ?>
                            <li><?= $e ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
            <?php else: ?>

            <form method="POST" action="register.php">
                 <input type="hidden" name="csrf_token" value="<?php echo generateCSRFTOKEN(); ?>">
                <p style="font-weight:600;color:#444;font-size:14px;margin-bottom:10px;">I am a:</p>
                <div class="role-selector">
                    <label class="role-option">
                        <input type="radio" name="role" value="client" checked>
                        <i class="fas fa-user"></i>
                        <span>Customer</span>
                    </label>
                    <label class="role-option">
                        <input type="radio" name="role" value="producteur">
                        <i class="fas fa-tractor"></i>
                        <span>Producer</span>
                    </label>
                </div>

                <div class="form-group">
                    <label for="name">Full Name</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" id="name" name="name" placeholder="Enter your name"
                               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" placeholder="Enter your email"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password"
                               placeholder="At least 6 characters" required oninput="checkStrength(this.value)">
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('password', this)"></i>
                    </div>
                    <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="confirm_password" name="confirm_password"
                               placeholder="Repeat your password" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('confirm_password', this)"></i>
                    </div>
                </div>

                <button type="submit" class="btn-auth">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>

            <?php endif; ?>

            <div class="auth-footer">
                Already have an account? <a href="login.php">Log in here</a>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <p class="copyright">&copy; 2026 AgriLocal</p>
        </div>
    </footer>

    <script>
        function togglePassword(fieldId, icon) {
            const field = document.getElementById(fieldId);
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        function checkStrength(val) {
            const fill = document.getElementById('strengthFill');
            let strength = 0;
            if (val.length >= 6)  strength++;
            if (val.length >= 10) strength++;
            if (/[A-Z]/.test(val)) strength++;
            if (/[0-9]/.test(val)) strength++;
            if (/[^A-Za-z0-9]/.test(val)) strength++;

            const widths  = ['0%','25%','50%','75%','100%'];
            const colors  = ['#eee','#e53935','#ff9800','#fdd835','#43a047'];
            fill.style.width      = widths[strength];
            fill.style.background = colors[strength];
        }
    </script>
