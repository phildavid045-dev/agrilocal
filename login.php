<?php
session_start();
require_once 'config/config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error   = '';
$success = '';


if (isset($_GET['registered'])) {
    $success = "Account created successfully! Please log in.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken($_POST['csrf_token'] ?? '');
    $conn  = getDBConnection();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 0) {
            $error = "No account found with this email address.";
        } else {
            $stmt->bind_result($id, $name, $hashed, $role);
            $stmt->fetch();

            if (password_verify($password, $hashed)) {

                    $stmt2 = $conn->prepare("SELECT statut FROM users WHERE id = ?");
                    $stmt2->bind_param("i",$id);
                    $stmt2->execute();
                    $stmt2->bind_result($statut);
                    $stmt2->fetch();
                    $stmt2->close();

                    if ($statut === 'bloque'){
                        $error = "Your account has been blocked. Please contact support.";
                    } else {

                $_SESSION['user_id']   = $id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_role'] = $role;
                
                if ($role === 'admin') {
                     header('Location: admin.php');
                } elseif ($role === 'producteur') {
                    header('Location: producteur.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            }
            } else {
                $error = "Incorrect password. Please try again.";
            }
        }
        $stmt->close();
        $conn->close();
    }
}
$page_title = 'login';
$active_page = 'login';
require_once 'header.php';
?>
<link rel="stylesheet" href="assets/css/login.css">
    <section class="auth-section">
        <div class="auth-card">
            <div class="auth-logo">
                <i class="fas fa-leaf"></i>
                <span>AgriLocal</span>
            </div>
            <h2>Welcome back!</h2>

            <div class="welcome-banner">
                <i class="fas fa-seedling"></i>
                <span>Log in to access fresh organic products directly from local farmers.</span>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFTOKEN(); ?>">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope icon-left"></i>
                        <input type="email" id="email" name="email"
                               placeholder="you@example.com"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock icon-left"></i>
                        <input type="password" id="password" name="password"
                               placeholder="Your password" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword()"></i>
                    </div>
                    <div class="forgot-link"><a href="forgot_password.php">Forgot password?</a></div>
                </div>

                <button type="submit" class="btn-auth">
                    <i class="fas fa-sign-in-alt"></i> Log In
                </button>
            </form>

            <div class="auth-divider">OR</div>

            <a href="register.php" class="btn-register">
                <i class="fas fa-user-plus"></i> Create a new account
            </a>
        </div>
    </section>

    <footer>
        <div class="container">
            <p class="copyright">&copy; 2026 AgriLocal</p>
        </div>
    </footer>

    <script>
        function togglePassword() {
            const field = document.getElementById('password');
            const icon  = document.querySelector('.password-toggle');
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
