<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'comptable') {
    header('Location: ../index.php');
    exit();
}

// ============================================
// Récupérer les statistiques détaillées
// ============================================

// Paiements par mois
$sql = "SELECT DATE_FORMAT(date_paiement, '%Y-%m') as mois, COUNT(*) as nombre, SUM(montant) as total 
        FROM paiements WHERE statut = 'paye' 
        GROUP BY DATE_FORMAT(date_paiement, '%Y-%m') 
        ORDER BY mois DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$paiements_par_mois = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Paiements par mode
$sql = "SELECT mode_paiement, COUNT(*) as nombre, SUM(montant) as total 
        FROM paiements WHERE statut = 'paye' 
        GROUP BY mode_paiement";
$stmt = $conn->prepare($sql);
$stmt->execute();
$paiements_par_mode = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total global
$sql = "SELECT COUNT(*) as total_paiements, SUM(montant) as total_montant FROM paiements WHERE statut = 'paye'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$totaux = $stmt->fetch(PDO::FETCH_ASSOC);

// Étudiants résidents vs non résidents
$sql = "SELECT residence, COUNT(*) as nombre FROM utilisateurs WHERE role = 'etudiant' GROUP BY residence";
$stmt = $conn->prepare($sql);
$stmt->execute();
$statut_etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Rapports financiers</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card { background: white; border-radius: 20px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { border-bottom: 2px solid #28a745; padding-bottom: 15px; margin-bottom: 20px; }
        h2 { color: #333; }
        h3 { color: #555; margin: 15px 0 10px 0; }
        .btn { display: inline-block; padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 10px; cursor: pointer; text-decoration: none; }
        .btn-secondary { background: #6c757d; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e1e5e9; }
        th { background: #f8f9fa; }
        .total { font-size: 24px; font-weight: bold; color: #28a745; text-align: center; padding: 20px; background: #d4edda; border-radius: 15px; margin-bottom: 20px; }
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        @media (max-width: 768px) { table { font-size: 12px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>📊 Rapports financiers</h2>
            </div>
            
            <div class="total">
                <div>💰 Montant total collecté</div>
                <div style="font-size: 36px;"><?php echo number_format($totaux['total_montant'], 0, ',', ' '); ?> DA</div>
                <div style="font-size: 14px;">📋 <?php echo $totaux['total_paiements']; ?> paiements effectués</div>
            </div>
            
            <div class="grid-2">
                <!-- Paiements par mois -->
                <div>
                    <h3>📅 Paiements par mois</h3>
                    <table>
                        <thead><tr><th>Mois</th><th>Nombre</th><th>Montant</th></tr></thead>
                        <tbody>
                            <?php foreach($paiements_par_mois as $p): ?>
                            <tr>
                                <td><?php echo $p['mois']; ?></td>
                                <td><?php echo $p['nombre']; ?></td>
                                <td><?php echo number_format($p['total'], 0, ',', ' '); ?> DA</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Paiements par mode -->
                <div>
                    <h3>💳 Paiements par mode</h3>
                    <table>
                        <thead><tr><th>Mode</th><th>Nombre</th><th>Montant</th></tr></thead>
                        <tbody>
                            <?php foreach($paiements_par_mode as $p): ?>
                            <tr>
                                <td><?php echo $p['mode_paiement']; ?></td>
                                <td><?php echo $p['nombre']; ?></td>
                                <td><?php echo number_format($p['total'], 0, ',', ' '); ?> DA</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Statut des étudiants -->
                <div>
                    <h3>👨‍🎓 Statut des étudiants</h3>
                    <table>
                        <thead><tr><th>Situation</th><th>Nombre</th></tr></thead>
                        <tbody>
                            <?php foreach($statut_etudiants as $s): ?>
                            <tr>
                                <td><?php echo $s['residence'] == 'resident' ? '🏠 Résident (exonéré)' : '🚗 Non résident (payant)'; ?></td>
                                <td><?php echo $s['nombre']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div style="margin-top: 20px;">
                <a href="dashboard.php" class="btn btn-secondary">← Retour</a>
                <button onclick="window.print()" class="btn" style="margin-left: 10px;">🖨️ Imprimer</button>
            </div>
        </div>
    </div>
</body>
</html>