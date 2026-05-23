<?php
session_start();
require_once '../config/database.php';

// Vérifier si l'utilisateur est connecté et est modérateur
if(!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'moderateur' && $_SESSION['role'] != 'admin')) {
    header('Location: ../index.php');
    exit();
}

$message_success = '';
$message_error = '';

// ============================================
// Ajouter une nouvelle ligne
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajouter'])) {
    $nom_ligne = trim($_POST['nom_ligne']);
    $itineraire = trim($_POST['itineraire']);
    $horaires = trim($_POST['horaires']);
    $places_total = $_POST['places_total'];
    $places_disponibles = $places_total;
    $tarif = $_POST['tarif'];
    $date_limite = $_POST['date_limite'];
    
    if(empty($nom_ligne)) {
        $message_error = "Le nom de la ligne est obligatoire.";
    } else {
        $sql = "INSERT INTO lignes_bus (nom_ligne, itineraire, horaires, places_total, places_disponibles, tarif, date_limite, statut) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active')";
        $stmt = $conn->prepare($sql);
        
        if($stmt->execute([$nom_ligne, $itineraire, $horaires, $places_total, $places_disponibles, $tarif, $date_limite])) {
            $message_success = "✅ Ligne ajoutée avec succès !";
        } else {
            $message_error = "❌ Erreur lors de l'ajout.";
        }
    }
}

// ============================================
// Modifier une ligne
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['modifier'])) {
    $id = $_POST['id'];
    $nom_ligne = trim($_POST['nom_ligne']);
    $itineraire = trim($_POST['itineraire']);
    $horaires = trim($_POST['horaires']);
    $places_total = $_POST['places_total'];
    $tarif = $_POST['tarif'];
    $date_limite = $_POST['date_limite'];
    $statut = $_POST['statut'];
    
    $sql = "UPDATE lignes_bus SET nom_ligne=?, itineraire=?, horaires=?, places_total=?, tarif=?, date_limite=?, statut=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    
    if($stmt->execute([$nom_ligne, $itineraire, $horaires, $places_total, $tarif, $date_limite, $statut, $id])) {
        // Mettre à jour places_disponibles si nécessaire
        $sql_update = "UPDATE lignes_bus SET places_disponibles = places_total WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->execute([$id]);
        
        $message_success = "✅ Ligne modifiée avec succès !";
    } else {
        $message_error = "❌ Erreur lors de la modification.";
    }
}

// ============================================
// Supprimer une ligne
// ============================================
if (isset($_GET['supprimer'])) {
    $id = $_GET['supprimer'];
    
    $sql = "DELETE FROM lignes_bus WHERE id = ?";
    $stmt = $conn->prepare($sql);
    
    if($stmt->execute([$id])) {
        $message_success = "✅ Ligne supprimée avec succès !";
    } else {
        $message_error = "❌ Erreur lors de la suppression.";
    }
}

// ============================================
// Récupérer toutes les lignes
// ============================================
$sql = "SELECT * FROM lignes_bus ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Gestion des lignes</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card { background: white; border-radius: 20px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { border-bottom: 2px solid #667eea; padding-bottom: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        h2 { color: #333; }
        .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 10px; cursor: pointer; text-decoration: none; margin-right: 10px; }
        .btn-danger { background: #dc2626; }
        .btn-success { background: #48bb78; }
        .btn-warning { background: #ed8936; }
        .btn-secondary { background: #6c757d; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e1e5e9; }
        th { background: #f8f9fa; color: #333; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: 500; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; }
        .alert { padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .alert-success { background: #dcfce7; color: #16a34a; }
        .alert-danger { background: #fee2e2; color: #dc2626; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background: white; border-radius: 20px; padding: 25px; width: 500px; max-width: 90%; }
        .statut-active { color: #48bb78; font-weight: bold; }
        .statut-inactive { color: #dc2626; font-weight: bold; }
        @media (max-width: 768px) { table { font-size: 12px; } th, td { padding: 8px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>🚌 Gestion des lignes de transport</h2>
                <button class="btn btn-success" onclick="openModal('addModal')">+ Nouvelle ligne</button>
            </div>
            
            <?php if($message_success): ?>
                <div class="alert alert-success"><?php echo $message_success; ?></div>
            <?php endif; ?>
            
            <?php if($message_error): ?>
                <div class="alert alert-danger"><?php echo $message_error; ?></div>
            <?php endif; ?>
            
            <table>
                <thead>
                    <tr><th>ID</th><th>Nom ligne</th><th>Itinéraire</th><th>Horaires</th><th>Places</th><th>Tarif</th><th>Date limite</th><th>Statut</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach($lignes as $ligne): ?>
                    <tr>
                        <td><?php echo $ligne['id']; ?></td>
                        <td><?php echo htmlspecialchars($ligne['nom_ligne']); ?></td>
                        <td><?php echo htmlspecialchars(substr($ligne['itineraire'], 0, 30)); ?>...</td>
                        <td><?php echo htmlspecialchars($ligne['horaires']); ?></td>
                        <td><?php echo $ligne['places_disponibles']; ?>/<?php echo $ligne['places_total']; ?></td>
                        <td><?php echo $ligne['tarif']; ?> DA</td>
                        <td><?php echo $ligne['date_limite']; ?></td>
                        <td class="statut-<?php echo $ligne['statut']; ?>"><?php echo $ligne['statut']; ?></td>
                        <td>
                            <button class="btn btn-warning" onclick="editLigne(<?php echo htmlspecialchars(json_encode($ligne)); ?>)">✏️</button>
                            <a href="?supprimer=<?php echo $ligne['id']; ?>" class="btn btn-danger" onclick="return confirm('Supprimer cette ligne ?')">🗑️</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="margin-top: 20px;">
                <a href="dashboard.php" class="btn btn-secondary">← Retour</a>
            </div>
        </div>
    </div>
    
    <!-- Modal Ajouter -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <h3>➕ Ajouter une ligne</h3>
            <form method="POST">
                <div class="form-group"><label>Nom ligne *</label><input type="text" name="nom_ligne" required></div>
                <div class="form-group"><label>Itinéraire</label><textarea name="itineraire" rows="2"></textarea></div>
                <div class="form-group"><label>Horaires</label><input type="text" name="horaires" placeholder="Ex: 08h00, 12h00, 16h00"></div>
                <div class="form-group"><label>Places totales</label><input type="number" name="places_total" value="50"></div>
                <div class="form-group"><label>Tarif (DA)</label><input type="number" name="tarif" value="500"></div>
                <div class="form-group"><label>Date limite</label><input type="date" name="date_limite"></div>
                <button type="submit" name="ajouter" class="btn btn-success">Ajouter</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Annuler</button>
            </form>
        </div>
    </div>
    
    <!-- Modal Modifier -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h3>✏️ Modifier la ligne</h3>
            <form method="POST">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group"><label>Nom ligne</label><input type="text" name="nom_ligne" id="edit_nom_ligne" required></div>
                <div class="form-group"><label>Itinéraire</label><textarea name="itineraire" id="edit_itineraire" rows="2"></textarea></div>
                <div class="form-group"><label>Horaires</label><input type="text" name="horaires" id="edit_horaires"></div>
                <div class="form-group"><label>Places totales</label><input type="number" name="places_total" id="edit_places_total"></div>
                <div class="form-group"><label>Tarif (DA)</label><input type="number" name="tarif" id="edit_tarif"></div>
                <div class="form-group"><label>Date limite</label><input type="date" name="date_limite" id="edit_date_limite"></div>
                <div class="form-group"><label>Statut</label>
                    <select name="statut" id="edit_statut">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <button type="submit" name="modifier" class="btn btn-warning">Modifier</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Annuler</button>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id) { document.getElementById(id).style.display = 'flex'; }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }
        function editLigne(ligne) {
            document.getElementById('edit_id').value = ligne.id;
            document.getElementById('edit_nom_ligne').value = ligne.nom_ligne;
            document.getElementById('edit_itineraire').value = ligne.itineraire || '';
            document.getElementById('edit_horaires').value = ligne.horaires || '';
            document.getElementById('edit_places_total').value = ligne.places_total;
            document.getElementById('edit_tarif').value = ligne.tarif;
            document.getElementById('edit_date_limite').value = ligne.date_limite || '';
            document.getElementById('edit_statut').value = ligne.statut;
            openModal('editModal');
        }
        window.onclick = function(event) { if(event.target.classList.contains('modal')) event.target.style.display = 'none'; }
    </script>
</body>
</html>

