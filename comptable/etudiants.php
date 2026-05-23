<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'comptable') {
    header('Location: ../index.php');
    exit();
}

// Récupérer tous les étudiants avec leur statut de paiement
$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM paiements p WHERE p.etudiant_id = u.id AND p.statut = 'paye') as a_paye
        FROM utilisateurs u 
        WHERE u.role = 'etudiant' 
        ORDER BY u.nom";
$stmt = $conn->prepare($sql);
$stmt->execute();
$etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Liste des étudiants</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card { background: white; border-radius: 20px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { border-bottom: 2px solid #28a745; padding-bottom: 15px; margin-bottom: 20px; }
        h2 { color: #333; }
        .btn { display: inline-block; padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 10px; cursor: pointer; text-decoration: none; }
        .btn-secondary { background: #6c757d; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e1e5e9; }
        th { background: #f8f9fa; }
        .badge-resident { background: #d4edda; color: #155724; padding: 4px 12px; border-radius: 20px; display: inline-block; }
        .badge-non_resident { background: #f8d7da; color: #721c24; padding: 4px 12px; border-radius: 20px; display: inline-block; }
        .badge-paye { background: #d4edda; color: #155724; }
        .badge-impaye { background: #f8d7da; color: #721c24; }
        @media (max-width: 768px) { table { font-size: 12px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>👨‍🎓 Liste des étudiants</h2>
            </div>
            
            <table>
                <thead>
                    <tr><th>Matricule</th><th>Nom complet</th><th>Email</th><th>Situation</th><th>Statut paiement</th><th>Date inscription</th></tr>
                </thead>
                <tbody>
                    <?php foreach($etudiants as $e): ?>
                    <tr>
                        <td><?php echo $e['matricule']; ?></td>
                        <td><?php echo $e['prenom'] . ' ' . $e['nom']; ?></td>
                        <td><?php echo $e['email']; ?></td>
                        <td>
                            <span class="badge-<?php echo $e['residence']; ?>">
                                <?php echo $e['residence'] == 'resident' ? '🏠 Résident' : '🚗 Non résident'; ?>
                            </span>
                        </td>
                        <td>
                            <?php if($e['residence'] == 'resident'): ?>
                                <span class="badge-resident">✅ Exonéré</span>
                            <?php elseif($e['a_paye'] > 0): ?>
                                <span class="badge-paye">✅ Payé</span>
                            <?php else: ?>
                                <span class="badge-impaye">⚠️ Impayé</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($e['date_inscription'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="margin-top: 20px;">
                <a href="dashboard.php" class="btn btn-secondary">← Retour</a>
            </div>
        </div>
    </div>
</body>
</html>
