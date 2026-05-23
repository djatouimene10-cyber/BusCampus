<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

// ============================================
// Vérifier si l'utilisateur est connecté et est modérateur ou admin
// ============================================
if(!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

if($_SESSION['role'] != 'moderateur' && $_SESSION['role'] != 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$nom = $_SESSION['nom'];
$prenom = $_SESSION['prenom'];

$message_success = '';
$message_error = '';

// ============================================
// معالجة إرسال الإشعار
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $titre = trim($_POST['titre']);
    $message = trim($_POST['message']);
    $type = $_POST['type'];
    $destinataire = $_POST['destinataire']; // tous, etudiants, specifique
    $etudiant_id = isset($_POST['etudiant_id']) ? $_POST['etudiant_id'] : null;
    
    if(empty($titre) || empty($message)) {
        $message_error = "Veuillez remplir tous les champs.";
    } else {
        $envoye = 0;
        
        if($destinataire == 'tous') {
            // إرسال لجميع المستخدمين
            $sql = "SELECT id FROM utilisateurs";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach($users as $user) {
                if(sendNotification($conn, $user['id'], $titre, $message, $type)) {
                    $envoye++;
                }
            }
            $message_success = "✅ Notification envoyée à $envoye utilisateur(s)";
            addLog($conn, $_SESSION['user_id'], "Envoi notification massive", "Destinataires: tous - Titre: $titre");
            
        } elseif($destinataire == 'etudiants') {
            // إرسال لجميع الطلاب فقط
            $sql = "SELECT id FROM utilisateurs WHERE role = 'etudiant'";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach($users as $user) {
                if(sendNotification($conn, $user['id'], $titre, $message, $type)) {
                    $envoye++;
                }
            }
            $message_success = "✅ Notification envoyée à $envoye étudiant(s)";
            addLog($conn, $_SESSION['user_id'], "Envoi notification aux étudiants", "Titre: $titre");
            
        } elseif($destinataire == 'specifique' && $etudiant_id) {
            // إرسال لطالب محدد
            if(sendNotification($conn, $etudiant_id, $titre, $message, $type)) {
                $message_success = "✅ Notification envoyée à l'étudiant";
                addLog($conn, $_SESSION['user_id'], "Envoi notification individuelle", "Étudiant ID: $etudiant_id - Titre: $titre");
            } else {
                $message_error = "❌ Erreur lors de l'envoi";
            }
        }
    }
}

// ============================================
// جلب قائمة الطلاب لإرسال إشعار فردي
// ============================================
$sql_etudiants = "SELECT id, matricule, nom, prenom FROM utilisateurs WHERE role = 'etudiant' ORDER BY nom";
$stmt_etudiants = $conn->prepare($sql_etudiants);
$stmt_etudiants->execute();
$etudiants = $stmt_etudiants->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Envoyer une notification</title>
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
            border-bottom: 2px solid #667eea;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        h2 { color: #333; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 500; color: #333; }
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        textarea { resize: vertical; min-height: 120px; }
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
            text-decoration: none;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(102,126,234,0.4); }
        .btn-secondary { background: #6c757d; }
        .btn-success { background: #48bb78; }
        .alert {
            padding: 12px 15px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .alert-success { background: #dcfce7; color: #16a34a; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .etudiant-select {
            display: none;
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 12px;
        }
        .etudiant-select.show { display: block; }
        .type-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin-right: 10px;
        }
        .type-info { background: #dbeafe; color: #1e40af; }
        .type-success { background: #dcfce7; color: #16a34a; }
        .type-warning { background: #fef3c7; color: #92400e; }
        .type-danger { background: #fee2e2; color: #dc2626; }
        @media (max-width: 768px) {
            .row-2 { grid-template-columns: 1fr; gap: 10px; }
        }
    </style>
    <script>
        function toggleEtudiantSelect() {
            var destinataire = document.getElementById('destinataire').value;
            var div = document.getElementById('etudiantSelect');
            if(destinataire === 'specifique') {
                div.classList.add('show');
            } else {
                div.classList.remove('show');
            }
        }
        
        function previewNotification() {
            var titre = document.getElementById('titre').value;
            var message = document.getElementById('message').value;
            var type = document.getElementById('type').value;
            var previewDiv = document.getElementById('preview');
            
            var bgColor = '';
            if(type === 'info') bgColor = '#dbeafe';
            else if(type === 'success') bgColor = '#dcfce7';
            else if(type === 'warning') bgColor = '#fef3c7';
            else bgColor = '#fee2e2';
            
            previewDiv.innerHTML = '<div style="border-left: 4px solid #667eea; background: ' + bgColor + '; padding: 15px; border-radius: 12px;">' +
                '<div style="font-weight: bold; margin-bottom: 5px;">📢 ' + (titre || 'Aperçu du titre') + '</div>' +
                '<div style="color: #555;">' + (message || 'Aperçu du message...') + '</div>' +
                '<div style="font-size: 11px; color: #888; margin-top: 8px;">⏳ Envoyé par modérateur</div>' +
                '</div>';
        }
    </script>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>📢 Envoyer une notification aux étudiants</h2>
            </div>
            
            <?php if($message_success): ?>
                <div class="alert alert-success"><?php echo $message_success; ?></div>
            <?php endif; ?>
            
            <?php if($message_error): ?>
                <div class="alert alert-danger"><?php echo $message_error; ?></div>
            <?php endif; ?>
            
            <form method="POST" oninput="previewNotification()">
                <div class="form-group">
                    <label>📌 Titre de la notification</label>
                    <input type="text" name="titre" id="titre" placeholder="Ex: Modification des horaires" required>
                </div>
                
                <div class="row-2">
                    <div class="form-group">
                        <label>🏷️ Type de notification</label>
                        <select name="type" id="type">
                            <option value="info">ℹ️ Information</option>
                            <option value="success">✅ Succès / Confirmation</option>
                            <option value="warning">⚠️ Attention</option>
                            <option value="danger">🔴 Urgent / Danger</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>👥 Destinataire</label>
                        <select name="destinataire" id="destinataire" onchange="toggleEtudiantSelect()">
                            <option value="tous">🌍 Tous les utilisateurs</option>
                            <option value="etudiants">🎓 Tous les étudiants</option>
                            <option value="specifique">👤 Un étudiant spécifique</option>
                        </select>
                    </div>
                </div>
                
                <div class="etudiant-select" id="etudiantSelect">
                    <div class="form-group">
                        <label>🎓 Choisir l'étudiant</label>
                        <select name="etudiant_id">
                            <option value="">-- Sélectionner un étudiant --</option>
                            <?php foreach($etudiants as $etudiant): ?>
                                <option value="<?php echo $etudiant['id']; ?>">
                                    <?php echo $etudiant['matricule'] . ' - ' . $etudiant['prenom'] . ' ' . $etudiant['nom']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>💬 Message</label>
                    <textarea name="message" id="message" placeholder="Écrivez le message de la notification..." required></textarea>
                </div>
                
                <!-- Aperçu -->
                <div id="preview" style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 12px;">
                    <div style="color: #888; text-align: center;">📱 Aperçu de la notification</div>
                </div>
                
                <button type="submit" class="btn">📨 Envoyer la notification</button>
                <a href="dashboard.php" class="btn btn-secondary" style="margin-left: 10px;">← Retour</a>
            </form>
        </div>
        
        <!-- Historique des notifications envoyées -->
        <div class="card">
            <div class="card-header">
                <h2>📋 Historique des notifications envoyées</h2>
            </div>
            
            <?php
            $sql_historique = "SELECT n.*, 
                                COUNT(CASE WHEN n2.est_lu = 1 THEN 1 END) as lus,
                                COUNT(n2.id) as total_envoyes
                               FROM notifications n
                               LEFT JOIN notifications n2 ON n.titre = n2.titre AND n.date_creation = n2.date_creation
                               WHERE n.date_creation >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                               GROUP BY n.id
                               ORDER BY n.date_creation DESC LIMIT 20";
            $stmt_historique = $conn->prepare($sql_historique);
            $stmt_historique->execute();
            $historique = $stmt_historique->fetchAll(PDO::FETCH_ASSOC);
            ?>
            
            <?php if(count($historique) == 0): ?>
                <p style="color: #888; text-align: center;">Aucune notification envoyée récemment.</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #f0f2f5;">
                                <th style="padding: 10px;">Date</th>
                                <th style="padding: 10px;">Type</th>
                                <th style="padding: 10px;">Titre</th>
                                <th style="padding: 10px;">Message</th>
                             </tr>
                        </thead>
                        <tbody>
                            <?php foreach($historique as $notif): ?>
                            <tr>
                                <td style="padding: 10px; font-size: 12px;"><?php echo date('d/m/Y H:i', strtotime($notif['date_creation'])); ?></td>
                                <td style="padding: 10px;"><span class="type-badge type-<?php echo $notif['type']; ?>"><?php echo $notif['type']; ?></span></td>
                                <td style="padding: 10px;"><strong><?php echo htmlspecialchars($notif['titre']); ?></strong></td>
                                <td style="padding: 10px;"><?php echo htmlspecialchars(substr($notif['message'], 0, 50)); ?>...</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Initialiser l'aperçu au chargement
        document.getElementById('titre').dispatchEvent(new Event('input'));
        toggleEtudiantSelect();
    </script>
</body>
</html>
