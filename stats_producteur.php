<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'producteur') {
    header('Location: login.php');
    exit;
}

$conn    = getDBConnection();
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT 
        COUNT(DISTINCT c.id) as total_commandes,
        COALESCE(SUM(cd.price * cd.quantity), 0) as chiffre_affaires,
        COALESCE(SUM(cd.quantity), 0) as total_produits_vendus
    FROM commandes c
    JOIN commande_details cd ON cd.commande_id = c.id
    JOIN products p ON p.id = cd.product_id
    WHERE p.producteur_id = ? AND c.statut != 'cancel'
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$global = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("
    SELECT COALESCE(AVG(a.note), 0) as note_moyenne, COUNT(a.id) as total_avis
    FROM avis a
    JOIN products p ON p.id = a.product_id
    WHERE p.producteur_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notes = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM products WHERE producteur_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$nb_produits = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("
    SELECT 
        DATE_FORMAT(c.created_at, '%Y-%m') as mois,
        DATE_FORMAT(c.created_at, '%b %Y') as mois_label,
        COALESCE(SUM(cd.price * cd.quantity), 0) as total,
        COUNT(DISTINCT c.id) as nb_commandes
    FROM commandes c
    JOIN commande_details cd ON cd.commande_id = c.id
    JOIN products p ON p.id = cd.product_id
    WHERE p.producteur_id = ? 
        AND c.statut != 'cancel'
        AND c.created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(c.created_at, '%Y-%m')
    ORDER BY mois ASC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$ventes_mois = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("
    SELECT 
        p.name,
        COALESCE(SUM(cd.quantity), 0) as total_vendus,
        COALESCE(SUM(cd.price * cd.quantity), 0) as revenue
    FROM products p
    LEFT JOIN commande_details cd ON cd.product_id = p.id
    LEFT JOIN commandes c ON c.id = cd.commande_id AND c.statut != 'cancel'
    WHERE p.producteur_id = ?
    GROUP BY p.id
    ORDER BY total_vendus DESC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$top_produits = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("
    SELECT c.statut, COUNT(DISTINCT c.id) as total
    FROM commandes c
    JOIN commande_details cd ON cd.commande_id = c.id
    JOIN products p ON p.id = cd.product_id
    WHERE p.producteur_id = ?
    GROUP BY c.statut
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$statuts_raw = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$statuts = ['pending' => 0, 'confirm' => 0, 'delivered' => 0, 'cancel' => 0];
foreach ($statuts_raw as $s) {
    $statuts[$s['statut']] = $s['total'];
}

$conn->close();

$mois_labels    = array_column($ventes_mois, 'mois_label');
$mois_totaux    = array_column($ventes_mois, 'total');
$mois_commandes = array_column($ventes_mois, 'nb_commandes');

$page_title  = 'Statistics';
$active_page = 'stats_producteur';
require_once 'header.php';
?>
<style>
     .statut-item.confirm { background:#e8f5e9 !important; color:#2e7d32 !important; }
     .statut-item.cancel { background:#fdecea !important; color:#e53935 !important; }

</style>
<link rel="stylesheet" href="assets/css/stats_producteur.css">
<main class="container">
    <h1 class="page-title"><i class="fas fa-chart-bar"></i> My Statistics</h1>

    <div class="stats-globales">
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-coins"></i></div>
            <div>
                <span class="stat-num"><?php echo number_format($global['chiffre_affaires'], 0); ?></span>
                <span class="stat-lbl">FCFA Revenue</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fas fa-shopping-bag"></i></div>
            <div>
                <span class="stat-num"><?php echo $global['total_commandes']; ?></span>
                <span class="stat-lbl">Total Orders</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-box"></i></div>
            <div>
                <span class="stat-num"><?php echo $global['total_produits_vendus']; ?></span>
                <span class="stat-lbl">Products Sold</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon yellow"><i class="fas fa-star"></i></div>
            <div>
                <span class="stat-num"><?php echo number_format($notes['note_moyenne'], 1); ?>/5</span>
                <span class="stat-lbl">Avg Rating (<?php echo $notes['total_avis']; ?> reviews)</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-seedling"></i></div>
            <div>
                <span class="stat-num"><?php echo $nb_produits; ?></span>
                <span class="stat-lbl">Active Products</span>
            </div>
        </div>
    </div>

    <div class="charts-grid">
        <div class="chart-card">
            <h2><i class="fas fa-chart-line"></i> Revenue by Month (last 12 months)</h2>
            <?php if (empty($ventes_mois)): ?>
                <div class="empty-chart"><i class="fas fa-chart-line"></i><p>No sales data yet</p></div>
            <?php else: ?>
                <div class="chart-container"><canvas id="ventesChart"></canvas></div>
            <?php endif; ?>
        </div>

        <div class="chart-card">
            <h2><i class="fas fa-chart-pie"></i> Orders by Status</h2>
            <div class="statuts-grid">
                <div class="statut-item pending"><span class="num"><?php echo $statuts['pending']; ?></span><span class="lbl">Pending</span></div>
                <div class="statut-item confirm"><span class="num"><?php echo $statuts['confirm']; ?></span><span class="lbl">Confirm</span></div>
                <div class="statut-item delivered"><span class="num"><?php echo $statuts['delivered']; ?></span><span class="lbl">Delivered</span></div>
                <div class="statut-item cancel"><span class="num"><?php echo $statuts['cancel']; ?></span><span class="lbl">Cancel</span></div>
            </div>
            <?php if (array_sum($statuts) > 0): ?>
                <div class="chart-container" style="height:180px;"><canvas id="statutsChart"></canvas></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="chart-card">
        <h2><i class="fas fa-trophy"></i> Top 5 Best Selling Products</h2>
        <?php if (empty($top_produits) || $top_produits[0]['total_vendus'] == 0): ?>
            <div class="empty-chart" style="height:120px;"><i class="fas fa-box-open"></i><p>No sales yet</p></div>
        <?php else: ?>
            <?php $rank_classes = ['gold','silver','bronze','other','other']; ?>
            <?php foreach ($top_produits as $i => $p): ?>
            <div class="top-produit-row">
                <div class="rank-badge <?php echo $rank_classes[$i]; ?>"><?php echo $i+1; ?></div>
                <div class="top-produit-name"><?php echo htmlspecialchars($p['name']); ?></div>
                <div class="top-produit-qty"><?php echo $p['total_vendus']; ?> sold</div>
                <div class="top-produit-rev"><?php echo number_format($p['revenue'], 0); ?> FCFA</div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</main>

<footer>
        <div class="container">
            <p class="copyright">&copy; 2026 AgriLocal</p>
        </div>
    </footer>
<script src="assets/js/chart.umd.min.js"></script>
<script>
<?php if (!empty($ventes_mois)): ?>
new Chart(document.getElementById('ventesChart').getContext('2d'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($mois_labels); ?>,
        datasets: [{
            label: 'Revenue (FCFA)',
            data: <?php echo json_encode(array_map('floatval', $mois_totaux)); ?>,
            borderColor: '#2e7d32',
            backgroundColor: 'rgba(46,125,50,0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#2e7d32',
            pointRadius: 4
        },{
            label: 'Orders',
            data: <?php echo json_encode(array_map('intval', $mois_commandes)); ?>,
            borderColor: '#ffcc00',
            backgroundColor: 'rgba(255,204,0,0.05)',
            borderWidth: 2,
            fill: false,
            tension: 0.4,
            pointBackgroundColor: '#ffcc00',
            pointRadius: 4,
            yAxisID: 'y2'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'top' } },
        scales: {
            y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString() + ' F' } },
            y2: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { callback: v => v + ' cmd' } }
        }
    }
});
<?php endif; ?>

<?php if (array_sum($statuts) > 0): ?>
new Chart(document.getElementById('statutsChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Pending','Confirm','Delivered','Cancel'],
        datasets: [{
            data: [<?php echo $statuts['pending'].','.$statuts['confirm'].','.$statuts['delivered'].','.$statuts['cancel']; ?>],
            backgroundColor: ['#ff9800','#2e7d32','#1565c0','#e53935'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } }
    }
});
<?php endif; ?>
</script>
