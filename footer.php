
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <a href="index.php">Home</a>
                    <a href="nos_producteurs.php">Producers</a>
                    <a href="cart.php">Cart</a>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="mes_commandes.php">My Orders</a>
                        <a href="profil.php">My Profile</a>
                    <?php else: ?>
                        <a href="login.php">Login</a>
                        <a href="register.php">Register</a>
                    <?php endif; ?>
                </div>
                <div class="footer-section">
                    <h3>Useful Pages</h3>
                    <a href="#">About us</a>
                    <a href="#">Contact</a>
                    <a href="#">Blog</a>
                    <a href="#">FAQs</a>
                    <a href="#">Privacy Policy</a>
                </div>
                <div class="footer-section">
                    <h3>Contact</h3>
                    <p><i class="fas fa-map-marker-alt"></i> Douala, Cameroun</p>
                    <p><i class="fas fa-envelope"></i> phildavid045@gmail.com</p>
                    <p><i class="fas fa-phone"></i> +237 680 248 797</p>
                </div>
            </div>
            <p class="copyright">&copy; 2026 AgriLocal — All rights reserved</p>
        </div>
    </footer>

    <script>
        // Hamburger menu
        const hamburger = document.getElementById('hamburger');
        const nav       = document.getElementById('main-nav');
        if (hamburger && nav) {
            hamburger.addEventListener('click', function(e) {
                e.stopPropagation();
                hamburger.classList.toggle('active');
                nav.classList.toggle('open');
            });
            document.addEventListener('click', function(e) {
                if (!nav.contains(e.target) && !hamburger.contains(e.target)) {
                    hamburger.classList.remove('active');
                    nav.classList.remove('open');
                }
            });
        }

        // User dropdown
        const userTrigger  = document.getElementById('user-trigger');
        const userDropdown = document.getElementById('user-dropdown');
        if (userTrigger && userDropdown) {
            userTrigger.addEventListener('click', function(e) {
                e.stopPropagation();
                userDropdown.style.display = userDropdown.style.display === 'block' ? 'none' : 'block';
            });
            document.addEventListener('click', function(e) {
                if (!userTrigger.contains(e.target)) {
                    userDropdown.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
