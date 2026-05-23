<?php
session_start();
require_once 'config/database.php';
 // Pour dompdf (installation: composer require dompdf/dompd f)

use Dompdf\Dompdf;
use Dompdf\Options;

if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$demande_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$type = isset($_GET['type']) ? $_GET['type'] : 'demande'; // demande ou facture

$user_id = $_SESSION['user_id'];

// Récupérer la demande
$sql = "SELECT d.*, l.nom_ligne, l.horaires, l.tarif 
        FROM demandes d 
        JOIN lignes_bus l ON d.ligne_id = l.id 
        WHERE d.id = ? AND d.etudiant_id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$demande_id, $user_id]);
$demande = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$demande) {
    die("Demande non trouvée");
}

// Pour la facture, récupérer les infos de paiement
if($type == 'facture') {
    $sql = "SELECT p.*, f.numero_facture 
            FROM paiements p 
            LEFT JOIN factures f ON p.id = f.paiement_id 
            WHERE p.etudiant_id = ? AND p.statut = 'paye' 
            ORDER BY p.date_paiement DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $paiement = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - <?php echo $type == 'demande' ? 'Ticket de demande' : 'Facture'; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .ticket {
            max-width: 500px;
            width: 100%;
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .ticket-header {
            text-align: center;
            border-bottom: 2px dashed #ddd;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .ticket-header h1 { color: #667eea; margin-bottom: 5px; }
        .ticket-header .ref { color: #888; font-size: 12px; }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e1e5e9;
        }
        .total {
            background: #f0f4ff;
            padding: 15px;
            border-radius: 15px;
            margin: 20px 0;
            text-align: center;
        }
        .total .montant { font-size: 28px; font-weight: bold; color: #667eea; }
        .qr-code { text-align: center; margin: 20px 0; }
        .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #888; }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            margin-top: 20px;
            width: 100%;
            text-align: center;
        }
        @media print {
            body { background: white; padding: 0; }
            .btn { display: none; }
            .ticket { box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="ticket" id="ticket">
        <div class="ticket-header">
            <h1>🚌 BusCampus</h1>
            <p><?php echo $type == 'demande' ? 'Ticket de demande de transport' : 'Facture de paiement'; ?></p>
            <div class="ref">
                Réf: <?php echo $type == 'demande' ? 'DEM-' . str_pad($demande_id, 6, '0', STR_PAD_LEFT) : $paiement['reference_paiement']; ?>
            </div>
        </div>
        
        <div class="info-row">
            <span>📅 Date</span>
            <span><?php echo date('d/m/Y H:i'); ?></span>
        </div>
        <div class="info-row">
            <span>👤 Étudiant</span>
            <span><?php echo $_SESSION['prenom'] . ' ' . $_SESSION['nom']; ?></span>
        </div>
        <div class="info-row">
            <span>📌 Matricule</span>
            <span><?php echo $_SESSION['matricule']; ?></span>
        </div>
        
        <?php if($type == 'demande'): ?>
        <div class="info-row">
            <span>🚌 Ligne</span>
            <span><?php echo htmlspecialchars($demande['nom_ligne']); ?></span>
        </div>
        <div class="info-row">
            <span>⏰ Horaires</span>
            <span><?php echo $demande['horaires']; ?></span>
        </div>
        <div class="info-row">
            <span>⚙️ Statut</span>
            <span><?php echo $demande['statut']; ?></span>
        </div>
        <?php else: ?>
        <div class="info-row">
            <span>💰 Montant</span>
            <span><?php echo number_format($paiement['montant'], 0, ',', ' '); ?> DA</span>
        </div>
        <div class="info-row">
            <span>💳 Mode de paiement</span>
            <span><?php echo $paiement['mode_paiement']; ?></span>
        </div>
        <div class="info-row">
            <span>📅 Date de paiement</span>
            <span><?php echo date('d/m/Y', strtotime($paiement['date_paiement'])); ?></span>
        </div>
        <div class="total">
            <div>Total payé</div>
            <div class="montant"><?php echo number_format($paiement['montant'], 0, ',', ' '); ?> DA</div>
        </div>
        <?php endif; ?>
        
        <div class="qr-code">
            <svg width="100" height="100" viewBox="0 0 100 100" style="margin: 0 auto;">
                <rect width="100" height="100" fill="#667eea" rx="10"/>
                <text x="50" y="55" text-anchor="middle" fill="white" font-size="12">BUS</text>
                <text x="50" y="70" text-anchor="middle" fill="white" font-size="8">CAMPUS</text>
            </svg>
        </div>
        
        <div class="footer">
            Ce ticket est valable pour le transport universitaire<br>
            Présentez-le au conducteur du bus
        </div>
        
        <button onclick="window.print()" class="btn">🖨️ Imprimer / Télécharger PDF</button>
        <a href="dashboard.php" class="btn" style="background: #6c757d; margin-top: 10px;">← Retour</a>
    </div>
</body>
</html>