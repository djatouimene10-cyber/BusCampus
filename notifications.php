<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Marquer une notification comme lue
if(isset($_GET['marquer_lu']) && isset($_GET['id'])) {
    $sql = "UPDATE notifications SET est_lu = 1 WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$_GET['id'], $user_id]);
    header('Location: notifications.php');
    exit();
}

// Marquer toutes comme lues
if(isset($_GET['marquer_tout'])) {
    $sql = "UPDATE notifications SET est_lu = 1 WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    header('Location: notifications.php');
    exit();
}

// Récupérer les notifications
$sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY date_creation DESC";
$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter les notifications non lues
$sql = "SELECT COUNT(*) as non_lues FROM notifications WHERE user_id = ? AND est_lu = 0";
$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$non_lues = $stmt->fetch(PDO::FETCH_ASSOC)['non_lues'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Notifications</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            padding: 20px;
        }
        .container { max-width: 800px; margin: 0 auto; }
        .card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            border-bottom: 2px solid #667eea;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        h2 { color: #333; }
        .badge {
            background: #dc2626;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
        }
        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #e1e5e9;
            transition: background 0.3s;
        }
        .notification-item:hover { background: #f8f9fa; }
        .notification-item.non-lue { background: #dbeafe; }
        .notification-titre { font-weight: bold; margin-bottom: 5px; }
        .notification-message { color: #666; font-size: 14px; margin-bottom: 5px; }
        .notification-date { font-size: 11px; color: #888; }
        .btn {
            display: inline-block;
            padding: 8px 15px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-size: 14px;
        }
        .btn-secondary { background: #6c757d; }
        .type-info { border-left: 4px solid #667eea; }
        .type-success { border-left: 4px solid #48bb78; }
        .type-warning { border-left: 4px solid #ed8936; }
        .type-danger { border-left: 4px solid #dc2626; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>🔔 Mes notifications</h2>
                <div>
                    <?php if($non_lues > 0): ?>
                        <span class="badge"><?php echo $non_lues; ?> non lue(s)</span>
                    <?php endif; ?>
                    <a href="?marquer_tout=1" class="btn btn-secondary" style="margin-left: 10px;">✅ Tout marquer comme lu</a>
                    <a href="dashboard.php" class="btn">← Retour</a>
                </div>
            </div>
            
            <?php if(count($notifications) == 0): ?>
                <p style="text-align: center; color: #888;">Aucune notification</p>
            <?php else: ?>
                <?php foreach($notifications as $notif): ?>
                    <div class="notification-item <?php echo $notif['est_lu'] ? '' : 'non-lue'; ?> type-<?php echo $notif['type']; ?>">
                        <div class="notification-titre">
                            <?php echo htmlspecialchars($notif['titre']); ?>
                            <?php if(!$notif['est_lu']): ?>
                                <a href="?marquer_lu=1&id=<?php echo $notif['id']; ?>" style="float: right; font-size: 12px;">✓ Marquer comme lu</a>
                            <?php endif; ?>
                        </div>
                        <div class="notification-message"><?php echo htmlspecialchars($notif['message']); ?></div>
                        <div class="notification-date"><?php echo date('d/m/Y H:i', strtotime($notif['date_creation'])); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
