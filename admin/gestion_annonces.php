<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'moderateur' && $_SESSION['role'] != 'admin')) {
    header('Location: ../index.php');
    exit();
}

$message_success = '';
$message_error = '';

// Ajouter une annonce
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajouter'])) {
    $titre = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);
    $categorie = $_POST['categorie'];
    
    if(empty($titre)) {
        $message_error = "Le titre est obligatoire.";
    } else {
        $sql = "INSERT INTO annonces (titre, contenu, categorie, moderateur_id) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if($stmt->execute([$titre, $contenu, $categorie, $_SESSION['user_id']])) {
            $message_success = "✅ Annonce publiée avec succès !";
        } else {
            $message_error = "❌ Erreur lors de la publication.";
        }
    }
}

// Supprimer une annonce
if (isset($_GET['supprimer'])) {
    $id = $_GET['supprimer'];
    $sql = "DELETE FROM annonces WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if($stmt->execute([$id])) {
        $message_success = "✅ Annonce supprimée !";
    } else {
        $message_error = "❌ Erreur lors de la suppression.";
    }
}

// Récupérer toutes les annonces
$sql = "SELECT a.*, u.nom, u.prenom FROM annonces a JOIN utilisateurs u ON a.moderateur_id = u.id ORDER BY a.date_publication DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Gestion des annonces</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        .card { background: white; border-radius: 20px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { border-bottom: 2px solid #667eea; padding-bottom: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        h2 { color: #333; }
        .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 10px; cursor: pointer; text-decoration: none; }
        .btn-danger { background: #dc2626; }
        .btn-success { background: #48bb78; }
        .btn-secondary { background: #6c757d; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: 500; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; }
        .alert { padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .alert-success { background: #dcfce7; color: #16a34a; }
        .alert-danger { background: #fee2e2; color: #dc2626; }
        .annonce-item { border: 1px solid #e1e5e9; border-radius: 15px; padding: 15px; margin-bottom: 15px; }
        .annonce-titre { font-size: 18px; font-weight: bold; color: #667eea; margin-bottom: 10px; }
        .annonce-info { font-size: 12px; color: #888; margin-bottom: 10px; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; background: #f0f4ff; color: #667eea; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>📢 Gestion des annonces</h2>
                <button class="btn btn-success" onclick="document.getElementById('formAnnonce').style.display='block'">+ Nouvelle annonce</button>
            </div>
            
            <?php if($message_success): ?>
                <div class="alert alert-success"><?php echo $message_success; ?></div>
            <?php endif; ?>
            
            <?php if($message_error): ?>
                <div class="alert alert-danger"><?php echo $message_error; ?></div>
            <?php endif; ?>
            
            <!-- Formulaire ajout -->
            <div id="formAnnonce" style="display:none; margin-bottom: 20px; padding: 20px; background: #f8f9fa; border-radius: 15px;">
                <h3>➕ Nouvelle annonce</h3>
                <form method="POST">
                    <div class="form-group"><label>Titre *</label><input type="text" name="titre" required></div>
                    <div class="form-group"><label>Catégorie</label><select name="categorie"><option>Information</option><option>Horaire</option><option>Urgent</option><option>Transport</option></select></div>
                    <div class="form-group"><label>Contenu *</label><textarea name="contenu" rows="4" required></textarea></div>
                    <button type="submit" name="ajouter" class="btn btn-success">Publier</button>
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('formAnnonce').style.display='none'">Annuler</button>
                </form>
            </div>
            
            <!-- Liste des annonces -->
            <?php foreach($annonces as $annonce): ?>
                <div class="annonce-item">
                    <div class="annonce-titre">📢 <?php echo htmlspecialchars($annonce['titre']); ?></div>
                    <div class="annonce-info">Publié par <?php echo $annonce['prenom'] . ' ' . $annonce['nom']; ?> | 📅 <?php echo $annonce['date_publication']; ?> | <span class="badge"><?php echo $annonce['categorie']; ?></span></div>
                    <div class="annonce-contenu"><?php echo nl2br(htmlspecialchars($annonce['contenu'])); ?></div>
                    <div style="margin-top: 10px;"><a href="?supprimer=<?php echo $annonce['id']; ?>" class="btn btn-danger" onclick="return confirm('Supprimer ?')">🗑️ Supprimer</a></div>
                </div>
            <?php endforeach; ?>
            
            <div style="margin-top: 20px;">
                <a href="dashboard.php" class="btn btn-secondary">← Retour</a>
            </div>
        </div>
    </div>
</body>
</html>
