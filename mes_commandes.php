<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$conn    = getDBConnection();
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM commandes WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$commandes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

foreach ($commandes as &$commande) {
    $stmt = $conn->prepare("SELECT * FROM commande_details WHERE commande_id = ?");
    $stmt->bind_param("i", $commande['id']);
    $stmt->execute();
    $commande['details'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
unset($commande);

$conn->close();

function statutColor($statut) {
    return match($statut) {
        'pending' => '#ff9800',
        'confirm'  => '#2e7d32',
        'delivered'     => '#1565c0',
        'cancel'    => '#c62828',
        default      => '#888'
    };
}
function statutIcon($statut) {
    return match($statut) {
        'pending' => 'fa-clock',
        'confirm'  => 'fa-check-circle',
        'delivered'     => 'fa-truck',
        'cancel'    => 'fa-times-circle',
        default      => 'fa-circle'
    };
}
$page_title = 'Orders';
$active_page = 'orders';
require_once 'header.php';
?>
<link rel="stylesheet" href="assets/css/mes_commandes.css">
    <main class="container">
        <h1 class="page-title"><i class="fas fa-box"></i> My Commands</h1>

        <div class="nav-client">
            <a href="profil.php">My Profil</a>
            <a href="mes_commandes.php" class="active">My Commands</a>
            <a href="index.php">Home</a>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="success-banner">
                <i class="fas fa-check-circle" style="font-size:20px;"></i>
                Command #<?php echo intval($_GET['success']); ?> placed with success ! Thank you for buying.
            </div>
        <?php endif; ?>

        <?php if (empty($commandes)): ?>
            <div class="empty-commandes">
                <i class="fas fa-box-open"></i>
                <h2>No command for the moment</h2>
                <p>Discover our fresh product and do your first command</p>
                <a href="index.php">See products</a>
            </div>
        <?php else: ?>
            <div class="commandes-liste">
                <?php foreach ($commandes as $commande): ?>
                <div class="commande-card">
                    <div class="commande-header">
                        <div>
                            <span class="cmd-id">Command #<?php echo $commande['id']; ?></span>
                            <span class="cmd-date"> · <?php echo date('d/m/Y à H:i', strtotime($commande['created_at'])); ?></span>
                        </div>
                        <span class="statut-badge" style="background:<?php echo statutColor($commande['statut']); ?>;">
                            <i class="fas <?php echo statutIcon($commande['statut']); ?>"></i>
                            <?php echo ucfirst($commande['statut']); ?>
                            <?php if ($commande['statut'] === 'pending'): ?>
                                <form method="POST" action="annuler_commande.php" style="display: inline;">
                                    <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFTOKEN(); ?>">
                           <button type="submit"  onclick="return confirm ('Cancel this order ?')"
                             style="background:#e53935;color:white;padding:6px 14px;border-raduis:6px;text-decoration:none;font-size:13px;font-weight:600; cursor: pointer; border: none; line-height: normal;">
                             <i class="fas fa-times"></i>Cancel
                            </button>
                            </form>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="commande-body">
                        <?php foreach ($commande['details'] as $detail): ?>
                        <div class="detail-ligne">
                            <span>
                                <span class="produit-nom"><?php echo htmlspecialchars($detail['product_name']); ?></span>
                                <span class="produit-qty">x<?php echo $detail['quantity']; ?></span>
                            </span>
                            <span class="produit-prix"><?php echo number_format($detail['price'] * $detail['quantity'], 0); ?> FCFA</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="commande-footer">
                        <span class="total-label"><i class="fas fa-truck"></i> Delivery included</span>
                        <span class="total-montant"><?php echo number_format($commande['total'], 0); ?> FCFA</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer>
        <div class="container">
            <p class="copyright">&copy; 2026 AgriLocal</p>
        </div>
    </footer>

    <script>
        
        const trigger = document.querySelector('.user-trigger');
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

