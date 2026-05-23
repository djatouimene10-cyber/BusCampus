<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'moderateur')) {
    header('Location: ../index.php');
    exit();
}

$message_success = '';
$message_error = '';

// Ajouter un arrêt
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajouter_arret'])) {
    $nom_arret = trim($_POST['nom_arret']);
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];
    $adresse = trim($_POST['adresse']);
    
    $sql = "INSERT INTO zones (nom, type, latitude, longitude, adresse) VALUES (?, 'depart', ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if($stmt->execute([$nom_arret, $latitude, $longitude, $adresse])) {
        $message_success = "✅ Arrêt ajouté avec succès !";
        addLog($conn, $_SESSION['user_id'], "Ajout d'un arrêt", "Nom: $nom_arret");
    } else {
        $message_error = "❌ Erreur lors de l'ajout.";
    }
}

// Supprimer un arrêt
if(isset($_GET['supprimer'])) {
    $id = $_GET['supprimer'];
    $sql = "DELETE FROM zones WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if($stmt->execute([$id])) {
        $message_success = "✅ Arrêt supprimé !";
    }
}

// Récupérer les arrêts
$sql = "SELECT * FROM zones ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$arrets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Gestion des arrêts</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card { background: white; border-radius: 20px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { border-bottom: 2px solid #667eea; padding-bottom: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        h2 { color: #333; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: 500; }
        input, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; }
        .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 10px; cursor: pointer; text-decoration: none; }
        .btn-danger { background: #dc2626; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e1e5e9; }
        th { background: #f8f9fa; }
        #map { height: 400px; margin-top: 20px; border-radius: 15px; }
        .alert { padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .alert-success { background: #dcfce7; color: #16a34a; }
        .alert-danger { background: #fee2e2; color: #dc2626; }
        @media (max-width: 768px) { table { font-size: 12px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>🚏 Gestion des arrêts de bus</h2>
                <a href="dashboard.php" class="btn">← Retour</a>
            </div>
            
            <?php if($message_success): ?>
                <div class="alert alert-success"><?php echo $message_success; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group"><label>Nom de l'arrêt</label><input type="text" name="nom_arret" required></div>
                <div class="form-group"><label>Latitude</label><input type="text" name="latitude" placeholder="Ex: 35.6969" required></div>
                <div class="form-group"><label>Longitude</label><input type="text" name="longitude" placeholder="Ex: -0.6331" required></div>
                <div class="form-group"><label>Adresse</label><textarea name="adresse" rows="2"></textarea></div>
                <button type="submit" name="ajouter_arret" class="btn">➕ Ajouter l'arrêt</button>
            </form>
            
            <div id="map"></div>
            
            <h3 style="margin-top: 20px;">📋 Liste des arrêts</h3>
            <div style="overflow-x: auto;">
                <table>
                    <thead><tr><th>ID</th><th>Nom</th><th>Latitude</th><th>Longitude</th><th>Adresse</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach($arrets as $arret): ?>
                        <tr>
                            <td><?php echo $arret['id']; ?></td>
                            <td><?php echo htmlspecialchars($arret['nom']); ?></td>
                            <td><?php echo $arret['latitude']; ?></td>
                            <td><?php echo $arret['longitude']; ?></td>
                            <td><?php echo htmlspecialchars($arret['adresse']); ?></td>
                            <td><a href="?supprimer=<?php echo $arret['id']; ?>" class="btn btn-danger" onclick="return confirm('Supprimer cet arrêt ?')">🗑️</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        var map = L.map('map').setView([35.6969, -0.6331], 13);
        L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OSM</a>'
        }).addTo(map);
        
        <?php foreach($arrets as $arret): ?>
            L.marker([<?php echo $arret['latitude']; ?>, <?php echo $arret['longitude']; ?>])
                .addTo(map)
                .bindPopup("<b><?php echo addslashes($arret['nom']); ?></b><br><?php echo addslashes($arret['adresse']); ?>");
        <?php endforeach; ?>
        
        var universite = L.marker([35.6969, -0.6331]).addTo(map);
        universite.bindPopup("<b>🏛️ Université Oran 1</b>").openPopup();
    </script>
</body>
</html>
