<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';

// ============================================
// Vérifier si l'utilisateur est connecté et est étudiant
// ============================================
if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

if($_SESSION['role'] != 'etudiant') {
    header('Location: admin/dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$nom = $_SESSION['nom'];
$prenom = $_SESSION['prenom'];
$residence = $_SESSION['residence'];

// ============================================
// رفع الملف (justificatif)
// ============================================
$message_success = '';
$message_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_justificatif'])) {
    if(isset($_FILES['justificatif']) && $_FILES['justificatif']['error'] == 0) {
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
        $filename = $_FILES['justificatif']['name'];
        $fileext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if(in_array($fileext, $allowed)) {
            $new_filename = 'justificatif_' . $_SESSION['matricule'] . '_' . time() . '.' . $fileext;
            $upload_path = 'uploads/' . $new_filename;
            
            if(!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            
            if(move_uploaded_file($_FILES['justificatif']['tmp_name'], $upload_path)) {
                $sql = "UPDATE utilisateurs SET justificatif = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                if($stmt->execute([$new_filename, $user_id])) {
                    $message_success = "✅ Justificatif téléchargé avec succès !";
                } else {
                    $message_error = "❌ Erreur lors de l'enregistrement.";
                }
            } else {
                $message_error = "❌ Erreur lors du téléchargement.";
            }
        } else {
            $message_error = "❌ Format non autorisé. Utilisez PDF, JPG, JPEG ou PNG.";
        }
    } else {
        $message_error = "❌ Veuillez sélectionner un fichier.";
    }
}

// ============================================
// إحصائيات الطالب
// ============================================

// عدد الطلبات
$sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
            SUM(CASE WHEN statut = 'acceptee' THEN 1 ELSE 0 END) as acceptee,
            SUM(CASE WHEN statut = 'refusee' THEN 1 ELSE 0 END) as refusee,
            SUM(CASE WHEN statut = 'liste_attente' THEN 1 ELSE 0 END) as liste_attente
        FROM demandes WHERE etudiant_id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// آخر طلب
$sql = "SELECT d.*, l.nom_ligne FROM demandes d 
        JOIN lignes_bus l ON d.ligne_id = l.id 
        WHERE d.etudiant_id = ? 
        ORDER BY d.date_demande DESC LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$derniere_demande = $stmt->fetch(PDO::FETCH_ASSOC);

// التحقق من الدفع (لغير المقيمين)
$a_paye = false;
if($residence == 'non_resident') {
    $sql = "SELECT * FROM paiements WHERE etudiant_id = ? AND statut = 'paye'";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $a_paye = $stmt->rowCount() > 0;
}

// جلب آخر الإعلانات
$sql = "SELECT * FROM annonces ORDER BY date_publication DESC LIMIT 3";
$stmt = $conn->prepare($sql);
$stmt->execute();
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب معلومات المستخدم
$sql = "SELECT * FROM utilisateurs WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>BusCampus - Tableau de bord étudiant</title>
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
        }

        /* ========== Navbar ========== */
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .logo h1 {
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-links {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 20px;
            transition: background 0.3s;
        }

        .nav-links a:hover {
            background: rgba(255,255,255,0.2);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-name {
            font-weight: bold;
        }

        .btn-logout {
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 20px;
            color: white;
            text-decoration: none;
        }

        .btn-logout:hover {
            background: rgba(255,255,255,0.3);
        }

        /* ========== Container ========== */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px;
        }

        /* ========== Cartes de bienvenue ========== */
        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            color: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .welcome-card h2 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .welcome-card p {
            font-size: 16px;
            opacity: 0.9;
        }

        .badge-residence {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 20px;
            margin-top: 10px;
        }

        /* ========== Grille ========== */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f2f5;
        }

        .card-header .icon {
            font-size: 40px;
        }

        .card-header h3 {
            font-size: 18px;
            color: #333;
        }

        .card-stats {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
            margin: 10px 0;
        }

        .stat-row {
            display: flex;
            justify-content: space-between;
            margin: 8px 0;
            font-size: 14px;
        }

        .stat-acceptee { color: #48bb78; }
        .stat-attente { color: #ed8936; }
        .stat-refusee { color: #dc2626; }
        .stat-liste { color: #667eea; }

        .btn {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            transition: background 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            background: #5a67d8;
        }

        .btn-success {
            background: #48bb78;
        }

        .btn-success:hover {
            background: #38a169;
        }

        .btn-warning {
            background: #ed8936;
        }

        .btn-warning:hover {
            background: #dd6b20;
        }

        .btn-secondary {
            background: #718096;
        }

        /* ========== Section ========== */
        .section-title {
            font-size: 22px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #667eea;
            display: inline-block;
        }

        /* ========== Formulaire ========== */
        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        /* ========== Annonces ========== */
        .annonce-item {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }

        .annonce-titre {
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }

        .annonce-date {
            font-size: 12px;
            color: #888;
            margin-bottom: 10px;
        }

        /* ========== Alertes ========== */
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

        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        /* ========== Responsive ========== */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .navbar {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .nav-links {
                justify-content: center;
            }
            
            .grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- ========== Navbar ========== -->
    <nav class="navbar">
        <div class="logo">
            <h1>🚌 BusCampus</h1>
        </div>
        <div class="nav-links">
            <a href="dashboard.php">🏠 Accueil</a>
            <a href="demandes.php">✏️ Nouvelle demande</a>
            <a href="mes_demandes.php">📋 Mes demandes</a>
            <a href="reclamation.php">📝 Réclamation</a>
            <a href="annonces.php">📢 Annonces</a>
            <a href="profil.php">👤 Mon profil</a>
        </div>
        <div class="user-info">
            <span class="user-name">👋 <?php echo $prenom . ' ' . $nom; ?></span>
            <a href="logout.php" class="btn-logout">🚪 Déconnexion</a>
        </div>
    </nav>

    <div class="container">
        <!-- ========== Carte de bienvenue ========== -->
        <div class="welcome-card">
            <h2>Bienvenue, <?php echo $prenom . ' ' . $nom; ?> ! 👋</h2>
            <p>Bienvenue sur votre espace étudiant BusCampus. Gérez vos demandes de transport universitaire.</p>
            <span class="badge-residence">
                <?php if($residence == 'resident'): ?>
                    🏠 Résident du campus (exonéré)
                <?php else: ?>
                    🚗 Non résident (paiement requis)
                <?php endif; ?>
            </span>
        </div>

        <!-- ========== Messages ========== -->
        <?php if($message_success): ?>
            <div class="alert alert-success"><?php echo $message_success; ?></div>
        <?php endif; ?>
        
        <?php if($message_error): ?>
            <div class="alert alert-danger"><?php echo $message_error; ?></div>
        <?php endif; ?>

        <?php if($residence == 'non_resident' && !$a_paye): ?>
            <div class="alert alert-info">
                ⚠️ Vous êtes non résident. Veuillez effectuer le paiement de 500 DA pour confirmer votre inscription.
                <a href="paiement.php" style="color: #1e40af; margin-left: 10px;">💰 Payer maintenant →</a>
            </div>
        <?php endif; ?>

        <!-- ========== Grille des actions ========== -->
        <div class="grid">
            <!-- Carte : Nouvelle demande -->
            <div class="card">
                <div class="card-header">
                    <span class="icon">✏️</span>
                    <h3>Nouvelle demande</h3>
                </div>
                <p>Soumettez une demande d'inscription au transport universitaire.</p>
                <a href="demandes.php" class="btn">📝 Commencer</a>
            </div>
            
            <!-- Carte : Mes demandes -->
            <div class="card">
                <div class="card-header">
                    <span class="icon">📋</span>
                    <h3>Mes demandes</h3>
                </div>
                <div class="card-stats"><?php echo $stats['total']; ?></div>
                <div class="stat-row">
                    <span>✅ Acceptées:</span>
                    <span class="stat-acceptee"><?php echo $stats['acceptee']; ?></span>
                </div>
                <div class="stat-row">
                    <span>⏳ En attente:</span>
                    <span class="stat-attente"><?php echo $stats['en_attente']; ?></span>
                </div>
                <div class="stat-row">
                    <span>❌ Refusées:</span>
                    <span class="stat-refusee"><?php echo $stats['refusee']; ?></span>
                </div>
                <div class="stat-row">
                    <span>📋 Liste d'attente:</span>
                    <span class="stat-liste"><?php echo $stats['liste_attente']; ?></span>
                </div>
                <a href="mes_demandes.php" class="btn btn-secondary">📋 Voir tout</a>
            </div>
            
            <!-- Carte : Paiement (pour non résident) -->
            <?php if($residence == 'non_resident'): ?>
            <div class="card">
                <div class="card-header">
                    <span class="icon">💰</span>
                    <h3>Paiement</h3>
                </div>
                <?php if($a_paye): ?>
                    <div style="color: #48bb78; font-weight: bold; margin: 10px 0;">✅ Paiement effectué</div>
                    <p>Votre inscription est confirmée.</p>
                <?php else: ?>
                    <div class="card-stats" style="color: #ed8936;">500 DA</div>
                    <p>Montant à payer pour le transport universitaire.</p>
                    <a href="paiement.php" class="btn btn-warning">💰 Payer maintenant</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Carte : Justificatif -->
            <div class="card">
                <div class="card-header">
                    <span class="icon">📎</span>
                    <h3>Justificatif de résidence</h3>
                </div>
                <?php if(is_array($user) && isset($user['justificatif'])&& $user['justification']): ?>
                    <div style="color: #48bb78; margin: 10px 0;">✅ Fichier téléchargé</div>
                    <p><a href="uploads/<?php echo $user['justificatif']; ?>" target="_blank">📄 Voir le fichier</a></p>
                <?php else: ?>
                    <p>Téléchargez votre certificat de résidence ou justificatif de domicile.</p>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <input type="file" name="justificatif" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                    <button type="submit" name="upload_justificatif" class="btn btn-secondary">📤 Télécharger</button>
                </form>
            </div>
        </div>

        <!-- ========== Dernière demande ========== -->
        <?php if($derniere_demande): ?>
        <div style="margin-bottom: 30px;">
            <h3 class="section-title">📌 Dernière demande</h3>
            <div class="card">
                <div style="display: flex; justify-content: space-between; flex-wrap: wrap;">
                    <div><strong>🚌 Ligne:</strong> <?php echo htmlspecialchars($derniere_demande['nom_ligne']); ?></div>
                    <div><strong>📅 Date:</strong> <?php echo $derniere_demande['date_demande']; ?></div>
                    <div>
                        <strong>⚙️ Statut:</strong>
                        <?php if($derniere_demande['statut'] == 'en_attente'): ?>
                            <span style="color: #ed8936;">⏳ En attente</span>
                        <?php elseif($derniere_demande['statut'] == 'acceptee'): ?>
                            <span style="color: #48bb78;">✅ Acceptée</span>
                        <?php elseif($derniere_demande['statut'] == 'refusee'): ?>
                            <span style="color: #dc2626;">❌ Refusée</span>
                        <?php else: ?>
                            <span style="color: #667eea;">📋 Liste d'attente</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========== Dernières annonces ========== -->
        <div>
            <h3 class="section-title">📢 Dernières annonces</h3>
            <?php if(count($annonces) > 0): ?>
                <?php foreach($annonces as $annonce): ?>
                    <div class="annonce-item">
                        <div class="annonce-titre">📢 <?php echo htmlspecialchars($annonce['titre']); ?></div>
                        <div class="annonce-date">📅 <?php echo date('d/m/Y H:i', strtotime($annonce['date_publication'])); ?></div>
                        <div class="annonce-contenu"><?php echo nl2br(htmlspecialchars(substr($annonce['contenu'], 0, 150))); ?>...</div>
                    </div>
                <?php endforeach; ?>
                <div style="text-align: center; margin-top: 15px;">
                    <a href="annonces.php" class="btn btn-secondary">📢 Voir toutes les annonces</a>
                </div>
            <?php else: ?>
                <div class="card" style="text-align: center;">
                    <p>Aucune annonce pour le moment.</p>
                </div>
            <?php endif; ?>
        </div>
        <!-- Ajouter dans le dashboard étudiant -->
<div class="grid">
    <div class="card">
        <div class="card-header">
            <span class="icon">🎫</span>
            <h3>Ma carte étudiante</h3>
        </div>
        <p>Afficher votre carte d'étudiant avec code bus</p>
        <a href="carte_etudiant.php" class="btn">📱 Voir ma carte</a>
    </div>
    
    <div class="card">
        <div class="card-header">
            <span class="icon">🗺️</span>
            <h3>Carte interactive</h3>
        </div>
        <p>Voir les lignes de bus sur la carte</p>
        <a href="carte_lignes.php" class="btn">🗺️ Voir la carte</a>
    </div>
    
    <div class="card">
        <div class="card-header">
            <span class="icon">🔔</span>
            <h3>Notifications</h3>
        </div>
        <p>Consulter vos notifications</p>
        <a href="notifications.php" class="btn">🔔 Voir</a>
    </div>
</div>
    </div>
</body>
</html>

