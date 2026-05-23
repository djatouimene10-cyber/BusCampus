<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'moderateur' && $_SESSION['role'] != 'admin')) {
    header('Location: ../index.php');
    exit();
}

$message_success = '';
$message_error = '';

// Ajouter un étudiant
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajouter'])) {
    $matricule = trim($_POST['matricule']);
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $password = password_hash('test123', PASSWORD_DEFAULT);
    $residence = $_POST['residence'];
    
    $sql = "INSERT INTO utilisateurs (matricule, nom, prenom, email, mot_de_passe, role, residence) VALUES (?, ?, ?, ?, ?, 'etudiant', ?)";
    $stmt = $conn->prepare($sql);
    
    if($stmt->execute([$matricule, $nom, $prenom, $email, $password, $residence])) {
        $message_success = "✅ Étudiant ajouté avec succès ! Mot de passe: test123";
    } else {
        $message_error = "❌ Erreur lors de l'ajout.";
    }
}

// Supprimer un étudiant
if (isset($_GET['supprimer'])) {
    $id = $_GET['supprimer'];
    $sql = "DELETE FROM utilisateurs WHERE id = ? AND role = 'etudiant'";
    $stmt = $conn->prepare($sql);
    if($stmt->execute([$id])) {
        $message_success = "✅ Étudiant supprimé !";
    } else {
        $message_error = "❌ Erreur lors de la suppression.";
    }
}

// Récupérer tous les étudiants
$sql = "SELECT * FROM utilisateurs WHERE role = 'etudiant' ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Gestion des étudiants</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card { background: white; border-radius: 20px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { border-bottom: 2px solid #667eea; padding-bottom: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        h2 { color: #333; }
        .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 10px; cursor: pointer; text-decoration: none; }
        .btn-danger { background: #dc2626; }
        .btn-success { background: #48bb78; }
        .btn-secondary { background: #6c757d; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e1e5e9; }
        th { background: #f8f9fa; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: 500; }
        input, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; }
        .alert { padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .alert-success { background: #dcfce7; color: #16a34a; }
        .alert-danger { background: #fee2e2; color: #dc2626; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background: white; border-radius: 20px; padding: 25px; width: 500px; max-width: 90%; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; }
        .badge-resident { background: #e0e7ff; color: #3730a3; }
        .badge-non_resident { background: #fee2e2; color: #991b1b; }
        @media (max-width: 768px) { table { font-size: 12px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>👥 Gestion des comptes étudiants</h2>
                <button class="btn btn-success" onclick="openModal()">+ Nouvel étudiant</button>
            </div>
            
            <?php if($message_success): ?>
                <div class="alert alert-success"><?php echo $message_success; ?></div>
            <?php endif; ?>
            
            <?php if($message_error): ?>
                <div class="alert alert-danger"><?php echo $message_error; ?></div>
            <?php endif; ?>
            
            <table>
                <thead>
                    <tr><th>Matricule</th><th>Nom complet</th><th>Email</th><th>Situation</th><th>Date</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach($etudiants as $e): ?>
                    <tr>
                        <td><?php echo $e['matricule']; ?></td>
                        <td><?php echo $e['prenom'] . ' ' . $e['nom']; ?></td>
                        <td><?php echo $e['email']; ?></td>
                        <td><span class="badge badge-<?php echo $e['residence']; ?>"><?php echo $e['residence']=='resident'?'🏠 Résident':'🚗 Non résident'; ?></span></td>
                        <td><?php echo date('d/m/Y', strtotime($e['date_inscription'])); ?></td>
                        <td><a href="?supprimer=<?php echo $e['id']; ?>" class="btn btn-danger" onclick="return confirm('Supprimer ?')">🗑️</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="margin-top: 20px;">
                <a href="dashboard.php" class="btn btn-secondary">← Retour</a>
            </div>
        </div>
    </div>
    
    <div id="addModal" class="modal">
        <div class="modal-content">
            <h3>➕ Ajouter un étudiant</h3>
            <form method="POST">
                <div class="form-group"><label>Matricule *</label><input type="text" name="matricule" required></div>
                <div class="form-group"><label>Nom *</label><input type="text" name="nom" required></div>
                <div class="form-group"><label>Prénom *</label><input type="text" name="prenom" required></div>
                <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Situation</label><select name="residence"><option value="resident">🏠 Résident</option><option value="non_resident">🚗 Non résident</option></select></div>
                <button type="submit" name="ajouter" class="btn btn-success">Ajouter</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Annuler</button>
            </form>
        </div>
    </div>
    
    <script>
        function openModal() { document.getElementById('addModal').style.display = 'flex'; }
        function closeModal() { document.getElementById('addModal').style.display = 'none'; }
        window.onclick = function(event) { if(event.target.classList.contains('modal')) event.target.style.display = 'none'; }
    </script>
</body>
</html>