<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'etudiant') {
    header('Location: index.php');
    exit();
}

// Récupérer les lignes de bus disponibles
$sql_lignes = "SELECT * FROM lignes_bus WHERE statut = 'active' AND places_disponibles > 0";
$stmt_lignes = $conn->prepare($sql_lignes);
$stmt_lignes->execute();
$lignes = $stmt_lignes->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ligne_id = $_POST['ligne_id'];
    $etudiant_id = $_SESSION['user_id'];
    $date_demande = date('Y-m-d');
    
    $sql = "INSERT INTO demandes (etudiant_id, ligne_id, date_demande, statut) VALUES (?, ?, ?, 'en_attente')";
    $stmt = $conn->prepare($sql);
    
    if($stmt->execute([$etudiant_id, $ligne_id, $date_demande])) {
        // Exemple: après une connexion réussie dans login.php
addLog($conn, $user['id'], "Connexion à la plateforme", "Utilisateur connecté");

// Exemple: après soumission d'une demande
addLog($conn, $_SESSION['user_id'], "Soumission d'une demande", "Ligne: " . $ligne_id);

// Exemple: après un paiement réussi
addLog($conn, $_SESSION['user_id'], "Paiement effectué", "Montant: 500 DA, Réf: " . $reference);
        $success = "Votre demande a été soumise avec succès !";
    } else {
        $error = "Erreur lors de la soumission";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Nouvelle demande</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h2>✏️ Nouvelle demande de transport</h2>
        
        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Choisissez une ligne de bus</label>
                <select name="ligne_id" required>
                    <option value="">-- Sélectionner --</option>
                    <?php foreach($lignes as $ligne): ?>
                        <option value="<?php echo $ligne['id']; ?>">
                            <?php echo $ligne['nom_ligne']; ?> - 
                            Places: <?php echo $ligne['places_disponibles']; ?> - 
                            Horaires: <?php echo $ligne['horaires']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">Soumettre la demande</button>
        </form>
        
        <p style="margin-top: 20px;"><a href="dashboard.php">← Retour au tableau de bord</a></p>
    </div>
</body>
</html>