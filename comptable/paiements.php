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
// Ajouter un paiement manuellement
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajouter_paiement'])) {
    $etudiant_id = $_POST['etudiant_id'];
    $montant = $_POST['montant'];
    $mode_paiement = $_POST['mode_paiement'];
    $reference = 'PAY_' . time() . '_' . $etudiant_id;
    
    $sql = "INSERT INTO paiements (etudiant_id, montant, date_paiement, statut, mode_paiement, reference_paiement) 
            VALUES (?, ?, NOW(), 'paye', ?, ?)";
    $stmt = $conn->prepare($sql);
    
    if($stmt->execute([$etudiant_id, $montant, $mode_paiement, $reference])) {
        $message_success = "✅ Paiement enregistré avec succès ! Réf: " . $reference;
    } else {
        $message_error = "❌ Erreur lors de l'enregistrement.";
    }
}

// ============================================
// Récupérer tous les paiements
// ============================================
$sql = "SELECT p.*, u.nom, u.prenom, u.matricule, u.residence 
        FROM paiements p 
        JOIN utilisateurs u ON p.etudiant_id = u.id 
        ORDER BY p.date_paiement DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$paiements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les étudiants non résidents pour le formulaire
$sql_etudiants = "SELECT id, matricule, nom, prenom FROM utilisateurs WHERE role = 'etudiant' AND residence = 'non_resident' ORDER BY nom";
$stmt_etudiants = $conn->prepare($sql_etudiants);
$stmt_etudiants->execute();
$etudiants = $stmt_etudiants->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Gestion des paiements</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card { background: white; border-radius: 20px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { border-bottom: 2px solid #28a745; padding-bottom: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        h2 { color: #333; }
        .btn { display: inline-block; padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 10px; cursor: pointer; text-decoration: none; }
        .btn-danger { background: #dc3545; }
        .btn-secondary { background: #6c757d; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: 500; }
        input, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e1e5e9; }
        th { background: #f8f9fa; }
        .alert { padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger { background: #f8d7da; color: #721c24; }
        .statut-paye { color: #28a745; font-weight: bold; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background: white; border-radius: 20px; padding: 25px; width: 500px; max-width: 90%; }
        @media (max-width: 768px) { table { font-size: 12px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>💳 Gestion des paiements</h2>
                <button class="btn" onclick="openModal()">+ Nouveau paiement</button>
            </div>
            
            <?php if($message_success): ?>
                <div class="alert alert-success"><?php echo $message_success; ?></div>
            <?php endif; ?>
            
            <?php if($message_error): ?>
                <div class="alert alert-danger"><?php echo $message_error; ?></div>
            <?php endif; ?>
            
            <table>
                <thead>
                    <tr><th>Matricule</th><th>Étudiant</th><th>Situation</th><th>Montant</th><th>Date</th><th>Mode</th><th>Référence</th><th>Statut</th></tr>
                </thead>
                <tbody>
                    <?php foreach($paiements as $p): ?>
                    <tr>
                        <td><?php echo $p['matricule']; ?></td>
                        <td><?php echo $p['prenom'] . ' ' . $p['nom']; ?></td>
                        <td><?php echo $p['residence'] == 'resident' ? '🏠 Résident' : '🚗 Non résident'; ?></td>
                        <td><?php echo number_format($p['montant'], 0, ',', ' '); ?> DA</td>
                        <td><?php echo date('d/m/Y', strtotime($p['date_paiement'])); ?></td>
                        <td><?php echo $p['mode_paiement']; ?></td>
                        <td><?php echo $p['reference_paiement']; ?></td>
                        <td class="statut-<?php echo $p['statut']; ?>"><?php echo $p['statut']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="margin-top: 20px;">
                <a href="dashboard.php" class="btn btn-secondary">← Retour</a>
            </div>
        </div>
    </div>
    
    <!-- Modal Ajouter paiement -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <h3>➕ Ajouter un paiement</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Étudiant *</label>
                    <select name="etudiant_id" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach($etudiants as $e): ?>
                            <option value="<?php echo $e['id']; ?>"><?php echo $e['matricule'] . ' - ' . $e['prenom'] . ' ' . $e['nom']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Montant (DA) *</label>
                    <input type="number" name="montant" value="500" required>
                </div>
                <div class="form-group">
                    <label>Mode de paiement *</label>
                    <select name="mode_paiement" required>
                        <option value="carte_bancaire">💳 Carte bancaire</option>
                        <option value="ccp">📧 CCP</option>
                        <option value="especes">💰 Espèces</option>
                        <option value="virement">🏦 Virement bancaire</option>
                    </select>
                </div>
                <button type="submit" name="ajouter_paiement" class="btn">Enregistrer</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Annuler</button>
            </form>
        </div>
    </div>
    
    <script>
        function openModal() { document.getElementById('addModal').style.display = 'flex'; }
        function closeModal() { document.getElementById('addModal').style.display = 'none'; }
        window.onclick = function(event) { if(event.target.classList.contains('modal')) event.target.style.display = 'none'; }
    </script>
</body>
</html>