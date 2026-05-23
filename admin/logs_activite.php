cv<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'moderateur')) {
    header('Location: ../index.php');
    exit();
}

// Nombre de logs par page
$logs_par_page = 50;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $logs_par_page;

// Récupérer les logs
$sql = "SELECT l.*, u.nom, u.prenom, u.matricule, u.role 
        FROM logs_activite l 
        JOIN utilisateurs u ON l.user_id = u.id 
        ORDER BY l.date_action DESC 
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$logs_par_page, $offset]);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter le nombre total de logs
$sql_count = "SELECT COUNT(*) as total FROM logs_activite";
$stmt_count = $conn->prepare($sql_count);
$stmt_count->execute();
$total_logs = $stmt_count->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_logs / $logs_par_page);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Logs d'activité</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        .card { background: white; border-radius: 20px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { border-bottom: 2px solid #667eea; padding-bottom: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        h2 { color: #333; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e1e5e9; }
        th { background: #f8f9fa; }
        .btn { display: inline-block; padding: 8px 15px; background: #667eea; color: white; text-decoration: none; border-radius: 10px; }
        .pagination { display: flex; justify-content: center; gap: 10px; margin-top: 20px; }
        .pagination a { padding: 8px 15px; background: #f8f9fa; text-decoration: none; color: #333; border-radius: 8px; }
        .pagination a.active { background: #667eea; color: white; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; }
        .badge-admin { background: #fed7d7; color: #742a2a; }
        .badge-moderateur { background: #fef3c7; color: #92400e; }
        .badge-etudiant { background: #dbeafe; color: #1e40af; }
        @media (max-width: 768px) { table { font-size: 12px; } th, td { padding: 8px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>📋 Logs d'activité</h2>
                <a href="dashboard.php" class="btn">← Retour</a>
            </div>
            
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr><th>Date</th><th>Utilisateur</th><th>Rôle</th><th>Action</th><th>Détails</th><th>IP</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($logs as $log): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i:s', strtotime($log['date_action'])); ?></td>
                            <td><?php echo $log['prenom'] . ' ' . $log['nom']; ?><br><small><?php echo $log['matricule']; ?></small></td>
                            <td><span class="badge badge-<?php echo $log['role']; ?>"><?php echo $log['role']; ?></span></td>
                            <td><?php echo htmlspecialchars($log['action']); ?></td>
                            <td><?php echo htmlspecialchars($log['details']); ?></td>
                            <td><?php echo $log['ip_address']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
