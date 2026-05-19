<?php
session_start();
require_once 'config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'producteur') {
    header('Location: login.php');
    exit;
}

$conn    = getDBConnection();
$user_id = $_SESSION['user_id'];

$filtre_produit = intval($_GET['product'] ?? 0);
$filtre_note    = intval($_GET['note'] ?? 0);

$stmt = $conn->prepare("SELECT id, name FROM products WHERE producteur_id = ? ORDER BY name");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$mes_produits = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$sql = "
    SELECT a.id, a.note, a.commentaire, a.created_at,
           u.name as client_name, u.photo as client_photo,
           p.name as product_name, p.id as product_id
    FROM avis a
    JOIN products p ON p.id = a.product_id
    JOIN users u ON u.id = a.user_id
    WHERE p.producteur_id = ?
";
$params = [$user_id];
$types  = "i";

if ($filtre_produit > 0) {
    $sql .= " AND p.id = ?";
    $params[] = $filtre_produit;
    $types   .= "i";
}

if ($filtre_note > 0) {
    $sql .= " AND a.note = ?";
    $params[] = $filtre_note;
    $types   .= "i";
}

$sql .= " ORDER BY a.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$avis = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("
    SELECT 
        COUNT(a.id) as total_avis,
        COALESCE(AVG(a.note), 0) as note_moyenne,
        SUM(CASE WHEN a.note = 5 THEN 1 ELSE 0 END) as cinq_etoiles,
        SUM(CASE WHEN a.note = 4 THEN 1 ELSE 0 END) as quatre_etoiles,
        SUM(CASE WHEN a.note = 3 THEN 1 ELSE 0 END) as trois_etoiles,
        SUM(CASE WHEN a.note = 2 THEN 1 ELSE 0 END) as deux_etoiles,
        SUM(CASE WHEN a.note = 1 THEN 1 ELSE 0 END) as une_etoile
    FROM avis a
    JOIN products p ON p.id = a.product_id
    WHERE p.producteur_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$conn->close();

function renderStars($note) {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="' . ($i <= $note ? 'fas' : 'far') . ' fa-star"></i>';
    }
    return $html;
}

$page_title  = 'Reviews';
$active_page = 'reviews';
require_once 'header.php';
?>

<link rel="stylesheet" href="assets/css/avis_producteur.css">
<main class="container">
    <h1 class="page-title"><i class="fas fa-star"></i> Customer Reviews</h1>
    <?php if ($stats['total_avis'] > 0): ?>
    <div class="stats-avis">
        <div class="note-globale">
            <span class="big-num"><?php echo number_format($stats['note_moyenne'], 1); ?></span>
            <span class="stars">
                <?php echo renderStars(round($stats['note_moyenne'])); ?>
            </span>
            <span class="total"><?php echo $stats['total_avis']; ?> review<?php echo $stats['total_avis'] > 1 ? 's' : ''; ?></span>
        </div>
        <div class="note-bars">
            <?php
            $barres = [
                5 => $stats['cinq_etoiles'],
                4 => $stats['quatre_etoiles'],
                3 => $stats['trois_etoiles'],
                2 => $stats['deux_etoiles'],
                1 => $stats['une_etoile'],
            ];
            foreach ($barres as $note => $count):
                $pct = $stats['total_avis'] > 0 ? ($count / $stats['total_avis']) * 100 : 0;
            ?>
            <div class="note-bar-row">
                <div class="note-bar-label">
                    <?php for ($i = 1; $i <= $note; $i++): ?><i class="fas fa-star" style="font-size:10px;"></i><?php endfor; ?>
                </div>
                <div class="note-bar-bg">
                    <div class="note-bar-fill" style="width:<?php echo $pct; ?>%"></div>
                </div>
                <span class="note-bar-count"><?php echo $count; ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <form method="GET" action="avis_producteur.php" class="filtres-section">
        <label><i class="fas fa-filter"></i> Filter :</label>

        <select name="product" class="filtre-select">
            <option value="0">All products</option>
            <?php foreach ($mes_produits as $p): ?>
                <option value="<?php echo $p['id']; ?>" <?php echo $filtre_produit === $p['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($p['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="note" class="filtre-select">
            <option value="0">All ratings</option>
            <option value="5" <?php echo $filtre_note === 5 ? 'selected' : ''; ?>>⭐⭐⭐⭐⭐ 5 stars</option>
            <option value="4" <?php echo $filtre_note === 4 ? 'selected' : ''; ?>>⭐⭐⭐⭐ 4 stars</option>
            <option value="3" <?php echo $filtre_note === 3 ? 'selected' : ''; ?>>⭐⭐⭐ 3 stars</option>
            <option value="2" <?php echo $filtre_note === 2 ? 'selected' : ''; ?>>⭐⭐ 2 stars</option>
            <option value="1" <?php echo $filtre_note === 1 ? 'selected' : ''; ?>>⭐ 1 star</option>
        </select>

        <button type="submit" class="btn-filtre">
            <i class="fas fa-search"></i> Apply
        </button>
        <a href="avis_producteur.php" class="btn-reset">
            <i class="fas fa-times"></i> Reset
        </a>
    </form>

    <div class="results-header">
        <p class="results-count">
            <span><?php echo count($avis); ?></span> review<?php echo count($avis) != 1 ? 's' : ''; ?> found
        </p>
    </div>

    <?php if (empty($avis)): ?>
        <div class="empty-state">
            <i class="fas fa-star"></i>
            <h2>No reviews yet</h2>
            <p>Your customers haven't left any reviews yet.</p>
        </div>
    <?php else: ?>
        <div class="avis-liste">
            <?php foreach ($avis as $a): ?>
            <div class="avis-card">
                <div class="avis-top">
                    <div class="avis-avatar">
                        <?php if (!empty($a['client_photo'])): ?>
                            <img src="<?php echo htmlspecialchars($a['client_photo']); ?>">
                        <?php else: ?>
                            <?php echo strtoupper(substr($a['client_name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div class="avis-client"><?php echo htmlspecialchars($a['client_name']); ?></div>
                        <span class="avis-product">
                            <i class="fas fa-box"></i>
                            <?php echo htmlspecialchars($a['product_name']); ?>
                        </span>
                    </div>
                    <div style="margin-left:auto;text-align:right;">
                        <div class="avis-stars"><?php echo renderStars($a['note']); ?></div>
                        <div class="avis-date"><?php echo date('d/m/Y', strtotime($a['created_at'])); ?></div>
                    </div>
                </div>
                <p class="avis-commentaire">"<?php echo htmlspecialchars($a['commentaire']); ?>"</p>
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
