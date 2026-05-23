<?php
session_start();
require_once '../config/database.php';

// Vérifier si l'utilisateur est connecté et est modérateur ou admin
if(!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

if($_SESSION['role'] != 'moderateur' && $_SESSION['role'] != 'admin') {
    header('Location: dashboard.php');
    exit();
}

$message_success = '';
$message_error = '';

// Traitement de la réponse à une réclamation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['repondre'])) {
    $reclamation_id = $_POST['reclamation_id'];
    $reponse = trim($_POST['reponse']);
    
    if(empty($reponse)) {
        $message_error = "Veuillez écrire une réponse.";
    } else {
        $sql = "UPDATE reclamations SET reponse = ?, statut = 'traitee' WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        if($stmt->execute([$reponse, $reclamation_id])) {
            $message_success = "✅ Réponse envoyée avec succès !";
        } else {
            $message_error = "❌ Erreur lors de l'envoi de la réponse.";
        }
    }
}

// Récupérer toutes les réclamations
$sql = "SELECT r.*, u.nom, u.prenom, u.matricule 
        FROM reclamations r 
        JOIN utilisateurs u ON r.etudiant_id = u.id 
        ORDER BY r.date_envoi DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$reclamations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Gestion des réclamations</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .card-header {
            border-bottom: 2px solid #667eea;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        h2 {
            color: #333;
        }

        .reclamation-item {
            border: 1px solid #e1e5e9;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .reclamation-header {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e1e5e9;
        }

        .etudiant-info {
            font-weight: bold;
            color: #667eea;
        }

        .date {
            color: #888;
            font-size: 14px;
        }

        .sujet {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 10px;
            margin: 10px 0;
            font-weight: bold;
        }

        .message {
            padding: 10px;
            margin: 10px 0;
            background: #f0f4ff;
            border-radius: 10px;
        }

        .reponse-box {
            margin-top: 15px;
            padding: 15px;
            background: #dcfce7;
            border-radius: 10px;
        }

        textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            resize: vertical;
            margin-top: 10px;
        }

        .btn {
            padding: 10px 20px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            margin-top: 10px;
        }

        .btn:hover {
            background: #5a67d8;
        }

        .btn-back {
            background: #6c757d;
            text-decoration: none;
            display: inline-block;
        }

        .alert {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #dcfce7;
            color: #16a34a;
        }

        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .badge-en_attente {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-traitee {
            background: #dcfce7;
            color: #166534;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>📋 Gestion des réclamations des étudiants</h2>
            </div>
            
            <?php if($message_success): ?>
                <div class="alert alert-success"><?php echo $message_success; ?></div>
            <?php endif; ?>
            
            <?php if($message_error): ?>
                <div class="alert alert-danger"><?php echo $message_error; ?></div>
            <?php endif; ?>
            
            <?php if(count($reclamations) == 0): ?>
                <p>Aucune réclamation pour le moment.</p>
            <?php else: ?>
                <?php foreach($reclamations as $rec): ?>
                    <div class="reclamation-item">
                        <div class="reclamation-header">
                            <span class="etudiant-info">
                                🎓 <?php echo htmlspecialchars($rec['prenom'] . ' ' . $rec['nom']); ?> 
                                (<?php echo htmlspecialchars($rec['matricule']); ?>)
                            </span>
                            <span class="date">📅 <?php echo date('d/m/Y H:i', strtotime($rec['date_envoi'])); ?></span>
                            <span class="badge badge-<?php echo $rec['statut']; ?>">
                                <?php echo $rec['statut'] == 'en_attente' ? '⏳ En attente' : '✅ Traitée'; ?>
                            </span>
                        </div>
                        
                        <div class="sujet">
                            📌 Sujet : <?php echo htmlspecialchars($rec['sujet']); ?>
                        </div>
                        
                        <div class="message">
                            💬 Message :<br>
                            <?php echo nl2br(htmlspecialchars($rec['message'])); ?>
                        </div>
                        
                        <?php if($rec['reponse']): ?>
                            <div class="reponse-box">
                                <strong>✅ Réponse :</strong><br>
                                <?php echo nl2br(htmlspecialchars($rec['reponse'])); ?>
                            </div>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="reclamation_id" value="<?php echo $rec['id']; ?>">
                                <textarea name="reponse" rows="3" placeholder="Écrire une réponse..."></textarea>
                                <button type="submit" name="repondre" class="btn">📤 Envoyer la réponse</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <a href="dashboard.php" class="btn btn-back">← Retour au tableau de bord</a>
        </div>
    </div>
</body>
</html>
