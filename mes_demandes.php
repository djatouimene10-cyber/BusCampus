<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'etudiant') {
    header('Location: index.php');
    exit();
}

$etudiant_id = $_SESSION['user_id'];

$sql = "SELECT d.*, l.nom_ligne, l.horaires 
        FROM demandes d 
        JOIN lignes_bus l ON d.ligne_id = l.id 
        WHERE d.etudiant_id = ? 
        ORDER BY d.date_demande DESC";
$stmt = $conn->prepare($sql);
$stmt->execute([$etudiant_id]);
$demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Mes demandes</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container-large">
        <h2>📋 Mes demandes de transport</h2>
        
        <?php if(count($demandes) == 0): ?>
            <div class="card">
                <p>Vous n'avez aucune demande. <a href="demandes.php">Soumettre une demande</a></p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Ligne</th>
                        <th>Horaires</th>
                        <th>Date de demande</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($demandes as $demande): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($demande['nom_ligne']); ?></td>
                            <td><?php echo htmlspecialchars($demande['horaires']); ?></td>
                            <td><?php echo $demande['date_demande']; ?></td>
                            <td class="statut-<?php echo $demande['statut']; ?>">
                                <?php 
                                    if($demande['statut'] == 'en_attente') echo '⏳ En attente';
                                    elseif($demande['statut'] == 'acceptee') echo '✅ Acceptée';
                                    elseif($demande['statut'] == 'refusee') echo '❌ Refusée';
                                    else echo '📋 Liste d\'attente';
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <p style="margin-top: 20px;"><a href="dashboard.php">← Retour</a></p>
    </div>
</body>
</html>