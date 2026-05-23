<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'moderateur' && $_SESSION['role'] != 'admin')) {
    header('Location: ../index.php');
    exit();
}

$message_success = '';
$message_error = '';

// ============================================
// Modifier le statut d'une demande
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['modifier_statut'])) {
    $demande_id = $_POST['demande_id'];
    $statut = $_POST['statut'];
    
    $sql = "UPDATE demandes SET statut = ?, date_traitement = NOW(), moderateur_id = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    
    if($stmt->execute([$statut, $_SESSION['user_id'], $demande_id])) {
        $message_success = "✅ Statut modifié avec succès !";
    } else {
        $message_error = "❌ Erreur lors de la modification.";
    }
}

// ============================================
// Récupérer toutes les demandes avec les infos étudiant et ligne
// ============================================
$sql = "SELECT d.*, u.nom, u.prenom, u.matricule, l.nom_ligne, l.horaires 
        FROM demandes d 
        JOIN utilisateurs u ON d.etudiant_id = u.id 
        JOIN lignes_bus l ON d.ligne_id = l.id 
        ORDER BY d.date_demande DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$sql_stats = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
                SUM(CASE WHEN statut = 'acceptee' THEN 1 ELSE 0 END) as acceptee,
                SUM(CASE WHEN statut = 'refusee' THEN 1 ELSE 0 END) as refusee,
                SUM(CASE WHEN statut = 'liste_attente' THEN 1 ELSE 0 END) as liste_attente
              FROM demandes";
$stats = $conn->query($sql_stats)->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Gestion des demandes</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card { background: white; border-radius: 20px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { border-bottom: 2px solid #667eea; padding-bottom: 15px; margin-bottom: 20px; }
        h2 { color: #333; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-card { background: #f8f9fa; border-radius: 15px; padding: 15px; text-align: center; }
        .stat-card .nombre { font-size: 28px; font-weight: bold; }
        .stat-card.en_attente .nombre { color: #ed8936; }
        .stat-card.acceptee .nombre { color: #48bb78; }
        .stat-card.refusee .nombre { color: #dc2626; }
        .stat-card.liste_attente .nombre { color: #667eea; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e1e5e9; }
        th { background: #f8f9fa; }
        .btn { display: inline-block; padding: 6px 12px; background: #667eea; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 12px; margin: 2px; }
        .btn-success { background: #48bb78; }
        .btn-danger { background: #dc2626; }
        .btn-warning { background: #ed8936; }
        .btn-secondary { background: #6c757d; }
        .statut-en_attente { color: #ed8936; font-weight: bold; }
        .statut-acceptee { color: #48bb78; font-weight: bold; }
        .statut-refusee { color: #dc2626; font-weight: bold; }
        .statut-liste_attente { color: #667eea; font-weight: bold; }
        @media (max-width: 768px) { table { font-size: 12px; } th, td { padding: 8px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>📋 Gestion des demandes d'inscription</h2>
            </div>
            
            <!-- Statistiques -->
            <div class="stats">
                <div class="stat-card en_attente"><div class="nombre"><?php echo $stats['en_attente']; ?></div><div>⏳ En attente</div></div>
                <div class="stat-card acceptee"><div class="nombre"><?php echo $stats['acceptee']; ?></div><div>✅ Acceptées</div></div>
                <div class="stat-card refusee"><div class="nombre"><?php echo $stats['refusee']; ?></div><div>❌ Refusées</div></div>
                <div class="stat-card liste_attente"><div class="nombre"><?php echo $stats['liste_attente']; ?></div><div>📋 Liste d'attente</div></div>
                <div class="stat-card"><div class="nombre"><?php echo $stats['total']; ?></div><div>Total</div></div>
            </div>
            
            <?php if($message_success): ?>
                <div class="alert" style="background:#dcfce7; color:#16a34a; padding:12px; border-radius:10px; margin-bottom:20px;"><?php echo $message_success; ?></div>
            <?php endif; ?>
            
            <?php if($message_error): ?>
                <div class="alert" style="background:#fee2e2; color:#dc2626; padding:12px; border-radius:10px; margin-bottom:20px;"><?php echo $message_error; ?></div>
            <?php endif; ?>
            
            <table>
                <thead>
                    <tr><th>Matricule</th><th>Étudiant</th><th>Ligne</th><th>Date</th><th>Statut</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach($demandes as $demande): ?>
                    <tr>
                        <td><?php echo $demande['matricule']; ?></td>
                        <td><?php echo $demande['prenom'] . ' ' . $demande['nom']; ?></td>
                        <td><?php echo htmlspecialchars($demande['nom_ligne']); ?></td>
                        <td><?php echo $demande['date_demande']; ?></td>
                        <td class="statut-<?php echo $demande['statut']; ?>"><?php echo $demande['statut']; ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="demande_id" value="<?php echo $demande['id']; ?>">
                                <select name="statut" onchange="this.form.submit()">
                                    <option value="en_attente" <?php echo $demande['statut']=='en_attente'?'selected':''; ?>>⏳ En attente</option>
                                    <option value="acceptee" <?php echo $demande['statut']=='acceptee'?'selected':''; ?>>✅ Acceptée</option>
                                    <option value="refusee" <?php echo $demande['statut']=='refusee'?'selected':''; ?>>❌ Refusée</option>
                                    <option value="liste_attente" <?php echo $demande['statut']=='liste_attente'?'selected':''; ?>>📋 Liste d'attente</option>
                                </select>
                                <button type="submit" name="modifier_statut" class="btn">Modifier</button>
                            </form>
                        </td>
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
