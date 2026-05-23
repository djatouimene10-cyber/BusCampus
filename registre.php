<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $matricule = $_POST['matricule'];
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $email = $_POST['email'];
    $telephone = $_POST['telephone'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $residence = $_POST['residence'];
    
    // Vérifier si le matricule existe déjà
    $check = $conn->prepare("SELECT * FROM utilisateurs WHERE matricule = ?");
    $check->execute([$matricule]);
    
    if($check->rowCount() > 0) {
        $error = "Ce matricule existe déjà";
    } else {
        $sql = "INSERT INTO utilisateurs (matricule, nom, prenom, email, telephone, mot_de_passe, residence) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if($stmt->execute([$matricule, $nom, $prenom, $email, $telephone, $password, $residence])) {
            header('Location: index.php?inscrit=1');
            exit();
        } else {
            $error = "Erreur lors de l'inscription";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Inscription</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1>🚌 Inscription</h1>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Matricule *</label>
                <input type="text" name="matricule" required>
            </div>
            
            <div class="form-group">
                <label>Nom *</label>
                <input type="text" name="nom" required>
            </div>
            
            <div class="form-group">
                <label>Prénom *</label>
                <input type="text" name="prenom" required>
            </div>
            
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label>Téléphone</label>
                <input type="tel" name="telephone">
            </div>
            
            <div class="form-group">
                <label>Situation de résidence *</label>
                <select name="residence" required>
                    <option value="non_resident">Non résident (paiement requis)</option>
                    <option value="resident">Résident (exonéré)</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Mot de passe *</label>
                <input type="password" name="password" required>
            </div>
            
            <button type="submit" class="btn btn-primary">S'inscrire</button>
        </form>
        
        <p style="text-align: center; margin-top: 20px;">
            Déjà inscrit ? <a href="index.php">Se connecter</a>
        </p>
    </div>
</body>
</html>
