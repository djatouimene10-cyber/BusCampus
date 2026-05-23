<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';

// Vérifier si l'utilisateur est connecté et est un étudiant
if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

if($_SESSION['role'] != 'etudiant') {
    header('Location: dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message_success = '';
$message_error = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sujet = trim($_POST['sujet']);
    $message = trim($_POST['message']);
    
    if(empty($sujet) || empty($message)) {
        $message_error = "Veuillez remplir tous les champs.";
    } else {
        // Insertion dans la base de données
        $sql = "INSERT INTO reclamations (etudiant_id, sujet, message, date_envoi, statut) 
                VALUES (?, ?, ?, NOW(), 'en_attente')";
        $stmt = $conn->prepare($sql);
        
        if($stmt->execute([$user_id, $sujet, $message])) {
            $message_success = "✅ Votre réclamation a été envoyée avec succès !";
        } else {
            $message_error = "❌ Erreur lors de l'envoi de la réclamation.";
        }
    }
}

// Récupérer l'historique des réclamations de l'étudiant
$sql_historique = "SELECT * FROM reclamations WHERE etudiant_id = ? ORDER BY date_envoi DESC";
$stmt_historique = $conn->prepare($sql_historique);
$stmt_historique->execute([$user_id]);
$reclamations = $stmt_historique->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>BusCampus - Réclamation</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 800px;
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

        .card-header h2 {
            color: #333;
            font-size: 24px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
        }

        input:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-back {
            background: #6c757d;
        }

        .alert {
            padding: 12px 15px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #dcfce7;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e1e5e9;
        }

        th {
            background: #f8f9fa;
            color: #333;
        }

        .statut-en_attente {
            background: #fef3c7;
            color: #92400e;
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }

        .statut-traitee {
            background: #dcfce7;
            color: #166534;
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }

        .reponse-box {
            background: #f0f4ff;
            padding: 10px;
            border-radius: 10px;
            margin-top: 5px;
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            th, td {
                padding: 8px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Formulaire de réclamation -->
        <div class="card">
            <div class="card-header">
                <h2>📝 Soumettre une réclamation</h2>
            </div>
            
            <?php if($message_success): ?>
                <div class="alert alert-success"><?php echo $message_success; ?></div>
            <?php endif; ?>
            
            <?php if($message_error): ?>
                <div class="alert alert-danger"><?php echo $message_error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Sujet *</label>
                    <input type="text" name="sujet" placeholder="Ex: Problème de connexion, Erreur de statut..." required>
                </div>
                
                <div class="form-group">
                    <label>Message *</label>
                    <textarea name="message" placeholder="Décrivez votre problème en détail..." required></textarea>
                </div>
                
                <button type="submit" class="btn">📤 Envoyer la réclamation</button>
                <a href="dashboard.php" class="btn btn-back" style="text-decoration: none; margin-left: 10px;">← Retour</a>
            </form>
        </div>
        
        <!-- Historique des réclamations -->
        <div class="card">
            <div class="card-header">
                <h2>📋 Historique de mes réclamations</h2>
            </div>
            
            <?php if(count($reclamations) == 0): ?>
                <p style="color: #888; text-align: center;">Aucune réclamation envoyée.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Sujet</th>
                            <th>Statut</th>
                            <th>Réponse</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($reclamations as $rec): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($rec['date_envoi'])); ?></td>
                                <td><?php echo htmlspecialchars($rec['sujet']); ?></td>
                                <td>
                                    <span class="statut-<?php echo $rec['statut']; ?>">
                                        <?php echo $rec['statut'] == 'en_attente' ? '⏳ En attente' : '✅ Traitée'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($rec['reponse']): ?>
                                        <div class="reponse-box">
                                            <?php echo nl2br(htmlspecialchars($rec['reponse'])); ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #888;">En attente de réponse...</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>