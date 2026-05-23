<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'comptable') {
    header('Location: ../index.php');
    exit();
}

$message_success = '';
$message_error = '';

// ============================================
// Modifier le statut d'exonération d'un étudiant
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['modifier_exoneration'])) {
    $etudiant_id = $_POST['etudiant_id'];
    $residence = $_POST['residence'];
    
    $sql = "UPDATE utilisateurs SET residence = ? WHERE id = ? AND role = 'etudiant'";
    $stmt = $conn->prepare($sql);
    
    if($stmt->execute([$residence, $etudiant_id])) {
        $message_success = "✅ Situation modifiée avec succès !";
    } else {
        $message_error = "❌ Erreur lors de la modification.";
    }
}

// ============================================
// Récupérer tous les étudiants
// ============================================
$sql = "SELECT id, matricule, nom, prenom, email, residence FROM utilisateurs WHERE role = 'etudiant' ORDER BY nom";
$stmt = $conn->prepare($sql);
$stmt->execute();
$etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Exonérations</title>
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
        .alert { padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger { background: #f8d7da; color: #721c24; }
        .badge-resident { background: #d4edda; color: #155724; padding: 4px 12px; border-radius: 20px; display: inline-block; }
        .badge-non_resident { background: #f8d7da; color: #721c24; padding: 4px 12px; border-radius: 20px; display: inline-block; }
        select { padding: 5px 10px; border-radius: 8px; border: 1px solid #ddd; }
        @media (max-width: 768px) { table { font-size: 12px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>✅ Gestion des exonérations</h2>
            </div>
            
            <?php if($message_success): ?>
                <div class="alert alert-success"><?php echo $message_success; ?></div>
            <?php endif; ?>
            
            <?php if($message_error): ?>
                <div class="alert alert-danger"><?php echo $message_error; ?></div>
            <?php endif; ?>
            
            <p style="margin-bottom: 15px; color: #666;">Les étudiants résidents sont exonérés des frais de transport.</p>
            
            <table>
                <thead>
                    <tr><th>Matricule</th><th>Étudiant</th><th>Email</th><th>Situation actuelle</th><th>Modifier</th></tr>
                </thead>
                <tbody>
                    <?php foreach($etudiants as $e): ?>
                    <form method="POST">
                        <input type="hidden" name="etudiant_id" value="<?php echo $e['id']; ?>">
                        <tr>
                            <td><?php echo $e['matricule']; ?></td>
                            <td><?php echo $e['prenom'] . ' ' . $e['nom']; ?></td>
                            <td><?php echo $e['email']; ?></td>
                            <td>
                                <span class="badge-<?php echo $e['residence']; ?>">
                                    <?php echo $e['residence'] == 'resident' ? '🏠 Résident (exonéré)' : '🚗 Non résident (payant)'; ?>
                                </span>
                            </td>
                            <td>
                                <select name="residence" onchange="this.form.submit()">
                                    <option value="resident" <?php echo $e['residence']=='resident'?'selected':''; ?>>🏠 Résident (exonéré)</option>
                                    <option value="non_resident" <?php echo $e['residence']=='non_resident'?'selected':''; ?>>🚗 Non résident (payant)</option>
                                </select>
                                <button type="submit" name="modifier_exoneration" class="btn" style="margin-left: 10px; padding: 5px 15px;">Modifier</button>
                            </td>
                        </tr>
                    </form>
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