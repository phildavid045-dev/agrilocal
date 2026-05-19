<?php
session_start();
require_once 'config/config.php';

$conn = getDBConnection();

$stmt = $conn->prepare("
    SELECT u.id, u.name, u.email, u.photo, u.localisation, u.latitude, u.longitude,
           COUNT(p.id) as nb_produits
    FROM users u
    LEFT JOIN products p ON p.producteur_id = u.id
    WHERE u.role = 'producteur'
    AND u.latitude IS NOT NULL
    AND u.longitude IS NOT NULL
    GROUP BY u.id
");
$stmt->execute();
$producteurs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();

$page_title  = 'Producers Map';
$active_page = 'producers';
require_once 'header.php';
?>

<link rel="stylesheet" href="assets/css/leaflet.css">
<link rel="stylesheet" href="assets/css/carte_producteurs.css">

<div class="map-hero">
    <div class="container">
        <i class="fas fa-map-marked-alt"></i>
        <h1>Producers Map</h1>
        <p>Discover our local farmers and their locations</p>
    </div>
</div>

<main>
    <div class="map-layout">

        <div class="producers-list">
            <div class="producers-list-header">
                <span><?php echo count($producteurs); ?></span> producer<?php echo count($producteurs) != 1 ? 's' : ''; ?> on the map
            </div>

            <?php if (empty($producteurs)): ?>
                <div class="no-producers">
                    <i class="fas fa-map-marker-alt"></i>
                    <p>No producers with location yet</p>
                </div>
            <?php else: ?>
                <?php foreach ($producteurs as $p): ?>
                <div class="producer-item" id="item-<?php echo $p['id']; ?>"
                     onclick="focusProducer(<?php echo $p['latitude']; ?>, <?php echo $p['longitude']; ?>, <?php echo $p['id']; ?>)">
                    <div class="producer-item-avatar">
                        <?php if (!empty($p['photo'])): ?>
                            <img src="<?php echo htmlspecialchars($p['photo']); ?>">
                        <?php else: ?>
                            <?php echo strtoupper(substr($p['name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <div class="producer-item-info">
                        <div class="producer-item-name"><?php echo htmlspecialchars($p['name']); ?></div>
                        <div class="producer-item-loc">
                            <i class="fas fa-map-marker-alt" style="font-size:11px;"></i>
                            <?php echo htmlspecialchars($p['localisation'] ?? 'Location not specified'); ?>
                        </div>
                        <div class="producer-item-nb">
                            <i class="fas fa-box" style="font-size:11px;"></i>
                            <?php echo $p['nb_produits']; ?> product<?php echo $p['nb_produits'] != 1 ? 's' : ''; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div id="map"></div>
    </div>
</main>

<footer>
        <div class="container">
            <p class="copyright">&copy; 2026 AgriLocal</p>
        </div>
    </footer>

<script src="assets/js/leaflet.js"></script>
<script>
const map = L.map('map').setView([3.848, 11.502], 6);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors',
    maxZoom: 18
}).addTo(map);
const greenIcon = L.divIcon({
    className: '',
    html: '<div style="background:#2e7d32;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:16px;border:3px solid white;box-shadow:0 2px 8px rgba(0,0,0,0.3);"><i class="fas fa-tractor"></i></div>',
    iconSize: [36, 36],
    iconAnchor: [18, 18],
    popupAnchor: [0, -20]
});

const producteurs = <?php echo json_encode($producteurs); ?>;

const markers = {};

producteurs.forEach(p => {
    const marker = L.marker([p.latitude, p.longitude], { icon: greenIcon }).addTo(map);

    const photoHtml = p.photo
        ? `<img src="${p.photo}" style="width:100%;height:100%;object-fit:cover;">`
        : `<span style="font-size:16px;font-weight:800;color:white;">${p.name.charAt(0).toUpperCase()}</span>`;

    marker.bindPopup(`
        <div class="popup-header">
            <div class="popup-avatar">${photoHtml}</div>
            <div>
                <div class="popup-name">${p.name}</div>
                <div class="popup-loc"><i class="fas fa-map-marker-alt"></i> ${p.localisation || 'Location not specified'}</div>
            </div>
        </div>
        <div class="popup-stats">
            <div class="popup-stat">
                <span class="num">${p.nb_produits}</span>
                <span class="lbl">Products</span>
            </div>
        </div>
        <a href="nos_producteurs.php?id=${p.id}" class="popup-btn">
            <i class="fas fa-eye"></i> See products
        </a>
    `, { maxWidth: 250 });

    markers[p.id] = marker;
});

function focusProducer(lat, lng, id) {
    map.setView([lat, lng], 13);
    if (markers[id]) markers[id].openPopup();

    document.querySelectorAll('.producer-item').forEach(el => el.classList.remove('active'));
    const item = document.getElementById('item-' + id);
    if (item) {
        item.classList.add('active');
        item.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

Object.keys(markers).forEach(id => {
    markers[id].on('click', () => {
        document.querySelectorAll('.producer-item').forEach(el => el.classList.remove('active'));
        const item = document.getElementById('item-' + id);
        if (item) {
            item.classList.add('active');
            item.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    });
});

<?php if (empty($producteurs)): ?>
L.popup()
    .setLatLng([3.848, 11.502])
    .setContent('<p style="text-align:center;color:#888;">No producers with location yet.<br>Producers can add their location in their profile.</p>')
    .openOn(map);
<?php endif; ?>
</script>
