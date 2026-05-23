<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';

$sql = "SELECT a.*, u.nom, u.prenom 
        FROM annonces a 
        JOIN utilisateurs u ON a.moderateur_id = u.id 
        ORDER BY a.date_publication DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Annonces</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container-large">
        <h2>📢 Annonces et actualités</h2>
        
        <?php if(count($annonces) == 0): ?>
            <div class="card">Aucune annonce pour le moment</div>
        <?php else: ?>
            <?php foreach($annonces as $annonce): ?>
                <div class="card">
                    <h3><?php echo htmlspecialchars($annonce['titre']); ?></h3>
                    <p><?php echo nl2br(htmlspecialchars($annonce['contenu'])); ?></p>
                    <small>
                        Publié par <?php echo $annonce['prenom'] . ' ' . $annonce['nom']; ?> 
                        le <?php echo $annonce['date_publication']; ?>
                    </small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <p style="margin-top: 20px;"><a href="dashboard.php">← Retour</a></p>
    </div>
</body>
</html>
